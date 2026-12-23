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
 * Provides the endpoint retry settings;
 *
 * Class EndpointRetryConfig
 *
 * @namespace MageStack\ApiIntegration\Model\Config\Endpoint
 */
class EndpointRetryConfig
{
    private const PATH_ENABLED = 'retry.enabled';
    private const PATH_MAX_ATTEMPTS = 'retry.max_attempts';
    private const PATH_BACKOFF_MULTIPLIER = 'retry.backoff_multiplier';
    private const PATH_INITIAL_DELAY = 'retry.initial_delay';
    private const PATH_HTTP_CODES = 'retry.http_codes';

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

    public function getMaxAttempts(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): int {
        return $this->valueReader->getInt(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_MAX_ATTEMPTS
        );
    }

    public function getBackoffMultiplier(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): float {
        return $this->valueReader->getFloat(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_BACKOFF_MULTIPLIER
        );
    }

    public function getInitialDelay(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): float {
        return $this->valueReader->getFloat(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_INITIAL_DELAY
        );
    }

    /**
     * @return array<int, int>
     */
    public function getHttpCodes(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): array {
        return $this->valueReader->getIntList(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_HTTP_CODES
        );
    }
}
