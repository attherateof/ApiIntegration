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

namespace MageStack\ApiIntegration\Model\Cache;

use InvalidArgumentException;
use JsonException;
use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegration;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\ConfigProvider;

/**
 * Resolves and caches API endpoint configurations.
 *
 * Configuration values are cached individually using the following format:
 *
 * {api_code}_{website_code}_{endpoint_code}_{relative_path}
 *
 * The first cache miss triggers resolution and caching of the complete
 * endpoint configuration. Subsequent requests retrieve individual values.
 */
class EndpointConfigurationCache
{
    private const DEFAULT_TIMEOUT = 30;

    private const DEFAULT_CACHE_ENABLED = false;

    private const DEFAULT_CACHE_TTL = 3600;

    private const DEFAULT_RETRY_ENABLED = false;

    private const DEFAULT_RETRY_BACKOFF_MULTIPLIER = 2.0;

    private const DEFAULT_RETRY_MAX_ATTEMPTS = 3;

    private const DEFAULT_RETRY_HTTP_CODES = [
        429,
        500,
        502,
        503,
        504
    ];

    private const DEFAULT_ENDPOINT_ENABLED = true;

    private const CACHE_TAG = ApiIntegration::CACHE_TAG . '_ENDPOINT_CONFIG';

    public function __construct(
        private readonly ApiIntegration $cache,
        private readonly ConfigProvider $configProvider,
        private readonly ApiConfigurationCache $apiConfigurationCache
    ) {}

