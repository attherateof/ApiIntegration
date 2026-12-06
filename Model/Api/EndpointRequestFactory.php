<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use MageStack\ApiIntegration\Model\Api\Resilience\IdempotencyKeyResolver;
use MageStack\ApiIntegration\Model\ApiConfigService;

/**
 * Creates a validated request without injecting credentials.
 */
class EndpointRequestFactory
{
    public function __construct(
        private readonly ApiConfigService $apiConfiguration,
        private readonly IdempotencyKeyResolver $idempotencyKeyResolver
    ) {}


    public function create(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $method,
        array $context
    ): array {

        $idempotencyEnabled = $this->apiConfiguration->getIdempotencyEnabled(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $idempotencyMethods = $this->apiConfiguration->getIdempotencyMethods(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        if (
            $idempotencyEnabled
            && in_array(strtoupper(trim($method)), $idempotencyMethods, true)
        ) {
            $context = $this->idempotencyKeyResolver->attach(
                $context,
                $this->idempotencyKeyResolver->resolve($context)
            );
        }

        // Never pass the internal idempotency context field to a request builder.
        $builderContext = $this->idempotencyKeyResolver->detach($context);

        $this->apiConfiguration
            ->getEndpointRequestValidator($apiCode, $websiteCode, $endpointCode)
            ?->validate($builderContext);

        $builder = $this->apiConfiguration->getEndpointRequestBuilder(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $request = $builder !== null
            ? $builder->build($builderContext, $apiCode, $websiteCode, $endpointCode)
            : $builderContext;

        return ['request' => $request, 'context' => $context];
    }

    /**
     * Adds the idempotency header only if the request does not already contain it.
     *
     * @param array<string, mixed> $request
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function addIdempotencyHeader(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        array $request,
        array $context,
    ): array {
        $key = $context[IdempotencyKeyResolver::CONTEXT_KEY] ?? null;

        $isIdemPotencyEnabled = $this->apiConfiguration->getIdempotencyEnabled(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        if (!$isIdemPotencyEnabled || !is_string($key) || $key === '') {
            return $request;
        }

        $headers = (array)($request['header'] ?? []);

        $headerName = $this->apiConfiguration->getIdempotencyHeader(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        if (array_key_exists(strtolower($headerName), array_change_key_case($headers))) {
            return $request;
        }

        $headers[$headerName] = $key;
        $request['header'] = $headers;

        return $request;
    }
}
