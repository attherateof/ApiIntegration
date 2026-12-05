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

namespace MageStack\ApiIntegration\Model\Api;

use MageStack\ApiIntegration\Api\ApiComponentResolverInterface;
use MageStack\ApiIntegration\Api\Api\Pool\AuthControllerInterface;
use MageStack\ApiIntegration\Api\Api\Pool\RequestBuilderInterface;
use MageStack\ApiIntegration\Api\Api\Pool\RequestValidatorInterface;
use MageStack\ApiIntegration\Api\Api\Pool\ResponseHandlerInterface;
use MageStack\ApiIntegration\Api\Api\Pool\ResponseValidatorInterface;

/**
 * Resolves API component codes through their configured pools.
 */
class ApiComponentResolver implements ApiComponentResolverInterface
{
    public function __construct(
        private readonly Pool $requestBuilderPool,
        private readonly Pool $requestValidatorPool,
        private readonly Pool $responseValidatorPool,
        private readonly Pool $responseHandlerPool,
        private readonly Pool $authControllerPool
    ) {
    }

    public function getAuthController(mixed $componentCode): ?AuthControllerInterface
    {
        if (!is_string($componentCode) || $componentCode === '') {
            return null;
        }

        return $this->authControllerPool->get($componentCode);
    }

    public function getRequestBuilder(mixed $componentCode): ?RequestBuilderInterface
    {
        if (!is_string($componentCode) || $componentCode === '') {
            return null;
        }

        return $this->requestBuilderPool->get($componentCode);
    }

    public function getRequestValidator(mixed $componentCode): ?RequestValidatorInterface
    {
        if (!is_string($componentCode) || $componentCode === '') {
            return null;
        }

        return $this->requestValidatorPool->get($componentCode);
    }

    public function getResponseHandler(mixed $componentCode): ?ResponseHandlerInterface
    {
        if (!is_string($componentCode) || $componentCode === '') {
            return null;
        }

        return $this->responseHandlerPool->get($componentCode);
    }

    public function getResponseValidator(mixed $componentCode): ?ResponseValidatorInterface
    {
        if (!is_string($componentCode) || $componentCode === '') {
            return null;
        }

        return $this->responseValidatorPool->get($componentCode);
    }
}
