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

use MageStack\ApiIntegration\Api\Api\Pool\AuthControllerInterface;
use MageStack\ApiIntegration\Api\Api\Pool\RequestBuilderInterface;
use MageStack\ApiIntegration\Api\Api\Pool\RequestValidatorInterface;
use MageStack\ApiIntegration\Api\Api\Pool\ResponseHandlerInterface;
use MageStack\ApiIntegration\Api\Api\Pool\ResponseValidatorInterface;

interface ApiComponentResolverInterface
{
    public function getAuthController(mixed $componentCode): ?AuthControllerInterface;

    public function getRequestBuilder(mixed $componentCode): ?RequestBuilderInterface;

    public function getRequestValidator(mixed $componentCode): ?RequestValidatorInterface;

    public function getResponseHandler(mixed $componentCode): ?ResponseHandlerInterface;

    public function getResponseValidator(mixed $componentCode): ?ResponseValidatorInterface;
}
