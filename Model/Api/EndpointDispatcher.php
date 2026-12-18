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
    ) {}

    /**
     * @param array<string, mixed> $request
     * @param array<string, mixed> $context
     * @return array{status_code: int, headers: array<string, mixed>, body: string, data: mixed}
     */
    public function dispatch(
        ApiRequestInterface $apiRequest,
        string $method,
    ): array {
        try {
            $this->circuitBreaker->assertCallPermitted(
                $apiRequest->getApiCode(),
                $apiRequest->getWebsiteCode()
            );

            $this->rateLimiter->acquire(
                $apiRequest->getApiCode(),
                $apiRequest->getWebsiteCode()
            );

            $response = $this->requestSender->send(
                $apiRequest,
                $method
            );
        } catch (\Throwable $th) {
            // Do not log the exception message: it may contain a credential-bearing URL.
            $this->circuitBreaker->recordFailure(
                $apiRequest->getApiCode(),
                $apiRequest->getWebsiteCode(),
                $th::class
            );

            $this->scheduleRetry->execute(
                $apiRequest,
                [] // empty response means transport/circuit_break/rate_limiter failiure
            );

            throw $th;
        }

        $this->outcomeRecorder->record(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $response
        );

        $this->scheduleRetry->execute(
            $apiRequest,
            $response
        );

        return $response;
    }
}
