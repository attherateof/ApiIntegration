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

class IdempotencyConfig
{
    private const SECTION = 'idempotency';

    public function __construct(
        private readonly ApiConfigResolver $configResolver,
        private readonly ApiConfigCache $configCache
    ) {
    }

    public function isEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?bool {
        $value = $this->getValue(
            $apiCode,
            $websiteCode,
            'enabled',
            $endpointCode
        );

        return $value === null ? null : (bool)$value;
    }

    public function getHeader(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?string {
        $value = $this->getValue(
            $apiCode,
            $websiteCode,
            'header',
            $endpointCode
        );

        return $value === null ? null : (string)$value;
    }

    /**
     * @return list<string>|null
     */
    public function getMethods(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?array {
        $value = $this->getValue(
            $apiCode,
            $websiteCode,
            'methods',
            $endpointCode
        );

        return is_array($value) ? array_values($value) : null;
    }

    private function getValue(
        string $apiCode,
        string $websiteCode,
        string $key,
        string $endpointCode
    ): mixed {
        return $this->configCache->get(
            $apiCode,
            $websiteCode,
            implode('_', [self::SECTION, $key, $endpointCode]),
            fn(): mixed => $this->configResolver->getResilienceValue(
                $apiCode,
                $websiteCode,
                self::SECTION,
                $key,
                $endpointCode
            ),
            $endpointCode
        );
    }
}
