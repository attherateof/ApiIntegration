<?php

/**
 * MageStack
 *
 * @category  MageStack
 * @package   MageStack_ApiIntegration
 * @author    MageStack
 * @license   MIT
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Config;

use MageStack\ApiIntegration\Model\Cache\ApiConfigCache;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\ApiConfigResolver;

class RateLimitConfig
{
    private const SECTION = 'rate_limit';

    public function __construct(
        private readonly ApiConfigResolver $configResolver,
        private readonly ApiConfigCache $configCache
    ) {
    }

    public function isEnabled(string $apiCode, string $websiteCode): ?bool
    {
        $value = $this->getValue($apiCode, $websiteCode, 'enabled');

        return $value === null ? null : (bool)$value;
    }

    public function getRequests(string $apiCode, string $websiteCode): ?int
    {
        $value = $this->getValue($apiCode, $websiteCode, 'requests');

        return $value === null ? null : (int)$value;
    }

    public function getPeriodSeconds(
        string $apiCode,
        string $websiteCode
    ): ?int {
        $value = $this->getValue($apiCode, $websiteCode, 'period_seconds');

        return $value === null ? null : (int)$value;
    }

    public function honorsRetryAfter(
        string $apiCode,
        string $websiteCode
    ): ?bool {
        $value = $this->getValue($apiCode, $websiteCode, 'honor_retry_after');

        return $value === null ? null : (bool)$value;
    }

    public function getMaxBlockSeconds(
        string $apiCode,
        string $websiteCode
    ): ?int {
        $value = $this->getValue($apiCode, $websiteCode, 'max_block_seconds');

        return $value === null ? null : (int)$value;
    }

    private function getValue(
        string $apiCode,
        string $websiteCode,
        string $key
    ): mixed {
        return $this->configCache->get(
            $apiCode,
            $websiteCode,
            self::SECTION . '_' . $key,
            fn(): mixed => $this->configResolver->getResilienceValue(
                $apiCode,
                $websiteCode,
                self::SECTION,
                $key
            )
        );
    }
}
