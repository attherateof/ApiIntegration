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

use InvalidArgumentException;
use MageStack\ApiIntegration\Api\ApiRequestInterfaceFactory;
use MageStack\ApiIntegration\Api\ApiServiceInterface;
use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;
use MageStack\ApiIntegration\Model\Retry\RecordManager;
use Magento\Framework\Serialize\SerializerInterface;
use MageStack\ApiIntegration\Model\Api\Resilience\IdempotencyKeyResolver;
use Psr\Log\LoggerInterface;
use Throwable;

class Consumer
{
    public function __construct(
        private readonly ApiServiceInterface $apiService,
        private readonly ApiRequestInterfaceFactory $apiRequestFactory,
        private readonly SerializerInterface $serializer,
        private readonly RecordManager $retryRecordManager,
        private readonly IdempotencyKeyResolver $idempotencyResolver,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Process a retry message.
     *
     * @param ApiRetryInterface $retry
     * @return void
     */
    public function process(ApiRetryInterface $retry): void
    {
        $retryId = $retry->getEntityId();
        $apiCode = $retry->getApiCode();
        $websiteCode = $retry->getWebsiteCode();
        $endpointCode = $retry->getEndpointCode();
        $attempt = $retry->getAttempt();
        $headers = $retry->getHeaders();
        $body = $retry->getBody();
        $query = $retry->getQuery();
        $uriParams = $retry->getUriParams();

        if (
            $retryId === null
            || $retryId <= 0
            || $apiCode === null
            || $apiCode === ''
            || $websiteCode === null
            || $websiteCode === ''
            || $endpointCode === null
            || $endpointCode === ''
            || $attempt < 1
            || $headers === null
            || $body === null
            || $query === null
            || $uriParams === null
        ) {
            if ($retryId !== null && $retryId > 0) {
                $this->retryRecordManager->clearById($retryId);
            }

            $this->logger->error(
                '[MageStack][ApiRetry] Invalid retry message and removed from DB.',
                [
                    'retry_id' => $retryId,
                    'reason' => 'required_fields_missing_or_invalid',
                ]
            );

            return;
        }

        try {
            $apiRequest = $this->apiRequestFactory
                ->create()
                ->setApiCode($apiCode)
                ->setWebsiteCode($websiteCode)
                ->setEndpointCode($endpointCode)
                ->setBody($body)
                ->setQuery($query)
                ->setUriParams($uriParams)
                ->setRetryId($retryId)
                ->setAttempt($attempt)
                ->setApplyAuth($retry->getApplyAuth());

            $idempotency = $retry->getIdempotencyKey();
            if ($idempotency) {
                $idempotencyKey = $this->idempotencyResolver->getKey($apiRequest);
                $headers[$idempotencyKey] = $idempotency;
            }

            $apiRequest->setHeaders($headers);

            $this->apiService->execute($apiRequest);
        } catch (Throwable $exception) {
            $this->logger->critical(
                '[MageStack][ApiRetry] Failed to process retry message.',
                [
                    'retry_id' => $retryId,
                    'api_code' => $apiCode,
                    'website_code' => $websiteCode,
                    'endpoint_code' => $endpointCode,
                    'attempt' => $attempt,
                    'exception_class' => $exception::class,
                    'error_message' => 'Retry processing failed; request details omitted.',
                    'stack_trace' => $exception->getTraceAsString(),
                ]
            );
        } finally {
            if ($retryId !== null && $retryId > 0) {
                $this->retryRecordManager->consumedById($retryId, $attempt);
            }
        }
    }

    /**
     * Decode a serialized request component from the stored retry record;
     *
     * @param string|null $value
     * @return array<string|int, mixed>|null
     */
    private function decodeRequestData(?string $value): ?array
    {
        if ($value === null) {
            return null;
        }

        try {
            $data = $this->serializer->unserialize($value);
        } catch (InvalidArgumentException) {
            return null;
        }

        return is_array($data) ? $data : null;
    }
}
