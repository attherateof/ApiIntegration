<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license  MIT
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api\Http;

use InvalidArgumentException;
use Laminas\Http\Response;
use Magento\Framework\HTTP\LaminasClientFactory;
use Magento\Framework\Serialize\SerializerInterface;
use MageStack\ApiIntegration\Api\ApiRequestInterface;
use MageStack\ApiIntegration\Model\Api\CallIdGenerator;
use MageStack\ApiIntegration\Model\Api\Log;
use Throwable;

/**
 * Sends API requests over HTTP and logs each exchange;
 *
 * Class Client
 * @namespace MageStack\ApiIntegration\Model\Api\Http
 */
class Client
{
    public function __construct(
        private readonly LaminasClientFactory $clientFactory,
        private readonly SerializerInterface $serializer,
        private readonly Log $logger,
        private readonly CallIdGenerator $apiCallIdGenerator
    ) {
    }

    /**
     * Send the request and return the response data with its API call ID.
     *
     * @return array{api_call_id: mixed, status_code: int, headers: array, body: string, data: mixed}
     * @throws Throwable
     */
    public function send(
        ApiRequestInterface $apiRequest,
        string $method,
        string $url,
        int $timeout
    ): array {
        $apiCallId = $this->apiCallIdGenerator->generate();
        $query = $apiRequest->getQuery();
        $body = $apiRequest->getBody();
        $requestBody = $body !== [] ? $this->serializer->serialize($body) : null;
        $headers = $apiRequest->getHeaders() + ['Content-Type' => 'application/json'];

        $this->logger->logRequest($apiRequest, $apiCallId, [
            'method' => strtoupper($method),
            'url' => $url,
            'timeout' => $timeout,
        ]);

        $startTime = hrtime(true);

        try {
            $response = $this->execute($method, $url, $timeout, $query, $headers, $requestBody);
            $duration = $this->getDuration($startTime);
            $rawBody = (string)$response->getBody();
            $responseData = [
                'status_code' => (int)$response->getStatusCode(),
                'headers' => $response->getHeaders()->toArray(),
                'body' => $rawBody,
                'data' => $this->decode($rawBody),
            ];
        } catch (Throwable $th) {
            $this->logger->logFailure($apiRequest, $apiCallId, [
                'duration_ms' => $this->getDuration($startTime),
                'exception' => [
                    'message' => $th->getMessage(),
                    'stack_trace' => $th->getTraceAsString()
                ],
            ]);

            throw $th;
        }

        $this->logger->logResponse(
            $apiRequest,
            $apiCallId,
            $responseData + ['duration_ms' => $duration]
        );

        return ['api_call_id' => $apiCallId] + $responseData;
    }

    /**
     * Configure the HTTP client and perform the call.
     */
    private function execute(
        string $method,
        string $url,
        int $timeout,
        array $query,
        array $headers,
        ?string $requestBody
    ): Response {
        $client = $this->clientFactory->create();
        $client->setUri($url);
        $client->setMethod($method);
        $client->setHeaders($headers);
        $client->setOptions([
            'timeout' => $timeout,
            'maxredirects' => 0,
            'sslverifypeer' => true,
            'sslverifyhost' => 2,
        ]);

        if ($query !== []) {
            $client->setParameterGet($query);
        }

        if ($requestBody !== null) {
            $client->setRawBody($requestBody);
        }

        return $client->send();
    }

    /**
     * Decode a response body, returning null when it is empty or invalid.
     */
    private function decode(string $body): mixed
    {
        if ($body === '') {
            return null;
        }

        try {
            return $this->serializer->unserialize($body);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function getDuration(int $startTime): float
    {
        return round((hrtime(true) - $startTime) / 1_000_000, 2);
    }
}
