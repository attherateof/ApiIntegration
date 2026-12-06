<?php
declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Model\Api\Http\Client as HttpClient;
use MageStack\ApiIntegration\Model\ApiConfigService;

/**
 * Applies authentication, validates the transport payload and sends HTTP requests.
 */
class HttpRequestSender
{
    public function __construct(
        private readonly ApiConfigService $apiConfiguration,
        private readonly HttpClient $httpClient,
        private readonly AuthApplier $authApplier
    ) {
    }

    /**
     * @param array<string, mixed> $request
     * @return array{status_code: int, headers: array<string, mixed>, body: string, data: mixed}
     */
    public function send(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $method,
        array $request,
        bool $applyAuth
    ): array {
        if ($applyAuth) {
            $request = $this->authApplier->apply($apiCode, $websiteCode, $request);
        }

        $headers = (array)($request['header'] ?? []);
        $query = (array)($request['query'] ?? []);
        $body = (array)($request['body'] ?? []);

        if (empty($headers) && empty($body) && empty($query)) {
            throw new LocalizedException(__(
                'At least one of the request Headers, Body, or Query Parameters must be provided '
                . 'for API "%1", website "%2", endpoint "%3".',
                $apiCode,
                $websiteCode,
                $endpointCode
            ));
        }

        return $this->httpClient->send(
            $method,
            $this->apiConfiguration->getEndpointUrl($apiCode, $websiteCode, $endpointCode),
            $this->apiConfiguration->getEndpointTimeout($apiCode, $websiteCode, $endpointCode),
            $headers,
            $body,
            $query
        );
    }
}
