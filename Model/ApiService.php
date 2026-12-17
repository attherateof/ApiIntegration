<?php

declare(strict_types=1);

/**
 * MageStack
 *
 * @category MageStack
 * @package MageStack_ApiIntegration
 * @license MIT
 */

namespace MageStack\ApiIntegration\Model;

use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Api\ApiRequestInterface;
use MageStack\ApiIntegration\Api\ApiServiceInterface;
use MageStack\ApiIntegration\Model\Cache\ApiResponseCache;
use MageStack\ApiIntegration\Model\Api\EndpointRequestFactory;
use MageStack\ApiIntegration\Model\Api\EndpointDispatcher;
use Psr\Log\LoggerInterface;

/**
 * Orchestrates execution of a configured API endpoint.
 *
 * Pipeline: validate enabled state -> prepare request -> cache lookup ->
 * dispatch -> validate response -> cache response -> handle response.
 */
class ApiService implements ApiServiceInterface
{
    public function __construct(
        private readonly ApiConfigService $apiConfiguration,
        private readonly EndpointRequestFactory $requestFactory,
        private readonly EndpointDispatcher $dispatcher,
        private readonly ApiResponseCache $responseCache,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Execute a configured API endpoint.
     *
     * @throws \Throwable
     */
    public function execute(ApiRequestInterface $apiRequest): mixed
    {
        $this->assertEnabled($apiRequest);

        $method = strtoupper(
            $this->apiConfiguration->getEndpointMethod(
                $apiRequest->getApiCode(),
                $apiRequest->getWebsiteCode(),
                $apiRequest->getEndpointCode()
            )
        );

        $this->requestFactory->create($apiRequest, $method);

        // Do not serve cached responses for queued retries.
        $cacheKey = $apiRequest->getAttempt() === 0
            ? $this->responseCache->resolveKey(
                $apiRequest,
                $method
            ) : null;

        $response = $cacheKey !== null
            ? $this->responseCache->load($cacheKey)
            : null;

        if ($response !== null) {
            $this->logger->info(
                '[MageStack][ApiIntegration][Cache] Serving API response from cache',
                [
                    'api_code' => $apiRequest->getApiCode(),
                    'website_code' => $apiRequest->getWebsiteCode(),
                    'endpoint_code' => $apiRequest->getEndpointCode(),
                ]
            );
        } else {
            $response = $this->dispatcher->dispatch(
                $apiRequest,
                $method
            );

            $this->apiConfiguration
                ->getEndpointResponseValidator(
                    $apiRequest->getApiCode(),
                    $apiRequest->getWebsiteCode(),
                    $apiRequest->getEndpointCode()
                )
                ?->validate($apiRequest, $response);

            if ($cacheKey !== null && $this->isCacheable($response) && ($method === 'GET' || $method === 'HEAD')) {
                $this->responseCache->save(
                    $cacheKey,
                    $response,
                    $apiRequest
                );
            }
        }

        return $this->apiConfiguration->getEndpointResponseHandler(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        )?->handle($apiRequest, $response) ?? $response;
    }

    /**
     * Determine whether an API response can be cached.
     *
     * @param array<string, mixed> $response
     */
    private function isCacheable(array $response): bool
    {
        $status = (int) ($response['status_code'] ?? 0);

        return $status >= 200 && $status < 300;
    }

    /**
     * Validate API and endpoint enabled states.
     *
     * @throws LocalizedException
     */
    private function assertEnabled(ApiRequestInterface $apiRequest): void
    {
        if (!$this->apiConfiguration->isEnabled(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode()
        )) {
            throw new LocalizedException(__(
                'API "%1" is disabled for website "%2".',
                $apiRequest->getApiCode(),
                $apiRequest->getWebsiteCode()
            ));
        }

        if (!$this->apiConfiguration->isEndpointEnabled(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        )) {
            throw new LocalizedException(__(
                'Endpoint "%1" of API "%2" is disabled for website "%3".',
                $apiRequest->getApiCode(),
                $apiRequest->getWebsiteCode(),
                $apiRequest->getEndpointCode()
            ));
        }
    }
}
