<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use MageStack\ApiIntegration\Model\Api\Resilience\IdempotencyKeyResolver;
use MageStack\ApiIntegration\Model\ApiConfigService;
use MageStack\ApiIntegration\Api\ApiRequestInterface;

/**
 * Creates a validated request without injecting credentials.
 */
class EndpointRequestFactory
{
    public function __construct(
        private readonly ApiConfigService $apiConfiguration,
        private readonly IdempotencyKeyResolver $idempotencyKeyResolver
    ) {}


    public function create(ApiRequestInterface $apiRequest, string $method): void
    {
        $this->apiConfiguration->getEndpointRequestValidator(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        )?->validate($apiRequest);

        $this->apiConfiguration->getEndpointRequestBuilder(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        )?->build($apiRequest);

        $idempotencyEnabled = $this->apiConfiguration->getIdempotencyEnabled(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        );

        $idempotencyMethods = $this->apiConfiguration->getIdempotencyMethods(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        );

        if (
            $idempotencyEnabled
            && in_array(strtoupper(trim($method)), $idempotencyMethods, true)
        ) {
            if (!$this->idempotencyKeyResolver->isExists($apiRequest)) {
                $this->idempotencyKeyResolver->attach(
                    $apiRequest,
                    $this->idempotencyKeyResolver->resolve($apiRequest)
                );
            }
        }
    }
}
