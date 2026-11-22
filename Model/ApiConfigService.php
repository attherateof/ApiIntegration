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

namespace MageStack\ApiIntegration\Model;

use MageStack\ApiIntegration\Model\Cache\ApiConfigurationCache;
use MageStack\ApiIntegration\Model\Cache\EndpointConfigurationCache;

/**
 * Provides a single entry point for API and endpoint configuration.
 */
class ApiConfigService
{
    public function __construct(
        private readonly ApiConfigurationCache $apiConfigurationCache,
        private readonly EndpointConfigurationCache $endpointConfigurationCache
    ) {}

    public function isEnabled(string $apiCode, string $websiteCode): bool
    {
        return $this->apiConfigurationCache->isEnabled($apiCode, $websiteCode);
    }

    public function getEnvironment(string $apiCode, string $websiteCode): string
    {
        return $this->apiConfigurationCache->getEnvironment($apiCode, $websiteCode);
    }

    public function getBaseUrl(string $apiCode, string $websiteCode): ?string
    {
        return $this->apiConfigurationCache->getBaseUrl($apiCode, $websiteCode);
    }

    public function getAuthType(
        string $apiCode,
        string $websiteCode
    ): ?string {
        return $this->apiConfigurationCache->getAuthType($apiCode, $websiteCode);
    }

    /**
     * @return array<string, string|null>
     */
    public function getAuthValues(string $apiCode, string $websiteCode): array
    {
        return $this->apiConfigurationCache->getAuthValues($apiCode, $websiteCode);
    }

    public function getEndpointConfigurationValue(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $relativePath
    ): mixed {
        return $this->endpointConfigurationCache->get(
            $apiCode,
            $websiteCode,
            $endpointCode,
            $relativePath
        );
    }

    public function isEndpointEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'enabled'
        );
    }

    public function getEndpointMethod(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): string {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'method'
        );
    }

    public function getEndpointUrl(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): string {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'url'
        );
    }

    public function getEndpointTimeout(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): int {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'timeout'
        );
    }

    public function isEndpointCacheEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'cache.enabled'
        );
    }

    public function getEndpointCacheTtl(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): int {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'cache.ttl'
        );
    }

    public function getEndpointCacheKeyPrefix(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): string {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'cache.key_prefix'
        );
    }

    public function isEndpointRetryEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'retry.enabled'
        );
    }

    public function getEndpointRetryMaxAttempts(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): int {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'retry.max_attempts'
        );
    }

    public function getEndpointRetryBackoffMultiplier(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): float {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'retry.backoff_multiplier'
        );
    }

    /**
     * @return array<int, int>
     */
    public function getEndpointRetryHttpCodes(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): array {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'retry.http_codes'
        );
    }

    public function getEndpointRequestBuilder(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?string {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'request_builder'
        );
    }

    public function getEndpointRequestValidator(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?string {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'request_validator'
        );
    }

    public function getEndpointResponseHandler(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?string {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'response_handler'
        );
    }

    public function getEndpointResponseValidator(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?string {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'response_validator'
        );
    }
}
