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

use MageStack\ApiIntegration\Api\Api\Pool\AuthControllerInterface;
use MageStack\ApiIntegration\Api\Api\Pool\RequestBuilderInterface;
use MageStack\ApiIntegration\Api\Api\Pool\RequestValidatorInterface;
use MageStack\ApiIntegration\Api\Api\Pool\ResponseHandlerInterface;
use MageStack\ApiIntegration\Api\Api\Pool\ResponseValidatorInterface;
use MageStack\ApiIntegration\Model\Api\ApiComponentResolver;
use MageStack\ApiIntegration\Model\Cache\ApiConfigurationCache;
use MageStack\ApiIntegration\Model\Cache\EndpointConfigurationCache;

/**
 * Provides a single entry point for API and endpoint configuration.
 */
class ApiConfigService
{
    public function __construct(
        private readonly ApiConfigurationCache $apiConfigurationCache,
        private readonly EndpointConfigurationCache $endpointConfigurationCache,
        private readonly ApiComponentResolver $apiComponentResolver
    ) {
    }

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

    public function getAuthController(string $apiCode, string $websiteCode): ?AuthControllerInterface
    {
        return $this->apiComponentResolver->getAuthController(
            $this->apiConfigurationCache->getAuthController($apiCode, $websiteCode)
        );
    }

    public function getAuthLocation(string $apiCode, string $websiteCode): ?string
    {
        return $this->apiConfigurationCache->getAuthLocation($apiCode, $websiteCode);
    }

    public function getAuthKey(string $apiCode, string $websiteCode): ?string
    {
        return $this->apiConfigurationCache->getAuthKey($apiCode, $websiteCode);
    }

    public function getAuthPrefix(string $apiCode, string $websiteCode): ?string
    {
        return $this->apiConfigurationCache->getAuthPrefix($apiCode, $websiteCode);
    }

    public function getIdempotencyEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?bool {
        return $this->apiConfigurationCache->getIdempotencyEnabled(
            $apiCode,
            $websiteCode,
            $endpointCode
        );
    }

    public function getIdempotencyHeader(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?string {
        return $this->apiConfigurationCache->getIdempotencyHeader(
            $apiCode,
            $websiteCode,
            $endpointCode
        );
    }

    public function getIdempotencyMethods(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?array {
        return $this->apiConfigurationCache->getIdempotencyMethods(
            $apiCode,
            $websiteCode,
            $endpointCode
        );
    }

    public function getCircuitBreakerEnabled(string $apiCode, string $websiteCode): ?bool
    {
        return $this->apiConfigurationCache->getCircuitBreakerEnabled($apiCode, $websiteCode);
    }

    public function getCircuitBreakerFailureThreshold(string $apiCode, string $websiteCode): ?int
    {
        return $this->apiConfigurationCache->getCircuitBreakerFailureThreshold(
            $apiCode,
            $websiteCode
        );
    }

    public function getCircuitBreakerFailureWindowSeconds(
        string $apiCode,
        string $websiteCode
    ): ?int {
        return $this->apiConfigurationCache->getCircuitBreakerFailureWindowSeconds(
            $apiCode,
            $websiteCode
        );
    }

    public function getCircuitBreakerOpenSeconds(string $apiCode, string $websiteCode): ?int
    {
        return $this->apiConfigurationCache->getCircuitBreakerOpenSeconds($apiCode, $websiteCode);
    }

    public function getCircuitBreakerFailureStatusFrom(
        string $apiCode,
        string $websiteCode
    ): ?int {
        return $this->apiConfigurationCache->getCircuitBreakerFailureStatusFrom(
            $apiCode,
            $websiteCode
        );
    }

    public function getRateLimitEnabled(string $apiCode, string $websiteCode): ?bool
    {
        return $this->apiConfigurationCache->getRateLimitEnabled($apiCode, $websiteCode);
    }

    public function getRateLimitRequests(string $apiCode, string $websiteCode): ?int
    {
        return $this->apiConfigurationCache->getRateLimitRequests($apiCode, $websiteCode);
    }

    public function getRateLimitPeriodSeconds(string $apiCode, string $websiteCode): ?int
    {
        return $this->apiConfigurationCache->getRateLimitPeriodSeconds($apiCode, $websiteCode);
    }

    public function getRateLimitHonorRetryAfter(string $apiCode, string $websiteCode): ?bool
    {
        return $this->apiConfigurationCache->getRateLimitHonorRetryAfter(
            $apiCode,
            $websiteCode
        );
    }

    public function getRateLimitMaxBlockSeconds(string $apiCode, string $websiteCode): ?int
    {
        return $this->apiConfigurationCache->getRateLimitMaxBlockSeconds(
            $apiCode,
            $websiteCode
        );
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

    public function getEndpointRetryInitialDelay(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): float {
        return $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'retry.initial_delay'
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
    ): ?RequestBuilderInterface {
        $componentCode = $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'request_builder'
        );

        return $this->apiComponentResolver->getRequestBuilder($componentCode);
    }

    public function getEndpointRequestValidator(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?RequestValidatorInterface {
        $componentCode = $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'request_validator'
        );

        return $this->apiComponentResolver->getRequestValidator($componentCode);
    }

    public function getEndpointResponseHandler(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?ResponseHandlerInterface {
        $componentCode = $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'response_handler'
        );

        return $this->apiComponentResolver->getResponseHandler($componentCode);
    }

    public function getEndpointResponseValidator(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?ResponseValidatorInterface {
        $componentCode = $this->getEndpointConfigurationValue(
            $apiCode,
            $websiteCode,
            $endpointCode,
            'response_validator'
        );

        return $this->apiComponentResolver->getResponseValidator($componentCode);
    }
}
