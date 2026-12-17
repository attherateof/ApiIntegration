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

namespace MageStack\ApiIntegration\Model\Api;

use MageStack\ApiIntegration\Api\ApiRequestInterface;
use MageStack\ApiIntegration\Model\ApiConfigService;
use MageStack\ApiIntegration\Model\Retry\RecordManager;
use MageStack\ApiIntegration\Model\Retry\RetryTimeCalculator;
use Psr\Log\LoggerInterface;

class ScheduleRetry
{
    public function __construct(
        private readonly ApiConfigService $endpointConfiguration,
        private readonly RecordManager $retryRecordManager,
        private readonly RetryTimeCalculator $retryTimeCalculator,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Evaluate the response and schedule a retry when eligible.
     *
     * An empty response or missing status code is treated as a transport failure.
     */
    public function execute(
        ApiRequestInterface $apiRequest,
        array $response = []
    ): void {
        $hasStatusCode = isset($response['status_code']);
        $statusCode = (int) ($response['status_code'] ?? 0);
        $isTransportFailure = !$hasStatusCode || $statusCode <= 0;

        if (!$isTransportFailure && $statusCode >= 200 && $statusCode < 300) {
            $this->retryRecordManager->clearByApiRequest($apiRequest);
            return;
        }

        if (!$this->isRetryEnabled($apiRequest)) {
            $this->retryRecordManager->clearByApiRequest($apiRequest);
            return;
        }

        if (!$isTransportFailure && !$this->isRetryEligible($apiRequest, $statusCode)) {
            $this->retryRecordManager->clearByApiRequest($apiRequest);

            $this->logger->info(
                '[MageStack][ApiIntegration][Retry] Response status is not configured for retry.',
                $this->getLogContext($apiRequest, $statusCode)
            );

            return;
        }

        if (!$this->hasAttemptsRemaining($apiRequest)) {
            $this->retryRecordManager->markMaxAttemptExceededByApiRequest($apiRequest);

            $this->logger->warning(
                '[MageStack][ApiIntegration][Retry] Maximum retry attempts reached.',
                array_merge(
                    $this->getLogContext($apiRequest, $statusCode),
                    [
                        'attempt' => $apiRequest->getAttempt(),
                        'failure_type' => $isTransportFailure
                            ? 'transport'
                            : 'http',
                    ]
                )
            );

            return;
        }

        $nextRetryAt = $this->calculateNextRetryAt($apiRequest);

        $retryId = $this->retryRecordManager->scheduleByApiRequest(
            $apiRequest,
            $nextRetryAt
        );

        $this->logger->warning(
            '[MageStack][ApiIntegration][Retry] Retry scheduled.',
            array_merge(
                $this->getLogContext($apiRequest, $statusCode),
                [
                    'attempt' => $apiRequest->getAttempt() + 1,
                    'next_retry_at' => $nextRetryAt,
                    'retry_id' => $retryId,
                    'failure_type' => $isTransportFailure
                        ? 'transport'
                        : 'http',
                ]
            )
        );
    }

    /**
     * Check whether retry is enabled for the endpoint.
     */
    private function isRetryEnabled(ApiRequestInterface $apiRequest): bool
    {
        return $this->endpointConfiguration->isEndpointRetryEnabled(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        );
    }

    /**
     * Check whether the response status code is eligible for retry.
     */
    private function isRetryEligible(
        ApiRequestInterface $apiRequest,
        int $statusCode
    ): bool {
        $eligibleStatusCodes = $this->endpointConfiguration->getEndpointRetryHttpCodes(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        );

        return in_array($statusCode, $eligibleStatusCodes, true);
    }

    /**
     * Check whether more retry attempts are available.
     */
    private function hasAttemptsRemaining(ApiRequestInterface $apiRequest): bool
    {
        $maxAttempts = $this->endpointConfiguration->getEndpointRetryMaxAttempts(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        );

        return $apiRequest->getAttempt() < $maxAttempts;
    }

    /**
     * Calculate the next retry timestamp.
     */
    private function calculateNextRetryAt(ApiRequestInterface $apiRequest): string
    {
        $backoffMultiplier = $this->endpointConfiguration->getEndpointRetryBackoffMultiplier(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        );

        $initialDelay = $this->endpointConfiguration->getEndpointRetryInitialDelay(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        );

        return $this->retryTimeCalculator->calculate(
            (int) $initialDelay,
            $backoffMultiplier,
            $apiRequest->getAttempt() + 1
        );
    }

    /**
     * Build common retry log context.
     */
    private function getLogContext(
        ApiRequestInterface $apiRequest,
        int $statusCode
    ): array {
        return [
            'api_code' => $apiRequest->getApiCode(),
            'website_code' => $apiRequest->getWebsiteCode(),
            'endpoint_code' => $apiRequest->getEndpointCode(),
            'status_code' => $statusCode,
            'retry_id' => $apiRequest->getRetryId(),
        ];
    }
}
