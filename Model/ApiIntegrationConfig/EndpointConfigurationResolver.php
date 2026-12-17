<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   MageStack
 * @license  MIT
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig;

use InvalidArgumentException;

/**
 * Resolves endpoint configuration inheritance and defaults.
 */
class EndpointConfigurationResolver
{
    private const DEFAULT_TIMEOUT = 30;

    private const DEFAULT_CACHE_ENABLED = false;

    private const DEFAULT_CACHE_TTL = 3600;

    private const DEFAULT_RETRY_ENABLED = false;

    private const DEFAULT_RETRY_BACKOFF_MULTIPLIER = 2.0;

    private const DEFAULT_INITIAL_DELAY = 300;

    private const DEFAULT_RETRY_MAX_ATTEMPTS = 3;

    private const DEFAULT_RETRY_HTTP_CODES = [
        429,
        500,
        502,
        503,
        504
    ];

    private const DEFAULT_ENDPOINT_ENABLED = true;

    public function __construct(
        private readonly ConfigProvider $configProvider
    ) {}

    /**
     * @param callable(): ?string $baseUrlResolver
     * @return array<string, mixed>
     * @throws InvalidArgumentException
     */
    public function resolve(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        callable $baseUrlResolver
    ): array {
        $configuration = $this->resolveConfiguration(
            $this->configProvider->resolve(),
            $apiCode,
            $websiteCode,
            $endpointCode,
            $baseUrlResolver
        );

        return $this->flattenConfiguration($configuration);
    }

