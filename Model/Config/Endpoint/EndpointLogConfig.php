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

/**
 * Provides the endpoint request and response logging switches;
 *
 * Class EndpointLogConfig
 *
 * @namespace MageStack\ApiIntegration\Model\Config\Endpoint
 */
class EndpointLogConfig
{
    private const PATH_REQUEST_PAYLOAD = 'log.request.payload';
    private const PATH_REQUEST_HEADERS = 'log.request.headers';
    private const PATH_REQUEST_URL = 'log.request.url';
    private const PATH_REQUEST_QUERY = 'log.request.query';
    private const PATH_RESPONSE_HEADERS = 'log.response.headers';
    private const PATH_RESPONSE_RAW = 'log.response.raw';

    public function __construct(private readonly EndpointValueReader $valueReader)
    {
    }

    public function isRequestPayloadLogged(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->valueReader->getBool(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_REQUEST_PAYLOAD
        );
    }

    public function isRequestHeadersLogged(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->valueReader->getBool(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_REQUEST_HEADERS
        );
    }

    public function isRequestUrlLogged(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->valueReader->getBool(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_REQUEST_URL
        );
    }

    public function isRequestQueryLogged(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->valueReader->getBool(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_REQUEST_QUERY
        );
    }

    public function isResponseHeadersLogged(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->valueReader->getBool(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_RESPONSE_HEADERS
        );
    }

    public function isResponseRawLogged(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): bool {
        return $this->valueReader->getBool(
            $apiCode,
            $websiteCode,
            $endpointCode,
            self::PATH_RESPONSE_RAW
        );
    }
}
