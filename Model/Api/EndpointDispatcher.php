<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use MageStack\ApiIntegration\Model\Api\Resilience\CircuitBreaker;
use MageStack\ApiIntegration\Model\Api\Resilience\RateLimiter;

/**
 * Coordinates resilience guards, HTTP transport, outcome recording and retries.
 */
class EndpointDispatcher
{
    public function __construct(
        private readonly CircuitBreaker $circuitBreaker,
        private readonly RateLimiter $rateLimiter,
        private readonly EndpointRequestFactory $requestFactory,
        private readonly HttpRequestSender $requestSender,
        private readonly ResponseOutcomeRecorder $outcomeRecorder,
        private readonly RetryExecutor $retryExecutor
    ) {}

    /**
     * @param array<string, mixed> $request
     * @param array<string, mixed> $context
     * @return array{status_code: int, headers: array<string, mixed>, body: string, data: mixed}
     */
    public function dispatch(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $method,
        array $request,
        array $context,
        int $attempt,
        bool $applyAuth
    ): array {
        $this->circuitBreaker->assertCallPermitted(
            $apiCode,
            $websiteCode
        );

        $this->rateLimiter->acquire(
            $apiCode,
            $websiteCode
        );

        $request = $this->requestFactory->addIdempotencyHeader(
            $apiCode,
            $websiteCode,
            $endpointCode,
            $request,
            $context
        );

        try {
            $response = $this->requestSender->send(
                $apiCode,
                $websiteCode,
                $endpointCode,
                $method,
                $request,
                $applyAuth
            );
        } catch (\Throwable $exception) {
            // Do not log the exception message: it may contain a credential-bearing URL.
            $this->circuitBreaker->recordFailure(
                $apiCode,
                $websiteCode,
                $exception::class
            );

            throw $exception;
        }

        $this->outcomeRecorder->record($apiCode, $websiteCode, $response);

        $this->retryExecutor->execute(
            $context,
            $apiCode,
            $websiteCode,
            $endpointCode,
            $response['status_code'],
            $attempt
        );

        return $response;
    }
}
