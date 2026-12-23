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
 * Provides the core endpoint settings: enabled flag, method, URL and timeout;
 *
 * Class EndpointConfig
 *
 * @namespace MageStack\ApiIntegration\Model\Config\Endpoint
 */
class EndpointConfig
{
    private const PATH_ENABLED = 'enabled';
    private const PATH_METHOD = 'method';
    private const PATH_URL = 'url';
    private const PATH_TIMEOUT = 'timeout';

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

    public function getMethod(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): string {
        return $this->valueReader->getString(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_METHOD
        );
    }

    public function getUrl(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): string {
        return $this->valueReader->getString(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_URL
        );
    }

    public function getTimeout(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): int {
        return $this->valueReader->getInt(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_TIMEOUT
        );
    }
}
