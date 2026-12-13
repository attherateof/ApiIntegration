<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   Amit Biswas
 * @license  MIT
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api\Resilience;

use MageStack\ApiIntegration\Model\Cache\Resilience\StateStorage;
use MageStack\ApiIntegration\Model\ApiConfigService;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Psr\Log\LoggerInterface;

class CircuitBreaker
{
    private const STATE_CLOSED = 'closed';
    private const STATE_OPEN = 'open';
    private const STATE_HALF_OPEN = 'half_open';

    public function __construct(
        private readonly StateStorage $storage,
        private readonly ApiConfigService $apiConfiguration,
        private readonly DateTime $dateTime,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Reject calls while the circuit is open or a probe is in progress.
     */
    public function assertCallPermitted(
        string $apiCode,
        string $websiteCode
    ): void {
        if (!$this->apiConfiguration->getCircuitBreakerEnabled(
            $apiCode,
            $websiteCode
        )) {
            return;
        }

        $key = $this->resolveKey($apiCode, $websiteCode);

        $this->storage->synchronized(
            $key,
            function () use ($key, $apiCode, $websiteCode): void {
                $circuit = $this->storage->get($key) ?? [];
                $state = $circuit['state'] ?? self::STATE_CLOSED;

                if ($state === self::STATE_CLOSED) {
                    return;
                }

                if ($state === self::STATE_HALF_OPEN) {
                    throw new LocalizedException(
                        __(
                            'Circuit breaker probe already in progress for API "%1" on website "%2".',
                            $apiCode,
                            $websiteCode
                        )
                    );
                }

                $openSeconds = $this->apiConfiguration
                    ->getCircuitBreakerOpenSeconds(
                        $apiCode,
                        $websiteCode
                    );

                $retryAfter = (int) ($circuit['opened_at'] ?? 0)
                    + $openSeconds
                    - $this->dateTime->gmtTimestamp();

                if ($retryAfter > 0) {
                    throw new LocalizedException(
                        __(
                            'Circuit is open for API "%1" on website "%2". Retry in %3 seconds.',
                            $apiCode,
                            $websiteCode,
                            $retryAfter
                        )
                    );
                }

                // Only the worker that performs this transition
                // is allowed to execute the probe.
                $circuit['state'] = self::STATE_HALF_OPEN;
                $circuit['probe_started_at'] =
                    $this->dateTime->gmtTimestamp();

                $failureWindowSeconds = $this->apiConfiguration
                    ->getCircuitBreakerFailureWindowSeconds(
                        $apiCode,
                        $websiteCode
                    );

                $this->storage->set(
                    $key,
                    $circuit,
                    $this->resolveTtl(
                        $openSeconds,
                        $failureWindowSeconds
                    )
                );

                $this->logger->info(
                    '[MageStack][ApiIntegration][CircuitBreaker] Circuit half-open',
                    [
                        'api_code' => $apiCode,
                        'website_code' => $websiteCode,
                    ]
                );
            }
        );
    }

    /**
     * Record a successful API call.
     */
    public function recordSuccess(
        string $apiCode,
        string $websiteCode
    ): void {
        if (!$this->apiConfiguration->getCircuitBreakerEnabled(
            $apiCode,
            $websiteCode
        )) {
            return;
        }

        $key = $this->resolveKey($apiCode, $websiteCode);

        $this->storage->synchronized(
            $key,
            function () use ($key, $apiCode, $websiteCode): void {
                $circuit = $this->storage->get($key);

                if ($circuit === null) {
                    return;
                }

                $state = $circuit['state'] ?? self::STATE_CLOSED;

                // Do not let an in-flight request close an
                // already-open circuit.
                if ($state === self::STATE_OPEN) {
                    return;
                }

                $this->storage->delete($key);

                if ($state === self::STATE_HALF_OPEN) {
                    $this->logger->info(
                        '[MageStack][ApiIntegration][CircuitBreaker] Circuit closed',
                        [
                            'api_code' => $apiCode,
                            'website_code' => $websiteCode,
                        ]
                    );
                }
            }
        );
    }

    /**
     * Record a failed API call.
     */
    public function recordFailure(
        string $apiCode,
        string $websiteCode,
        string $reason
    ): void {
        if (!$this->apiConfiguration->getCircuitBreakerEnabled(
            $apiCode,
            $websiteCode
        )) {
            return;
        }

        $key = $this->resolveKey($apiCode, $websiteCode);

        $this->storage->synchronized(
            $key,
            function () use (
                $key,
                $apiCode,
                $websiteCode,
                $reason
            ): void {
                $circuit = $this->storage->get($key) ?? [];
                $state = $circuit['state'] ?? self::STATE_CLOSED;

                if ($state === self::STATE_OPEN) {
                    return;
                }

                $openSeconds = $this->apiConfiguration
                    ->getCircuitBreakerOpenSeconds(
                        $apiCode,
                        $websiteCode
                    );

                $failureWindowSeconds = $this->apiConfiguration
                    ->getCircuitBreakerFailureWindowSeconds(
                        $apiCode,
                        $websiteCode
                    );

                // A failed half-open probe immediately reopens
                // the circuit.
                if ($state === self::STATE_HALF_OPEN) {
                    $this->open(
                        $key,
                        $apiCode,
                        $websiteCode,
                        $openSeconds,
                        $failureWindowSeconds,
                        1,
                        $reason
                    );

                    return;
                }

                $now = $this->dateTime->gmtTimestamp();

                $failures = (int) ($circuit['failures'] ?? 0);
                $windowStartedAt = (int) (
                    $circuit['window_started_at'] ?? 0
                );

                if (
                    $failures === 0
                    || $now - $windowStartedAt > $failureWindowSeconds
                ) {
                    $failures = 0;
                    $windowStartedAt = $now;
                }

                $failures++;

                $failureThreshold = $this->apiConfiguration
                    ->getCircuitBreakerFailureThreshold(
                        $apiCode,
                        $websiteCode
                    );

                if ($failures >= $failureThreshold) {
                    $this->open(
                        $key,
                        $apiCode,
                        $websiteCode,
                        $openSeconds,
                        $failureWindowSeconds,
                        $failures,
                        $reason
                    );

                    return;
                }

                $this->storage->set(
                    $key,
                    [
                        'state' => self::STATE_CLOSED,
                        'failures' => $failures,
                        'window_started_at' => $windowStartedAt,
                    ],
                    $this->resolveTtl(
                        $openSeconds,
                        $failureWindowSeconds
                    )
                );
            }
        );
    }

    private function open(
        string $key,
        string $apiCode,
        string $websiteCode,
        int $openSeconds,
        int $failureWindowSeconds,
        int $failures,
        string $reason
    ): void {
        $this->storage->set(
            $key,
            [
                'state' => self::STATE_OPEN,
                'opened_at' => $this->dateTime->gmtTimestamp(),
                'failures' => $failures,
            ],
            $this->resolveTtl(
                $openSeconds,
                $failureWindowSeconds
            )
        );

        $this->logger->warning(
            '[MageStack][ApiIntegration][CircuitBreaker] Circuit opened',
            [
                'api_code' => $apiCode,
                'website_code' => $websiteCode,
                'failure_count' => $failures,
                'open_seconds' => $openSeconds,
                'error_message' => $reason,
            ]
        );
    }

    private function resolveKey(
        string $apiCode,
        string $websiteCode
    ): string {
        return sprintf('circuit:%s:%s', $apiCode, $websiteCode);
    }

    private function resolveTtl(
        int $openSeconds,
        int $failureWindowSeconds
    ): int {
        return max($openSeconds, $failureWindowSeconds) * 2;
    }
}
