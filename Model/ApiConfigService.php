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

namespace MageStack\ApiIntegration\Model;

use MageStack\ApiIntegration\Api\Api\Pool\AuthControllerInterface;
use MageStack\ApiIntegration\Api\Api\Pool\RequestBuilderInterface;
use MageStack\ApiIntegration\Api\Api\Pool\RequestValidatorInterface;
use MageStack\ApiIntegration\Api\Api\Pool\ResponseHandlerInterface;
use MageStack\ApiIntegration\Api\Api\Pool\ResponseValidatorInterface;
use MageStack\ApiIntegration\Model\Api\ApiComponentResolver;

use MageStack\ApiIntegration\Model\Config\AuthenticationConfig;
use MageStack\ApiIntegration\Model\Config\CircuitBreakerConfig;
use MageStack\ApiIntegration\Model\Config\GeneralConfig;
use MageStack\ApiIntegration\Model\Config\IdempotencyConfig;
use MageStack\ApiIntegration\Model\Config\RateLimitConfig;


use MageStack\ApiIntegration\Model\Config\Endpoint\EndpointCacheConfig;
use MageStack\ApiIntegration\Model\Config\Endpoint\EndpointComponentConfig;
use MageStack\ApiIntegration\Model\Config\Endpoint\EndpointConfig;
use MageStack\ApiIntegration\Model\Config\Endpoint\EndpointLogConfig;
use MageStack\ApiIntegration\Model\Config\Endpoint\EndpointRetryConfig;

/**
 * Provides a single entry point for API and endpoint configuration;
 *
 * Class ApiConfigService
 *
 * @namespace MageStack\ApiIntegration\Model
 */
class ApiConfigService
{
    public function __construct(
        private readonly AuthenticationConfig $authenticationConfig,
        private readonly CircuitBreakerConfig $circuitBreakerConfig,
        private readonly GeneralConfig $generalConfig,
        private readonly IdempotencyConfig $idempotencyConfig,
        private readonly RateLimitConfig $rateLimitConfig,
        private readonly ApiComponentResolver $apiComponentResolver,
        private readonly EndpointConfig $endpointConfig,
        private readonly EndpointCacheConfig $endpointCacheConfig,
        private readonly EndpointRetryConfig $endpointRetryConfig,
        private readonly EndpointLogConfig $endpointLogConfig,
        private readonly EndpointComponentConfig $endpointComponentConfig
    ) {}

    public function isEnabled(string $apiCode, string $websiteCode): bool
    {
        return $this->generalConfig->isEnabled($apiCode, $websiteCode);
    }

    public function getEnvironment(string $apiCode, string $websiteCode): string
    {
        return $this->generalConfig->getEnvironment($apiCode, $websiteCode);
    }

    public function getBaseUrl(string $apiCode, string $websiteCode): ?string
    {
        return $this->generalConfig->getBaseUrl($apiCode, $websiteCode);
    }

    public function getAuthType(string $apiCode, string $websiteCode): ?string
    {
        return $this->authenticationConfig->getType($apiCode, $websiteCode);
    }

    /**
     * @return array<string, string|null>
     */
    public function getAuthValues(string $apiCode, string $websiteCode): array
    {
        return $this->authenticationConfig->getValues($apiCode, $websiteCode);
    }

    public function getAuthController(string $apiCode, string $websiteCode): ?AuthControllerInterface
    {
        return $this->apiComponentResolver->getAuthController(
            $this->authenticationConfig->getController($apiCode, $websiteCode)
        );
    }

    public function getAuthLocation(string $apiCode, string $websiteCode): ?string
    {
        return $this->authenticationConfig->getLocation($apiCode, $websiteCode);
    }

    public function getAuthKey(string $apiCode, string $websiteCode): ?string
    {
        return $this->authenticationConfig->getKey($apiCode, $websiteCode);
    }

    public function getAuthPrefix(string $apiCode, string $websiteCode): ?string
    {
        return $this->authenticationConfig->getPrefix($apiCode, $websiteCode);
    }

    public function getIdempotencyEnabled(string $apiCode, string $websiteCode, string $endpointCode): ?bool
    {
        return $this->idempotencyConfig->isEnabled($apiCode, $websiteCode, $endpointCode);
    }

    public function getIdempotencyHeader(string $apiCode, string $websiteCode, string $endpointCode): ?string
    {
        return $this->idempotencyConfig->getHeader($apiCode, $websiteCode, $endpointCode);
    }

    public function getIdempotencyMethods(string $apiCode, string $websiteCode, string $endpointCode): ?array
    {
        return $this->idempotencyConfig->getMethods($apiCode, $websiteCode, $endpointCode);
    }

    public function getCircuitBreakerEnabled(string $apiCode, string $websiteCode): ?bool
    {
        return $this->circuitBreakerConfig->isEnabled($apiCode, $websiteCode);
    }

    public function getCircuitBreakerFailureThreshold(string $apiCode, string $websiteCode): ?int
    {
        return $this->circuitBreakerConfig->getFailureThreshold($apiCode, $websiteCode);
    }

    public function getCircuitBreakerFailureWindowSeconds(string $apiCode, string $websiteCode): ?int
    {
        return $this->circuitBreakerConfig->getFailureWindowSeconds($apiCode, $websiteCode);
    }

    public function getCircuitBreakerOpenSeconds(string $apiCode, string $websiteCode): ?int
    {
        return $this->circuitBreakerConfig->getOpenSeconds($apiCode, $websiteCode);
    }

    public function getCircuitBreakerFailureStatusFrom(string $apiCode, string $websiteCode): ?int
    {
        return $this->circuitBreakerConfig->getFailureStatusFrom($apiCode, $websiteCode);
    }