    /**
     * Retrieve a specific endpoint configuration property.
     *
     * Checks the requested property in cache first.
     *
     * If the property is not cached, resolves the complete endpoint
     * configuration, saves all properties independently and returns
     * the requested property.
     *
     * Supported relative paths:
     * - method
     * - timeout
     * - cache.enabled
     * - cache.ttl
     * - retry.enabled
     * - retry.max_attempts
     * - retry.backoff_multiplier
     * - retry.http_codes
     *
     * @param string $apiCode API identifier.
     * @param string $websiteCode Website identifier.
     * @param string $endpointCode Endpoint identifier.
     * @param string $relativePath Requested configuration property.
     *
     * @return mixed
     * @throws InvalidArgumentException
     * @throws LocalizedException
     */
    public function get(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $relativePath
    ): mixed {
        $this->validateIdentifiers(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $this->validateRelativePath($relativePath);

        $namespace = $this->getCacheNamespace(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $normalizedPath = $this->normalizeRelativePath(
            $relativePath
        );

        // Check the requested property first.
        $cacheKey = $this->getCacheKey(
            $namespace,
            $normalizedPath
        );

        $cachedValue = $this->cache->load($cacheKey);

        if ($cachedValue !== false) {
            try {
                return $this->decodeCacheValue($cachedValue);
            } catch (LocalizedException) {
                // Remove invalid cache data and rebuild the configuration.
                $this->cache->remove($cacheKey);
            }
        }

        $configuration = $this->configProvider->resolve();
        // Cache miss: resolve the complete endpoint configuration.
        $resolvedConfiguration = $this->resolveConfiguration(
            $configuration,
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        // Flatten nested configuration into individual properties.
        $flattenedConfiguration = $this->flattenConfiguration(
            $resolvedConfiguration
        );

        // Make sure the requested property exists before caching.
        if (!array_key_exists($normalizedPath, $flattenedConfiguration)) {
            throw new InvalidArgumentException(
                sprintf(
                    'Configuration property "%s" does not exist for endpoint "%s".',
                    $relativePath,
                    $namespace
                )
            );
        }

        // Save every configuration property separately.
        $this->saveConfiguration(
            $namespace,
            $flattenedConfiguration
        );

        return $flattenedConfiguration[$normalizedPath];
    }

    /**
     * Check whether a specific endpoint configuration property is cached.
     */
    public function isCached(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $relativePath
    ): bool {
        $this->validateIdentifiers(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $this->validateRelativePath($relativePath);

        $namespace = $this->getCacheNamespace(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $cacheKey = $this->getCacheKey(
            $namespace,
            $this->normalizeRelativePath($relativePath)
        );

        return $this->cache->load($cacheKey) !== false;
    }

    /**
     * Resolve the complete endpoint configuration.
     *
     * Configuration hierarchy:
     *
     * 1. Website endpoint configuration.
     * 2. Website-level configuration.
     * 3. Default website endpoint configuration.
     * 4. Default website-level configuration.
     * 5. Application default.
     *
     * @throws InvalidArgumentException
     */
    private function resolveConfiguration(
        array $configuration,
        string $apiCode,
        string $websiteCode,
        string $endpointCode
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

        /*
         * Cache key prefix is always generated.
         *
         * Website and default cache key_prefix values are ignored.
         */
        $cacheKeyPrefix = $this->getCacheNamespace(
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
         * Resolve the base URL using ApiConfigReader.
         */
        $configuredBaseUrl = $this->apiConfigurationCache->getBaseUrl(
            $apiCode,
            $websiteCode
        );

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
            // Guest configuration is deprecated.
            if ($key === 'guest') {
                continue;
            }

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

    /**
     * Save all endpoint configuration properties independently.
     *
     * @throws LocalizedException
     */
    private function saveConfiguration(
        string $namespace,
        array $configuration
    ): void {
        foreach ($configuration as $relativePath => $value) {
            $this->saveCacheValue(
                $namespace,
                $relativePath,
                $value
            );
        }
    }

    /**
     * Save an individual cache value.
     *
     * JSON encoding preserves:
     * - null
     * - false
     * - true
     * - integers
     * - floats
     * - strings
     * - arrays
     *
     * @throws LocalizedException
     */
    private function saveCacheValue(
        string $namespace,
        string $relativePath,
        mixed $value
    ): void {
        try {
            $encodedValue = json_encode(
                $value,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new LocalizedException(
                __('Unable to encode API configuration cache value.'),
                $exception
            );
        }

        $this->cache->save(
            $encodedValue,
            $this->getCacheKey(
                $namespace,
                $relativePath
            ),
            [self::CACHE_TAG]
        );
    }

    /**
     * Decode cached configuration value.
     *
     * @throws LocalizedException
     */
    private function decodeCacheValue(
        string $value
    ): mixed {
        try {
            return json_decode(
                $value,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new LocalizedException(
                __('Unable to decode API configuration cache value.'),
                $exception
            );
        }
    }

    /**
     * Generate endpoint cache namespace.
     *
     * Example:
     * example_crm_in_options_contacts
     */
    private function getCacheNamespace(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): string {
        return strtolower(
            implode(
                '_',
                [
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                ]
            )
        );
    }

    /**
     * Generate complete cache key.
     *
     * Example:
     * example_crm_in_options_contacts_retry_max_attempts
     */
    private function getCacheKey(
        string $namespace,
        string $relativePath
    ): string {
        return strtolower(
            $namespace . '_' . $relativePath
        );
    }

    /**
     * Normalize relative configuration path.
     *
     * Supports both:
     * retry.max_attempts
     * retry_max_attempts
     */
    private function normalizeRelativePath(
        string $relativePath
    ): string {
        return str_replace('.', '_', $relativePath);
    }

    /**
     * Validate API, website and endpoint identifiers.
     */
    private function validateIdentifiers(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): void {
        $identifiers = [
            'API code' => $apiCode,
            'Website code' => $websiteCode,
            'Endpoint code' => $endpointCode
        ];

        foreach ($identifiers as $label => $value) {
            if (
                $value === ''
                || !preg_match('/^[a-zA-Z0-9_-]+$/', $value)
            ) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Invalid %s: %s',
                        $label,
                        $value
                    )
                );
            }
        }
    }

    /**
     * Validate requested relative configuration path.
     */
    private function validateRelativePath(
        string $relativePath
    ): void {
        if (
            $relativePath === ''
            || !preg_match(
                '/^[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)*$/',
                $relativePath
            )
        ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Invalid configuration relative path: %s',
                    $relativePath
                )
            );
        }
    }
}
