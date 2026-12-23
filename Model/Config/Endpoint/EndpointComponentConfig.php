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

use MageStack\ApiIntegration\Api\Api\Pool\RequestBuilderInterface;
use MageStack\ApiIntegration\Api\Api\Pool\RequestValidatorInterface;
use MageStack\ApiIntegration\Api\Api\Pool\ResponseHandlerInterface;
use MageStack\ApiIntegration\Api\Api\Pool\ResponseValidatorInterface;
use MageStack\ApiIntegration\Model\Api\ApiComponentResolver;

/**
 * Provides the endpoint request builder, validators and response handler components;
 *
 * Class EndpointComponentConfig
 *
 * @namespace MageStack\ApiIntegration\Model\Config\Endpoint
 */
class EndpointComponentConfig
{
    private const PATH_REQUEST_BUILDER = 'request_builder';
    private const PATH_REQUEST_VALIDATOR = 'request_validator';
    private const PATH_RESPONSE_HANDLER = 'response_handler';
    private const PATH_RESPONSE_VALIDATOR = 'response_validator';

    public function __construct(
        private readonly EndpointValueReader $valueReader,
        private readonly ApiComponentResolver $apiComponentResolver
    ) {
    }

    public function getRequestBuilder(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?RequestBuilderInterface {
        return $this->apiComponentResolver->getRequestBuilder(
            $this->valueReader->getNullableString(
                $apiCode,
                $websiteCode,
                $endpointCode,
                self::PATH_REQUEST_BUILDER
            )
        );
    }

    public function getRequestValidator(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?RequestValidatorInterface {
        return $this->apiComponentResolver->getRequestValidator(
            $this->valueReader->getNullableString(
                $apiCode,
                $websiteCode,
                $endpointCode,
                self::PATH_REQUEST_VALIDATOR
            )
        );
    }

    public function getResponseHandler(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?ResponseHandlerInterface {
        return $this->apiComponentResolver->getResponseHandler(
            $this->valueReader->getNullableString(
                $apiCode,
                $websiteCode,
                $endpointCode,
                self::PATH_RESPONSE_HANDLER
            )
        );
    }

    public function getResponseValidator(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?ResponseValidatorInterface {
        return $this->apiComponentResolver->getResponseValidator(
            $this->valueReader->getNullableString(
                $apiCode,
                $websiteCode,
                $endpointCode,
                self::PATH_RESPONSE_VALIDATOR
            )
        );
    }
}
