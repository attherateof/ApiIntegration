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

namespace MageStack\ApiIntegration\Model\Api;

use MageStack\ApiIntegration\Api\ApiRequestInterface;
use MageStack\ApiIntegration\Model\Api\Log\Sanitizer;
use MageStack\ApiIntegration\Model\ApiConfigService;
use Psr\Log\LoggerInterface;

/**
 * Logs API exchanges as the endpoint config allows;
 *
 * Class Log
 *
 * @namespace MageStack\ApiIntegration\Model\Api
 */
class Log
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly ApiConfigService $apiConfigService,
        private readonly Sanitizer $sanitizer
    ) {
    }

    /**
     * @param array<string, mixed> $request method, timeout and url
     */
    public function logRequest(ApiRequestInterface $apiRequest, string $apiCallId, array $request): void
    {
        $context = $this->getContext($apiRequest);
        $endpoint = array_values($context);
        $canLogUrl = $this->apiConfigService->isEndpointRequestUrlLogged(...$endpoint);
        $canLogHeaders = $this->apiConfigService->isEndpointRequestHeadersLogged(...$endpoint);
        $canLogBody = $this->apiConfigService->isEndpointRequestPayloadLogged(...$endpoint);
        $canLogQuery = $this->apiConfigService->isEndpointRequestQueryLogged(...$endpoint);

        $this->write('Request', $apiCallId, $context + [
            'method' => $request['method'] ?? null,
            'timeout' => $request['timeout'] ?? null,
            'url' => $canLogUrl ? ($request['url'] ?? null) : null,
            'query' => $canLogQuery ? $apiRequest->getQuery() : null,
            'header' => $canLogHeaders ? $apiRequest->getHeaders() : null,
            'body' => $canLogBody ? $apiRequest->getBody() : null,
        ]);
    }

    /**
     * @param array<string, mixed> $response status_code, duration_ms, headers and body
     */
    public function logResponse(ApiRequestInterface $apiRequest, string $apiCallId, array $response): void
    {
        $context = $this->getContext($apiRequest);
        $endpoint = array_values($context);
        $canLogHeaders = $this->apiConfigService->isEndpointResponseHeadersLogged(...$endpoint);
        $canLogRaw = $this->apiConfigService->isEndpointResponseRawLogged(...$endpoint);

        $this->write('Response', $apiCallId, $context + [
            'status_code' => $response['status_code'] ?? null,
            'duration_ms' => $response['duration_ms'] ?? null,
            'headers' => $canLogHeaders ? ($response['headers'] ?? null) : null,
            'raw_body' => $canLogRaw ? ($response['body'] ?? null) : null,
        ]);
    }

    /**
     * Failures are always logged.
     *
     * @param array<string, mixed> $failure duration_ms and exception
     */
    public function logFailure(ApiRequestInterface $apiRequest, string $apiCallId, array $failure): void
    {
        $exception = $failure['exception'] ?? [];

        $this->write('Failure', $apiCallId, $this->getContext($apiRequest) + [
            'duration_ms' => $failure['duration_ms'] ?? null,
            'error_message' => $exception['message'] ?? null,
            'stack_trace' => $exception['stack_trace'] ?? null,
            'exception' => array_diff_key($exception, ['message' => true, 'stack_trace' => true]),
        ]);
    }

    /**
     * @return array{api_code: string, website: string, endpoint: string}
     */
    private function getContext(ApiRequestInterface $apiRequest): array
    {
        return [
            'api_code' => $apiRequest->getApiCode(),
            'website' => $apiRequest->getWebsiteCode(),
            'endpoint' => $apiRequest->getEndpointCode(),
        ];
    }

    private function write(string $type, string $apiCallId, array $data): void
    {
        $this->logger->info(
            sprintf('[MageStack][ApiIntegration][%s]', $type),
            ['api_call_id' => $apiCallId] + $this->sanitizer->sanitize($data)
        );
    }
}
