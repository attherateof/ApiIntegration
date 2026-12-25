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

class CircuitBreakerConfig
{
    private const SECTION = 'circuit_breaker';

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

    public function getFailureThreshold(
        string $apiCode,
        string $websiteCode
    ): ?int {
        $value = $this->getValue(
            $apiCode,
            $websiteCode,
            'failure_threshold'
        );

        return $value === null ? null : (int)$value;
    }

    public function getFailureWindowSeconds(
        string $apiCode,
        string $websiteCode
    ): ?int {
        $value = $this->getValue(
            $apiCode,
            $websiteCode,
            'failure_window_seconds'
        );

        return $value === null ? null : (int)$value;
    }

    public function getOpenSeconds(
        string $apiCode,
        string $websiteCode
    ): ?int {
        $value = $this->getValue(
            $apiCode,
            $websiteCode,
            'open_seconds'
        );

        return $value === null ? null : (int)$value;
    }

    public function getFailureStatusFrom(
        string $apiCode,
        string $websiteCode
    ): ?int {
        $value = $this->getValue(
            $apiCode,
            $websiteCode,
            'failure_status_from'
        );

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
