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

use MageStack\ApiIntegration\Api\ApiComponentResolverInterface;
use MageStack\ApiIntegration\Api\ApiConfigurationCacheInterface;
use MageStack\ApiIntegration\Api\ApiConfigurationInterface;
use MageStack\ApiIntegration\Api\ApiResilienceConfigCacheInterface;
use MageStack\ApiIntegration\Api\ApiResilienceConfigInterface;
use MageStack\ApiIntegration\Api\EndpointConfigurationCacheInterface;
use MageStack\ApiIntegration\Api\EndpointConfigurationInterface;
use MageStack\ApiIntegration\Api\Api\Pool\AuthControllerInterface;
use MageStack\ApiIntegration\Api\Api\Pool\RequestBuilderInterface;
use MageStack\ApiIntegration\Api\Api\Pool\RequestValidatorInterface;
use MageStack\ApiIntegration\Api\Api\Pool\ResponseHandlerInterface;
use MageStack\ApiIntegration\Api\Api\Pool\ResponseValidatorInterface;

/**
 * Provides a single entry point for API and endpoint configuration.
 */
class ApiConfigService implements
    ApiConfigurationInterface,
    ApiResilienceConfigInterface,
    EndpointConfigurationInterface
{
    public function __construct(
        private readonly ApiConfigurationCacheInterface $apiConfigurationCache,
        private readonly ApiResilienceConfigCacheInterface $apiResilienceConfigCache,
        private readonly EndpointConfigurationCacheInterface $endpointConfigurationCache,
        private readonly ApiComponentResolverInterface $apiComponentResolver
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

    /**
     * @inheritDoc
     */
    public function getIdempotencyEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?bool {
        return $this->apiResilienceConfigCache->getIdempotencyEnabled(
            $apiCode,
            $websiteCode,
            $endpointCode
        );
    }

    /**
     * @inheritDoc
     */
    public function getIdempotencyHeader(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?string {
        return $this->apiResilienceConfigCache->getIdempotencyHeader(
            $apiCode,
            $websiteCode,
            $endpointCode
        );
    }

    /**
     * @inheritDoc
     */
    public function getIdempotencyMethods(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?array {
        return $this->apiResilienceConfigCache->getIdempotencyMethods(
            $apiCode,
            $websiteCode,
            $endpointCode
        );
    }

    /**
     * @inheritDoc
     */
    public function getCircuitBreakerEnabled(string $apiCode, string $websiteCode): ?bool
    {
        return $this->apiResilienceConfigCache->getCircuitBreakerEnabled($apiCode, $websiteCode);
    }

    /**
     * @inheritDoc
     */
    public function getCircuitBreakerFailureThreshold(string $apiCode, string $websiteCode): ?int
    {
        return $this->apiResilienceConfigCache->getCircuitBreakerFailureThreshold(
            $apiCode,
            $websiteCode
        );
    }

    /**
     * @inheritDoc
     */
    public function getCircuitBreakerFailureWindowSeconds(
        string $apiCode,
        string $websiteCode
    ): ?int {
        return $this->apiResilienceConfigCache->getCircuitBreakerFailureWindowSeconds(
            $apiCode,
            $websiteCode
        );
    }

    /**
     * @inheritDoc
     */
    public function getCircuitBreakerOpenSeconds(string $apiCode, string $websiteCode): ?int
    {
        return $this->apiResilienceConfigCache->getCircuitBreakerOpenSeconds($apiCode, $websiteCode);
    }

    /**
     * @inheritDoc
     */
    public function getCircuitBreakerFailureStatusFrom(
        string $apiCode,
        string $websiteCode
    ): ?int {
        return $this->apiResilienceConfigCache->getCircuitBreakerFailureStatusFrom(
            $apiCode,
            $websiteCode
        );
    }

    /**
     * @inheritDoc
     */
    public function getRateLimitEnabled(string $apiCode, string $websiteCode): ?bool
    {
        return $this->apiResilienceConfigCache->getRateLimitEnabled($apiCode, $websiteCode);
    }

    /**
     * @inheritDoc
     */
    public function getRateLimitRequests(string $apiCode, string $websiteCode): ?int
    {
        return $this->apiResilienceConfigCache->getRateLimitRequests($apiCode, $websiteCode);
    }

    /**
     * @inheritDoc
     */
    public function getRateLimitPeriodSeconds(string $apiCode, string $websiteCode): ?int
    {
        return $this->apiResilienceConfigCache->getRateLimitPeriodSeconds($apiCode, $websiteCode);
    }

    /**
     * @inheritDoc
     */
    public function getRateLimitHonorRetryAfter(string $apiCode, string $websiteCode): ?bool
    {
        return $this->apiResilienceConfigCache->getRateLimitHonorRetryAfter(
            $apiCode,
            $websiteCode
        );
    }

    /**
     * @inheritDoc
     */
    public function getRateLimitMaxBlockSeconds(string $apiCode, string $websiteCode): ?int
    {
        return $this->apiResilienceConfigCache->getRateLimitMaxBlockSeconds(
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
