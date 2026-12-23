<?php
/**
 * Copyright (c) MageStack
 *
 * @category  MageStack
 * @package   MageStack_ApiIntegration
 * @author    Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license   MIT
 * @link      https://github.com/yourusername/SampleModule
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Config\Endpoint;

/**
 * Provides the endpoint response cache settings;
 *
 * Class EndpointCacheConfig
 *
 * @namespace MageStack\ApiIntegration\Model\Config\Endpoint
 */
class EndpointCacheConfig
{
    private const PATH_ENABLED = 'cache.enabled';
    private const PATH_TTL = 'cache.ttl';
    private const PATH_KEY_PREFIX = 'cache.key_prefix';

    public function __construct(private readonly EndpointValueReader $valueReader)
    {
    }

    public function isEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->valueReader->getBool(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_ENABLED
        );
    }

    public function getTtl(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): int {
        return $this->valueReader->getInt(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_TTL
        );
    }

    public function getKeyPrefix(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): string {
        return $this->valueReader->getString(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_KEY_PREFIX
        );
    }
}