    private function resolveConfiguration(
        array $configuration,
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        callable $baseUrlResolver
    ): array {
        $apiConfiguration = $this->getApiConfiguration(
            $configuration,
            $apiCode
        );

        $websiteConfiguration = $this->getWebsiteConfiguration(
            $apiConfiguration,
            $websiteCode
        );

        $defaultConfiguration = $this->getWebsiteConfiguration(
            $apiConfiguration,
            'default'
        );

        $websiteEndpoint = $this->getEndpointConfiguration(
            $websiteConfiguration,
            $endpointCode
        );

        $defaultEndpoint = $this->getEndpointConfiguration(
            $defaultConfiguration,
            $endpointCode
        );

        /*
         * Endpoint method.
         */
        $method = $this->resolveValue(
            [
                [$websiteEndpoint, 'method'],
                [$defaultEndpoint, 'method']
            ],
            null
        );

        /*
         * Endpoint relative path.
         */
        $path = $this->resolveValue(
            [
                [$websiteEndpoint, 'path'],
                [$defaultEndpoint, 'path']
            ],
            null
        );

        if (!is_string($method) || $method === '') {
            throw new InvalidArgumentException(
                sprintf(
                    'HTTP method is not configured for endpoint "%s".',
                    $endpointCode
                )
            );
        }

        if (!is_string($path) || $path === '') {
            throw new InvalidArgumentException(
                sprintf(
                    'Endpoint path is not configured for endpoint "%s".',
                    $endpointCode
                )
            );
        }

        /*
         * Endpoint enabled.
         */
        $enabled = $this->resolveValue(
            [
                [$websiteEndpoint, 'enabled'],
                [$defaultEndpoint, 'enabled']
            ],
            self::DEFAULT_ENDPOINT_ENABLED
        );

        /*
         * Endpoint timeout.
         */
        $timeout = $this->resolveValue(
            [
                [$websiteEndpoint, 'timeout'],
                [$websiteConfiguration, 'timeout'],
                [$defaultEndpoint, 'timeout'],
                [$defaultConfiguration, 'timeout']
            ],
            self::DEFAULT_TIMEOUT
        );

        /*
         * Cache configuration.
         */
        $cacheEnabled = $this->resolveNestedValue(
            [
                [$websiteEndpoint, 'cache', 'enabled'],
                [$websiteConfiguration, 'cache', 'enabled'],
                [$defaultEndpoint, 'cache', 'enabled'],
                [$defaultConfiguration, 'cache', 'enabled']
            ],
            self::DEFAULT_CACHE_ENABLED
        );

        $cacheTtl = $this->resolveNestedValue(
            [
                [$websiteEndpoint, 'cache', 'ttl'],
                [$websiteConfiguration, 'cache', 'ttl'],
                [$defaultEndpoint, 'cache', 'ttl'],
                [$defaultConfiguration, 'cache', 'ttl']
            ],
            self::DEFAULT_CACHE_TTL
        );

        $cacheKeyPrefix = $this->getCacheKeyPrefix(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        /*
         * Retry configuration.
         */
        $retryEnabled = $this->resolveNestedValue(
            [
                [$websiteEndpoint, 'retry', 'enabled'],
                [$websiteConfiguration, 'retry', 'enabled'],
                [$defaultEndpoint, 'retry', 'enabled'],
                [$defaultConfiguration, 'retry', 'enabled']
            ],
            self::DEFAULT_RETRY_ENABLED
        );

        $retryBackoffMultiplier = $this->resolveNestedValue(
            [
                [$websiteEndpoint, 'retry', 'backoff_multiplier'],
                [$websiteConfiguration, 'retry', 'backoff_multiplier'],
                [$defaultEndpoint, 'retry', 'backoff_multiplier'],
                [$defaultConfiguration, 'retry', 'backoff_multiplier']
            ],
            self::DEFAULT_RETRY_BACKOFF_MULTIPLIER
        );

        $retryInitialDelay = $this->resolveNestedValue(
            [
                [$websiteEndpoint, 'retry', 'initial_delay'],
                [$websiteConfiguration, 'retry', 'initial_delay'],
                [$defaultEndpoint, 'retry', 'initial_delay'],
                [$defaultConfiguration, 'retry', 'initial_delay']
            ],
            self::DEFAULT_INITIAL_DELAY
        );

        $retryMaxAttempts = $this->resolveNestedValue(
            [
                [$websiteEndpoint, 'retry', 'max_attempts'],
                [$websiteConfiguration, 'retry', 'max_attempts'],
                [$defaultEndpoint, 'retry', 'max_attempts'],
                [$defaultConfiguration, 'retry', 'max_attempts']
            ],
            self::DEFAULT_RETRY_MAX_ATTEMPTS
        );

        $retryHttpCodes = $this->resolveNestedValue(
            [
                [$websiteEndpoint, 'retry', 'http_codes'],
                [$websiteConfiguration, 'retry', 'http_codes'],
                [$defaultEndpoint, 'retry', 'http_codes'],
                [$defaultConfiguration, 'retry', 'http_codes']
            ],
            self::DEFAULT_RETRY_HTTP_CODES
        );

        /*
         * Request and response processing configuration.
         *
         * These properties are endpoint-specific.
         */
        $requestBuilder = $this->resolveValue(
            [
                [$websiteEndpoint, 'request_builder'],
                [$defaultEndpoint, 'request_builder']
            ],
            null
        );

        $requestValidator = $this->resolveValue(
            [
                [$websiteEndpoint, 'request_validator'],
                [$defaultEndpoint, 'request_validator']
            ],
            null
        );

        $responseHandler = $this->resolveValue(
            [
                [$websiteEndpoint, 'response_handler'],
                [$defaultEndpoint, 'response_handler']
            ],
            null
        );

        $responseValidator = $this->resolveValue(
            [
                [$websiteEndpoint, 'response_validator'],
                [$defaultEndpoint, 'response_validator']
            ],
            null
        );

        /*
         * Resolve the base URL through the cache layer.
         */
        $configuredBaseUrl = $baseUrlResolver();

        if ($configuredBaseUrl === null || trim($configuredBaseUrl) === '') {
            throw new InvalidArgumentException(
                sprintf(
                    'Base URL is not configured for API "%s" and website "%s".',
                    $apiCode,
                    $websiteCode
                )
            );
        }

        $baseUrl = rtrim($configuredBaseUrl, '/');
        if ($baseUrl === '') {
            throw new InvalidArgumentException(
                sprintf(
                    'Base URL is not configured for API "%s" and website "%s".',
                    $apiCode,
                    $websiteCode
                )
            );
        }

        $url = $baseUrl . '/' . ltrim($path, '/');

        return [
            'enabled' => $enabled,
            'method' => $method,
            'path' => $path,
            'url' => $url,
            'timeout' => $timeout,
            'cache' => [
                'enabled' => $cacheEnabled,
                'ttl' => $cacheTtl,
                'key_prefix' => $cacheKeyPrefix
            ],
            'retry' => [
                'enabled' => $retryEnabled,
                'initial_delay' => $retryInitialDelay,
                'backoff_multiplier' => $retryBackoffMultiplier,
                'max_attempts' => $retryMaxAttempts,
                'http_codes' => $retryHttpCodes
            ],
            'request_builder' => $requestBuilder,
            'request_validator' => $requestValidator,
            'response_handler' => $responseHandler,
            'response_validator' => $responseValidator
        ];
    }

    /**
     * Retrieve API configuration.
     */
    private function getApiConfiguration(
        array $configuration,
        string $apiCode
    ): array {
        $apis = $configuration['apis'] ?? [];

        if (
            !isset($apis[$apiCode])
            || !is_array($apis[$apiCode])
        ) {
            throw new InvalidArgumentException(
                sprintf(
                    'API configuration "%s" does not exist.',
                    $apiCode
                )
            );
        }

        return $apis[$apiCode];
    }

    /**
     * Retrieve website configuration.
     */
    private function getWebsiteConfiguration(
        array $apiConfiguration,
        string $websiteCode
    ): array {
        $websites = $apiConfiguration['websites'] ?? [];

        if (
            !isset($websites[$websiteCode])
            || !is_array($websites[$websiteCode])
        ) {
            return [];
        }

        return $websites[$websiteCode];
    }

    /**
     * Retrieve endpoint configuration.
     */
    private function getEndpointConfiguration(
        array $websiteConfiguration,
        string $endpointCode
    ): array {
        $endpoints = $websiteConfiguration['endpoints'] ?? [];

        if (
            !isset($endpoints[$endpointCode])
            || !is_array($endpoints[$endpointCode])
        ) {
            return [];
        }

        return $endpoints[$endpointCode];
    }

    private function getCacheKeyPrefix(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): string {
        return strtolower(implode('_', [$apiCode, $websiteCode, $endpointCode]));
    }

    /**
     * Resolve a direct configuration value.
     *
     * The first non-null value wins.
     *
     * Explicit false, zero and empty string values are preserved.
     *
     * @param array $sources Configuration sources.
     * @param mixed $default Default value.
     *
     * @return mixed
     */
    private function resolveValue(
        array $sources,
        mixed $default
    ): mixed {
        foreach ($sources as [$configuration, $key]) {
            if (
                array_key_exists($key, $configuration)
                && $configuration[$key] !== null
            ) {
                return $configuration[$key];
            }
        }

        return $default;
    }

    /**
     * Resolve a nested configuration value.
     *
     * The first non-null value wins.
     *
     * @param array $sources Configuration sources.
     * @param mixed $default Default value.
     *
     * @return mixed
     */
    private function resolveNestedValue(
        array $sources,
        mixed $default
    ): mixed {
        foreach ($sources as [$configuration, $key, $subKey]) {
            if (
                array_key_exists($key, $configuration)
                && is_array($configuration[$key])
                && array_key_exists($subKey, $configuration[$key])
                && $configuration[$key][$subKey] !== null
            ) {
                return $configuration[$key][$subKey];
            }
        }

        return $default;
    }

    /**
     * Flatten nested configuration into individual properties.
     *
     * Example:
     *
     * [
     *     'retry' => [
     *         'enabled' => true,
     *         'max_attempts' => 3
     *     ]
     * ]
     *
     * Becomes:
     *
     * [
     *     'retry_enabled' => true,
     *     'retry_max_attempts' => 3
     * ]
     */
    private function flattenConfiguration(
        array $configuration,
        string $parentPath = ''
    ): array {
        $result = [];

        foreach ($configuration as $key => $value) {

            $currentPath = $parentPath === ''
                ? (string) $key
                : $parentPath . '_' . $key;

            if (
                is_array($value)
                && !array_is_list($value)
            ) {
                $result += $this->flattenConfiguration(
                    $value,
                    $currentPath
                );

                continue;
            }

            $result[$currentPath] = $value;
        }

        return $result;
    }
}
