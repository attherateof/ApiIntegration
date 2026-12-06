<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use MageStack\ApiIntegration\Model\Api\Resilience\CircuitBreaker;
use MageStack\ApiIntegration\Model\Api\Resilience\RateLimiter;
use MageStack\ApiIntegration\Model\ApiConfigService;

/**
 * Records transport outcomes and applies server-provided Retry-After delays.
 */
class ResponseOutcomeRecorder
{
    public function __construct(
        private readonly CircuitBreaker $circuitBreaker,
        private readonly ApiConfigService $apiConfiguration,
        private readonly RateLimiter $rateLimiter
    ) {}

    /**
     * @param array<string, mixed> $response
     */
    public function record(
        string $apiCode,
        string $websiteCode,
        array $response
    ): void {
        $status = (int)$response['status_code'];

        if (
            $this->apiConfiguration->getCircuitBreakerEnabled($apiCode, $websiteCode)
            && $status >=  $this->apiConfiguration->getCircuitBreakerFailureStatusFrom($apiCode, $websiteCode)
            && $status <= 599
        ) {
            $this->circuitBreaker->recordFailure(
                $apiCode,
                $websiteCode,
                sprintf('HTTP %d', $status)
            );
        } else {
            $this->circuitBreaker->recordSuccess(
                $apiCode,
                $websiteCode
            );
        }

        if ($status !== 429 || !$this->apiConfiguration->getRateLimitHonorRetryAfter($apiCode, $websiteCode)) {
            return;
        }

        $retryAfter = $this->extractRetryAfter((array)($response['headers'] ?? []));
        if ($retryAfter !== null) {
            $this->rateLimiter->blockFor(
                $apiCode,
                $websiteCode,
                $retryAfter,
            );
        }
    }

    /** @param array<string, mixed> $headers */
    private function extractRetryAfter(array $headers): ?int
    {
        foreach ($headers as $name => $value) {
            if (strtolower((string)$name) !== 'retry-after') {
                continue;
            }

            $value = is_array($value) ? reset($value) : $value;
            return is_numeric($value) ? max(0, (int)$value) : null;
        }

        return null;
    }
}
