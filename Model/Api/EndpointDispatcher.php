<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use MageStack\ApiIntegration\Model\Api\Resilience\CircuitBreaker;
use MageStack\ApiIntegration\Model\Api\Resilience\RateLimiter;
use MageStack\ApiIntegration\Api\ApiRequestInterface;

/**
 * Coordinates resilience guards, HTTP transport, outcome recording and retries.
 */
class EndpointDispatcher
{
    public function __construct(
        private readonly CircuitBreaker $circuitBreaker,
        private readonly RateLimiter $rateLimiter,
        private readonly HttpRequestSender $requestSender,
        private readonly ResponseOutcomeRecorder $outcomeRecorder,
        private readonly ScheduleRetry $scheduleRetry
    ) {
    }

    /**
     * @return array{status_code: int, headers: array<string, mixed>, body: string, data: mixed}
     * @throws \Throwable
     */
    public function dispatch(ApiRequestInterface $apiRequest, string $method): array
    {
        $this->assertCallAllowed($apiRequest);

        try {
            $response = $this->requestSender->send($apiRequest, $method);
        } catch (\Throwable $th) {
            // Do not log the exception message: it may contain a credential-bearing URL.
            $this->circuitBreaker->recordFailure(
                $apiRequest->getApiCode(),
                $apiRequest->getWebsiteCode(),
                $th::class
            );

            $this->scheduleRetry->execute($apiRequest, []); // empty response means transport failure

            throw $th;
        }

        $this->outcomeRecorder->record($apiRequest->getApiCode(), $apiRequest->getWebsiteCode(), $response);
        $this->scheduleRetry->execute($apiRequest, $response);

        return $response;
    }

    /**
     * Run the circuit breaker and rate limiter guards.
     *
     * A rejected call never reached the API, so it must not count as an upstream failure.
     * Recording it would reopen a half-open circuit whenever a second request is turned away.
     *
     * @throws \Throwable
     */
    private function assertCallAllowed(ApiRequestInterface $apiRequest): void
    {
        $apiCode = $apiRequest->getApiCode();
        $websiteCode = $apiRequest->getWebsiteCode();

        try {
            $this->circuitBreaker->assertCallPermitted($apiCode, $websiteCode);
        } catch (\Throwable $th) {
            $this->scheduleRetry->execute($apiRequest, []); // empty response means circuit breaker rejection

            throw $th;
        }

        try {
            $this->rateLimiter->acquire($apiCode, $websiteCode);
        } catch (\Throwable $th) {
            // This request may hold the half-open probe slot but will never report back.
            $this->circuitBreaker->releaseProbe($apiCode, $websiteCode);
            $this->scheduleRetry->execute($apiRequest, []); // empty response means rate limiter rejection

            throw $th;
        }
    }
}