    public function getRateLimitEnabled(string $apiCode, string $websiteCode): ?bool
    {
        return $this->rateLimitConfig->isEnabled($apiCode, $websiteCode);
    }

    public function getRateLimitRequests(string $apiCode, string $websiteCode): ?int
    {
        return $this->rateLimitConfig->getRequests($apiCode, $websiteCode);
    }

    public function getRateLimitPeriodSeconds(string $apiCode, string $websiteCode): ?int
    {
        return $this->rateLimitConfig->getPeriodSeconds($apiCode, $websiteCode);
    }

    public function getRateLimitHonorRetryAfter(string $apiCode, string $websiteCode): ?bool
    {
        return $this->rateLimitConfig->honorsRetryAfter($apiCode, $websiteCode);
    }

    public function getRateLimitMaxBlockSeconds(string $apiCode, string $websiteCode): ?int
    {
        return $this->rateLimitConfig->getMaxBlockSeconds($apiCode, $websiteCode);
    }

    public function isEndpointEnabled(string $apiCode, string $websiteCode, string $endpointCode): bool
    {
        return $this->endpointConfig->isEnabled($apiCode, $websiteCode, $endpointCode);
    }

    public function getEndpointMethod(string $apiCode, string $websiteCode, string $endpointCode): string
    {
        return $this->endpointConfig->getMethod($apiCode, $websiteCode, $endpointCode);
    }

    public function getEndpointUrl(string $apiCode, string $websiteCode, string $endpointCode): string
    {
        $baseUrl = $this->getBaseUrl($apiCode, $websiteCode);
        if (trim($baseUrl) === '') {
            throw new \InvalidArgumentException(
                sprintf(
                    'Base URL is not configured for API "%s" and website "%s".',
                    $apiCode,
                    $websiteCode
                )
            );
        }
        $path = $this->endpointConfig->getUrl($apiCode, $websiteCode, $endpointCode);

        return $baseUrl . '/' . ltrim($path, '/');
    }

    public function getEndpointTimeout(string $apiCode, string $websiteCode, string $endpointCode): int
    {
        return $this->endpointConfig->getTimeout($apiCode, $websiteCode, $endpointCode);
    }

    public function isEndpointCacheEnabled(string $apiCode, string $websiteCode, string $endpointCode): bool
    {
        return $this->endpointCacheConfig->isEnabled($apiCode, $websiteCode, $endpointCode);
    }

    public function getEndpointCacheTtl(string $apiCode, string $websiteCode, string $endpointCode): int
    {
        return $this->endpointCacheConfig->getTtl($apiCode, $websiteCode, $endpointCode);
    }

    public function getEndpointCacheKeyPrefix(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): string {
        return $this->endpointCacheConfig->getKeyPrefix($apiCode, $websiteCode, $endpointCode);
    }

    public function isEndpointRetryEnabled(string $apiCode, string $websiteCode, string $endpointCode): bool
    {
        return $this->endpointRetryConfig->isEnabled($apiCode, $websiteCode, $endpointCode);
    }

    public function getEndpointRetryMaxAttempts(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): int {
        return $this->endpointRetryConfig->getMaxAttempts($apiCode, $websiteCode, $endpointCode);
    }

    public function getEndpointRetryBackoffMultiplier(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): float {
        return $this->endpointRetryConfig->getBackoffMultiplier($apiCode, $websiteCode, $endpointCode);
    }

    public function getEndpointRetryInitialDelay(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): float {
        return $this->endpointRetryConfig->getInitialDelay($apiCode, $websiteCode, $endpointCode);
    }

    /**
     * @return array<int, int>
     */
    public function getEndpointRetryHttpCodes(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): array {
        return $this->endpointRetryConfig->getHttpCodes($apiCode, $websiteCode, $endpointCode);
    }

    public function getEndpointRequestBuilder(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?RequestBuilderInterface {
        return $this->endpointComponentConfig->getRequestBuilder($apiCode, $websiteCode, $endpointCode);
    }

    public function getEndpointRequestValidator(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?RequestValidatorInterface {
        return $this->endpointComponentConfig->getRequestValidator($apiCode, $websiteCode, $endpointCode);
    }

    public function getEndpointResponseHandler(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?ResponseHandlerInterface {
        return $this->endpointComponentConfig->getResponseHandler($apiCode, $websiteCode, $endpointCode);
    }

    public function getEndpointResponseValidator(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?ResponseValidatorInterface {
        return $this->endpointComponentConfig->getResponseValidator($apiCode, $websiteCode, $endpointCode);
    }

    public function isEndpointRequestPayloadLogged(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->endpointLogConfig->isRequestPayloadLogged($apiCode, $websiteCode, $endpointCode);
    }

    public function isEndpointRequestHeadersLogged(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->endpointLogConfig->isRequestHeadersLogged($apiCode, $websiteCode, $endpointCode);
    }

    public function isEndpointRequestUrlLogged(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->endpointLogConfig->isRequestUrlLogged($apiCode, $websiteCode, $endpointCode);
    }

    public function isEndpointRequestQueryLogged(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->endpointLogConfig->isRequestQueryLogged($apiCode, $websiteCode, $endpointCode);
    }

    public function isEndpointResponseHeadersLogged(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->endpointLogConfig->isResponseHeadersLogged($apiCode, $websiteCode, $endpointCode);
    }

    public function isEndpointResponseRawLogged(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->endpointLogConfig->isResponseRawLogged($apiCode, $websiteCode, $endpointCode);
    }
}
