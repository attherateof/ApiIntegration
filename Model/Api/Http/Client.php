<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @license  MIT
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api\Http;

use Magento\Framework\HTTP\LaminasClientFactory;
use Magento\Framework\Serialize\SerializerInterface;
use MageStack\ApiIntegration\Model\Api\Http\CallIdGenerator;
use MageStack\ApiIntegration\Model\Api\Log;
use Throwable;

class Client
{
    public function __construct(
        private readonly LaminasClientFactory $clientFactory,
        private readonly SerializerInterface $serializer,
        private readonly Log $apiCallLogger,
        private readonly CallIdGenerator $apiCallIdGenerator
    ) {}

    /**
     * @inheritDoc
     */
    public function send(
        string $method,
        string $url,
        array $request,
        int $timeout
    ): array {
        // Generate a unique ID for every API call.
        $apiCallId = $this->apiCallIdGenerator->generate();

        $headers = (array)($request['headers'] ?? []);
        $query = (array)($request['query'] ?? []);
        $body = $request['body'] ?? null;

        $requestBody = null;

        if ($body !== null && $body !== '') {
            if (is_array($body)) {
                $requestBody = $this->serializer->serialize($body);

                $headers += [
                    'Content-Type' => 'application/json',
                ];
            } else {
                $requestBody = (string)$body;
            }
        }

        // Log request before executing HTTP call.
        $this->apiCallLogger->logRequest($apiCallId, [
            'method' => strtoupper($method),
            'url' => $url,
            'query' => $query,
            'headers' => $headers,
            'body' => $requestBody,
            'timeout' => $timeout,
        ]);

        $startTime = hrtime(true);

        try {
            $client = $this->clientFactory->create();

            $client->setUri($url);
            $client->setMethod($method);
            $client->setOptions([
                'timeout' => $timeout,
            ]);

            if ($query !== []) {
                $client->setParameterGet($query);
            }

            if ($requestBody !== null) {
                $client->setRawBody($requestBody);
            }

            $client->setHeaders($headers);

            $response = $client->send();

            $rawBody = (string)$response->getBody();

            $responseData = [
                'status_code' => (int)$response->getStatusCode(),
                'headers' => $response->getHeaders()->toArray(),
                'body' => $rawBody,
                'data' => $this->decode($rawBody),
            ];

            $duration = $this->getDuration($startTime);

            // Log complete response.
            $this->apiCallLogger->logResponse($apiCallId, [
                'status_code' => $responseData['status_code'],
                'headers' => $responseData['headers'],
                'body' => $responseData['body'],
                'data' => $responseData['data'],
                'duration_ms' => $duration,
            ]);

            // Return the original response structure with API call ID.
            return [
                'api_call_id' => $apiCallId,
                ...$responseData,
            ];
        } catch (Throwable $exception) {
            $duration = $this->getDuration($startTime);

            // Log exception as the second log entry.
            $this->apiCallLogger->logResponse($apiCallId, [
                'duration_ms' => $duration,
                'exception' => [
                    'class' => get_class($exception),
                    'message' => $exception->getMessage(),
                    'code' => $exception->getCode(),
                    'file' => $exception->getFile(),
                    'line' => $exception->getLine(),
                ],
            ]);

            // Preserve original exception handling.
            throw $exception;
        }
    }

    private function decode(string $body): mixed
    {
        if ($body === '') {
            return null;
        }

        try {
            return $this->serializer->unserialize($body);
        } catch (\InvalidArgumentException $exception) {
            return null;
        }
    }

    private function getDuration(int $startTime): float
    {
        return round(
            (hrtime(true) - $startTime) / 1_000_000,
            2
        );
    }
}
