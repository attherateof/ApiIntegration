<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license  MIT
 * @link     https://example.com/replace-with-module-link
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Retry\Queue;

use MageStack\ApiIntegration\Api\ApiRequestInterfaceFactory;
use MageStack\ApiIntegration\Api\ApiServiceInterface;
use Psr\Log\LoggerInterface;
use Throwable;

class Consumer
{
    public function __construct(
        private readonly ApiServiceInterface $apiService,
        private readonly ApiRequestInterfaceFactory $apiRequestFactory,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Process a retry message.
     *
     * @param array $retry
     */
    public function process(array $retry): void
    {
        if (!$this->isValidRetryMessage($retry)) {
            $this->logger->error(
                '[MageStack][ApiRetry] Invalid retry message.',
                ['retry' => $retry]
            );

            return;
        }

        $retryId = $retry['entity_id'];

        try {
            $apiRequest = $this->apiRequestFactory
                ->create()
                ->setApiCode($retry['api_code'])
                ->setWebsiteCode($retry['website_code'])
                ->setEndpointCode($retry['endpoint_code'])
                ->setHeaders($retry['headers'])
                ->setBody($retry['body'])
                ->setQuery($retry['query'])
                ->setUriParams($retry['uri_params'])
                ->setRetryId($retryId)
                ->setAttempt($retry['attempt'])
                ->setApplyAuth($retry['apply_auth']);

            $this->apiService->execute($apiRequest);
        } catch (Throwable $exception) {
            $this->logger->critical(
                '[MageStack][ApiRetry] Failed to process retry message.',
                [
                    'retry_id' => $retryId,
                    'api_code' => $retry['api_code'],
                    'website_code' => $retry['website_code'],
                    'endpoint_code' => $retry['endpoint_code'],
                    'attempt' => $retry['attempt'],
                    'exception' => $exception,
                ]
            );
        }
    }

    /**
     * Validate required retry message fields.
     */
    private function isValidRetryMessage(array $retry): bool
    {
        $requiredFields = [
            'entity_id',
            'api_code',
            'website_code',
            'endpoint_code',
            'headers',
            'body',
            'query',
            'uri_params',
            'attempt',
            'apply_auth',
        ];

        foreach ($requiredFields as $field) {
            if (!array_key_exists($field, $retry)) {
                return false;
            }
        }

        return (int) $retry['entity_id'] > 0
            && (string) $retry['api_code'] !== ''
            && (string) $retry['website_code'] !== ''
            && (string) $retry['endpoint_code'] !== ''
            && (int) $retry['attempt'] >= 1;
    }
}
