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
use MageStack\ApiIntegration\Model\ApiConfigService;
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
class ApiService
{
    public function __construct(
        private readonly ApiConfigService $apiConfiguration,
        private readonly EndpointRequestFactory $requestFactory,
        private readonly EndpointDispatcher $dispatcher,
        private readonly ApiResponseCache $responseCache,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * @param array<string, mixed> $context
     * @throws \Throwable
     */
    public function execute(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        array $context = [],
        int $attempt = 0,
        bool $applyAuth = true
    ): mixed {
        $this->assertEnabled(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $method = strtoupper($this->apiConfiguration->getEndpointMethod(
            $apiCode,
            $websiteCode,
            $endpointCode
        ));

        $prepared = $this->requestFactory->create(
            $apiCode,
            $websiteCode,
            $endpointCode,
            $method,
            $context
        );

        $request = $prepared['request'];
        $context = $prepared['context'];

        // Do not serve cached responses for queued retries.
        $cacheKey = $attempt === 0
            ? $this->responseCache->resolveKey(
                $apiCode,
                $websiteCode,
                $endpointCode,
                $method,
                $request
            )
            : null;

        $response = $cacheKey !== null ? $this->responseCache->load($cacheKey) : null;

        if ($response !== null) {
            $this->logger->info(
                '[MageStack][ApiIntegration][Cache] Serving API response from cache',
                [
                    'api_code' => $apiCode,
                    'website_code' => $websiteCode,
                    'endpoint_code' => $endpointCode,
                ]
            );
        } else {
            $response = $this->dispatcher->dispatch(
                $apiCode,
                $websiteCode,
                $endpointCode,
                $method,
                $request,
                $context,
                $attempt,
                $applyAuth
            );

            $this->apiConfiguration
                ->getEndpointResponseValidator($apiCode, $websiteCode, $endpointCode)
                ?->validate($response);

            if ($cacheKey !== null && $this->isCacheable($response)) {
                $this->responseCache->save(
                    $cacheKey,
                    $response,
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                );
            }
        }

        $handler = $this->apiConfiguration->getEndpointResponseHandler(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        return $handler !== null
            ? $handler->handle($response, $apiCode, $websiteCode, $endpointCode)
            : $response;
    }

    /** @param array<string, mixed> $response */
    private function isCacheable(array $response): bool
    {
        $status = (int)($response['status_code'] ?? 0);
        return $status >= 200 && $status < 300;
    }


    /** @throws LocalizedException */
    private function assertEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): void {
        if (!$this->apiConfiguration->isEnabled($apiCode, $websiteCode)) {
            throw new LocalizedException(__(
                'API "%1" is disabled for website "%2".',
                $apiCode,
                $websiteCode
            ));
        }

        if (!$this->apiConfiguration->isEndpointEnabled(
            $apiCode,
            $websiteCode,
            $endpointCode
        )) {
            throw new LocalizedException(__(
                'Endpoint "%1" of API "%2" is disabled for website "%3".',
                $endpointCode,
                $apiCode,
                $websiteCode
            ));
        }
    }
}
