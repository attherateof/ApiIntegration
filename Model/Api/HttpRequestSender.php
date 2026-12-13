<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Model\Api\Http\Client as HttpClient;
use MageStack\ApiIntegration\Model\ApiConfigService;
use MageStack\ApiIntegration\Api\ApiRequestInterface;

/**
 * Applies authentication, validates the transport payload and sends HTTP requests.
 */
class HttpRequestSender
{
    public function __construct(
        private readonly ApiConfigService $apiConfiguration,
        private readonly HttpClient $httpClient,
        private readonly AuthApplier $authApplier
    ) {}

    /**
     * @param array<string, mixed> $request
     * @return array{status_code: int, headers: array<string, mixed>, body: string, data: mixed}
     */
    public function send(
        ApiRequestInterface $apiRequest,
        string $method
    ): array {
        if ($apiRequest->shouldApplyAuth()) {
            $this->authApplier->apply($apiRequest);
        }

        $headers = (array)($apiRequest->getHeaders() ?? []);
        $query = (array)($apiRequest->getQuery() ?? []);
        $body = (array)($apiRequest->getBody() ?? []);

        if (empty($headers) && empty($body) && empty($query)) {
            throw new LocalizedException(__(
                'At least one of the request Headers, Body, or Query Parameters must be provided '
                    . 'for API "%1", website "%2", endpoint "%3".',
                $apiRequest->getApiCode(),
                $apiRequest->getWebsiteCode(),
                $apiRequest->getEndpointCode()
            ));
        }

        $timeOut = $this->apiConfiguration->getEndpointTimeout(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        );

        $url = $this->apiConfiguration->getEndpointUrl(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        );

        // replace uri params in the url
        // check in the url if any dynamic part exists, pattern for dynamic part is {dynamic}
        // if yes, then replace all by $apiRequest->getUriParams()
        // then pass the modified url

        return $this->httpClient->send(
            $method,
            $url,
            $timeOut,
            $headers,
            $body,
            $query
        );
    }
}
