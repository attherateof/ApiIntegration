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

namespace MageStack\ApiIntegration\Api;

use MageStack\ApiIntegration\Api\Api\Pool\RequestBuilderInterface;
use MageStack\ApiIntegration\Api\Api\Pool\RequestValidatorInterface;
use MageStack\ApiIntegration\Api\Api\Pool\ResponseHandlerInterface;
use MageStack\ApiIntegration\Api\Api\Pool\ResponseValidatorInterface;

interface EndpointConfigurationInterface
{
    public function getEndpointConfigurationValue(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $relativePath
    ): mixed;

    public function isEndpointEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool;

    public function getEndpointMethod(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): string;

    public function getEndpointUrl(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): string;

    public function getEndpointTimeout(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): int;

    public function isEndpointCacheEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool;

    public function getEndpointCacheTtl(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): int;

    public function getEndpointCacheKeyPrefix(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): string;

    public function isEndpointRetryEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool;

    public function getEndpointRetryMaxAttempts(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): int;

    public function getEndpointRetryBackoffMultiplier(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): float;

    /**
     * @return array<int, int>
     */
    public function getEndpointRetryHttpCodes(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): array;

    public function getEndpointRequestBuilder(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?RequestBuilderInterface;

    public function getEndpointRequestValidator(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?RequestValidatorInterface;

    public function getEndpointResponseHandler(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?ResponseHandlerInterface;

    public function getEndpointResponseValidator(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?ResponseValidatorInterface;
}
