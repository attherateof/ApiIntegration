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
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Psr\Log\LoggerInterface;

/**
 * Limits outgoing requests per API and website using a fixed time window;
 *
 * Class RateLimiter
 *
 * A fixed window can let up to twice the limit through around a window boundary.
 * It never sleeps: callers receive an exception carrying the wait time.
 *
 * @namespace MageStack\ApiIntegration\Model\Api\Resilience
 */
class RateLimiter
{
    /**
     * Create a rate limiter with state storage, a clock, and a logger.
     *
     * @param StateStorage $storage
     * @param DateTime $dateTime
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly StateStorage $storage,
        private readonly ApiConfigService $apiConfiguration,
        private readonly DateTime $dateTime,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Take one request slot or reject the call.
     *
     * @param string           $apiCode
     * @param string           $websiteCode
     *
     * @return void
     *
     * @throws LocalizedException
     */
    public function acquire(
        string $apiCode,
        string $websiteCode
    ): void {
        if (!$this->apiConfiguration->getRateLimitEnabled($apiCode, $websiteCode)) {
            return;
        }

        $now = $this->dateTime->gmtTimestamp();

        $block = $this->storage->get($this->resolveBlockKey($apiCode, $websiteCode));
        $blockedFor = (int)($block['until'] ?? 0) - $now;

        if ($blockedFor > 0) {
            throw new LocalizedException(
                __(
                    'API "%1" on website "%2" is rate limited by the server. Retry in %3 seconds.',
                    $apiCode,
                    $websiteCode,
                    $blockedFor
                )
            );
        }

        $periodSeconds = $this->apiConfiguration->getRateLimitPeriodSeconds($apiCode, $websiteCode);
        $period = max(1, $periodSeconds);
        $window = intdiv($now, $period);

        $count = $this->storage->increment(
            sprintf('ratelimit:%s:%s:%d', $apiCode, $websiteCode, $window),
            $period
        );

        $requestLimit = $this->apiConfiguration->getRateLimitRequests($apiCode, $websiteCode);
        if ($count <= $requestLimit) {
            return;
        }

        $retryAfter = max(1, ($window + 1) * $period - $now);

        $this->logger->warning(
            '[MageStack][ApiIntegration][RateLimiter] Rate limit reached',
            [
                'api_code'      => $apiCode,
                'website_code'  => $websiteCode,
                'limit'         => $requestLimit,
                'period'        => $period,
                'retry_after'   => $retryAfter,
            ]
        );

        throw new LocalizedException(
            __(
                'Rate limit reached for API "%1" on website "%2". Retry in %3 seconds.',
                $apiCode,
                $websiteCode,
                $retryAfter
            )
        );
    }

    /**
     * Stop sending requests for the time the server asked for (for example Retry-After on a 429).
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param int $seconds
     *
     * @return void
     */
    public function blockFor(
        string $apiCode,
        string $websiteCode,
        int $seconds
    ): void {

        if (!$this->apiConfiguration->getRateLimitEnabled($apiCode, $websiteCode) || $seconds <= 0) {
            return;
        }

        $maxBlockSeconds = $this->apiConfiguration->getRateLimitMaxBlockSeconds($apiCode, $websiteCode);

        $seconds = min($seconds, $maxBlockSeconds);

        $this->storage->set(
            $this->resolveBlockKey($apiCode, $websiteCode),
            ['until' => $this->dateTime->gmtTimestamp() + $seconds],
            $seconds
        );

        $this->logger->warning(
            '[MageStack][ApiIntegration][RateLimiter] Server asked to slow down',
            [
                'api_code'     => $apiCode,
                'website_code' => $websiteCode,
                'block_seconds' => $seconds,
            ]
        );
    }

    /**
     * Build the storage key for a server-imposed block.
     *
     * @param string $apiCode
     * @param string $websiteCode
     *
     * @return string
     */
    private function resolveBlockKey(string $apiCode, string $websiteCode): string
    {
        return sprintf('ratelimit_block:%s:%s', $apiCode, $websiteCode);
    }
}
