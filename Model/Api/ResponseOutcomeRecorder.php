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
    private const HTTP_TOO_MANY_REQUESTS = 429;
    private const MAX_HTTP_STATUS = 599;

    public function __construct(
        private readonly CircuitBreaker $circuitBreaker,
        private readonly ApiConfigService $apiConfiguration,
        private readonly RateLimiter $rateLimiter
    ) {}

    /**
     * @param array<string, mixed> $response
     */
    public function record(string $apiCode, string $websiteCode, array $response): void
    {
        $status = (int) ($response['status_code'] ?? 0);

        $this->recordCircuitOutcome($apiCode, $websiteCode, $status);
        $this->applyRetryAfter($apiCode, $websiteCode, $status, $response);
    }

    private function recordCircuitOutcome(string $apiCode, string $websiteCode, int $status): void
    {
        if (
            $this->apiConfiguration->getCircuitBreakerEnabled($apiCode, $websiteCode)
            && $status >=  $this->apiConfiguration->getCircuitBreakerFailureStatusFrom($apiCode, $websiteCode)
            && $status <= self::MAX_HTTP_STATUS
        ) {
            $this->circuitBreaker->recordFailure($apiCode, $websiteCode, sprintf('HTTP %d', $status));

            return;
        }

        $this->circuitBreaker->recordSuccess($apiCode, $websiteCode);
    }

    /**
     * @param array<string, mixed> $response
     */
    private function applyRetryAfter(string $apiCode, string $websiteCode, int $status, array $response): void
    {
        if (
            $status !== self::HTTP_TOO_MANY_REQUESTS
            || !$this->apiConfiguration->getRateLimitHonorRetryAfter($apiCode, $websiteCode)
        ) {
            return;
        }

        $retryAfter = $this->extractRetryAfter((array) ($response['headers'] ?? []));
        if ($retryAfter !== null) {
            $this->rateLimiter->blockFor($apiCode, $websiteCode, $retryAfter);
        }
    }

    /**
     * @param array<string, mixed> $headers
     */
    private function extractRetryAfter(array $headers): ?int
    {
        foreach ($headers as $name => $value) {
            if (strtolower((string) $name) !== 'retry-after') {
                continue;
            }

            $value = is_array($value) ? reset($value) : $value;

            return is_numeric($value) ? max(0, (int) $value) : null;
        }

        return null;
    }
}
