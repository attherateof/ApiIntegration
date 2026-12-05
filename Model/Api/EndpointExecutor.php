<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   Amit Biswas
 * @license  MIT
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Api\ApiConfigurationInterface;
use MageStack\ApiIntegration\Api\EndpointConfigurationInterface;
use MageStack\ApiIntegration\Model\Api\Http\Client as HttpClient;
use MageStack\ApiIntegration\Model\Api\RetryExecutor;
use MageStack\ApiIntegration\Model\Cache\ApiResponseCache;

/**
 * Executes configured API endpoints.
 */
class EndpointExecutor
{
    public function __construct(
        private readonly ApiConfigurationInterface $apiConfiguration,
        private readonly EndpointConfigurationInterface $endpointConfiguration,
        private readonly HttpClient $httpClient,
        private readonly RetryExecutor $retryExecutor,
        private readonly ApiResponseCache $responseCache
    ) {}

    /**
     * Ensure the API and endpoint are enabled.
     *
     * @throws LocalizedException
     */
    public function assertEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): void {
        if (!$this->apiConfiguration->isEnabled($apiCode, $websiteCode)) {
            throw new LocalizedException(
                __('API "%1" is disabled for website "%2".', $apiCode, $websiteCode)
            );
        }

        if (!$this->endpointConfiguration->isEndpointEnabled(
            $apiCode,
            $websiteCode,
            $endpointCode
        )) {
            throw new LocalizedException(
                __(
                    'Endpoint "%1" of API "%2" is disabled for website "%3".',
                    $endpointCode,
                    $apiCode,
                    $websiteCode
                )
            );
        }
    }

    /**
     * Execute a prepared endpoint request.
     *
     * @param array<string, mixed> $context
     *
     * @return mixed
     *
     * @throws \Throwable
     */
    public function execute(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        array $context = [],
        int $attempt = 0
    ): mixed {

        $method = strtoupper(
            $this->endpointConfiguration->getEndpointMethod(
                $apiCode,
                $websiteCode,
                $endpointCode
            )
        );

        $request = $this->buildRequest(
            $apiCode,
            $websiteCode,
            $endpointCode,
            $context
        );

        // Do not load cached responses when processing a queued retry.
        $cacheKey = $attempt === 0
            ? $this->responseCache->resolveKey(
                $apiCode,
                $websiteCode,
                $endpointCode,
                $method,
                $request
            )
            : null;

        $response = $cacheKey !== null
            ? $this->responseCache->load($cacheKey)
            : null;

        if ($response === null) {
            $response = $this->dispatch(
                $apiCode,
                $websiteCode,
                $endpointCode,
                $method,
                $request,
                $context,
                $attempt
            );

            $this->endpointConfiguration
                ->getEndpointResponseValidator(
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                )
                ?->validate($response);

            if ($cacheKey !== null) {
                $this->responseCache->save(
                    $cacheKey,
                    $response,
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                );
            }
        } else {
            // log the API to mention cache response 
        }

        $handler = $this->endpointConfiguration->getEndpointResponseHandler(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        return $handler !== null
            ? $handler->handle(
                $response,
                $apiCode,
                $websiteCode,
                $endpointCode
            )
            : $response;
    }

    /**
     * Build and validate an endpoint request.
     *
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function buildRequest(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        array $context = []
    ): array {
        // rename to endpoint context validator
        $this->endpointConfiguration
            ->getEndpointRequestValidator($apiCode, $websiteCode, $endpointCode)
            ?->validate($context);

        $builder = $this->endpointConfiguration->getEndpointRequestBuilder(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $request = $builder !== null
            ? $builder->build($context, $apiCode, $websiteCode, $endpointCode)
            : $context;

        return $request;
    }

    /**
     * Dispatch an HTTP request and schedule asynchronous retry if required.
     *
     * @param array<string, mixed> $request
     * @param array<string, mixed> $context
     *
     * @return array{status_code: int, headers: array<string, mixed>, body: string, data: mixed}
     */
    private function dispatch(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $method,
        array $request,
        array $context,
        int $attempt
    ): array {
        $url = $this->endpointConfiguration->getEndpointUrl(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $timeout = $this->endpointConfiguration->getEndpointTimeout(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $header = (array)($request['header'] ?? []);
        $query = (array)($request['query'] ?? []);
        $body = (array)($request['body'] ?? []);

        if (empty($header) && empty($body) && empty($query)) {
            throw new LocalizedException(
                __(
                    'At least one of the request Headers, Body, or Query Parameters must be provided for API "%1", website "%2", endpoint "%3".',
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                )
            );
        }

        $response = $this->httpClient->send(
            $method,
            $url,
            $timeout,
            $header,
            $body,
            $query
        );

        // Schedules a queue retry only when the response status matches the retry policy.
        $this->retryExecutor->execute(
            $context,
            $apiCode,
            $websiteCode,
            $endpointCode,
            $response['status_code'],
            $attempt
        );

        return $response;
    }
}
