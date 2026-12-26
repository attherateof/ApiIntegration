<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Retry\Queue;

use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Serialize\SerializerInterface;
use MageStack\ApiIntegration\Api\ApiRequestInterfaceFactory;
use MageStack\ApiIntegration\Api\ApiServiceInterface;
use MageStack\ApiIntegration\Model\Api\Resilience\IdempotencyKeyResolver;
use MageStack\ApiIntegration\Model\Retry\RecordManager;
use Psr\Log\LoggerInterface;
use Throwable;

class Consumer
{
    public function __construct(
        private readonly ApiServiceInterface $apiService,
        private readonly ApiRequestInterfaceFactory $apiRequestFactory,
        private readonly RetryMessageValidator $messageValidator,
        private readonly RecordManager $retryRecordManager,
        private readonly IdempotencyKeyResolver $idempotencyResolver,
        private readonly SerializerInterface $serializer,
        private readonly EncryptorInterface $encryptor,
        private readonly LoggerInterface $logger
    ) {}

    public function process(string $message): void
    {
        try {
            $retryData = $this->serializer->unserialize($message);

            if (!is_array($retryData) || !$this->messageValidator->isValid($retryData)) {
                $this->logger->error(
                    '[MageStack][ApiRetry] Invalid retry message.',
                    ['reason' => 'invalid_message_structure']
                );

                return;
            }

            $retryId = isset($retryData['entity_id'])
                ? (int) $retryData['entity_id']
                : null;

            $attempt = (int) $retryData['attempt'];
            $apiCode = (string) $retryData['api_code'];
            $websiteCode = (string) $retryData['website_code'];
            $endpointCode = (string) $retryData['endpoint_code'];

            $headers = $this->decryptArray($retryData['headers'] ?? null) ?? [];
            $body = $this->decryptArray($retryData['body'] ?? null);
            $query = $this->decryptArray($retryData['query'] ?? null);
            $uriParams = $this->decryptArray($retryData['uri_params'] ?? null);

            $apiRequest = $this->apiRequestFactory
                ->create()
                ->setApiCode($apiCode)
                ->setWebsiteCode($websiteCode)
                ->setEndpointCode($endpointCode)
                ->setHeaders($headers)
                ->setBody($body)
                ->setQuery($query)
                ->setUriParams($uriParams)
                ->setRetryId($retryId)
                ->setAttempt($attempt)
                ->setApplyAuth(filter_var(
                    $retryData['apply_auth'],
                    FILTER_VALIDATE_BOOLEAN
                ));

            $idempotency = $retryData['idempotency_key'] ?? null;

            if (is_string($idempotency) && $idempotency !== '') {
                $idempotencyKey = $this->idempotencyResolver->getKey($apiRequest);
                $headers[$idempotencyKey] = $idempotency;

                $apiRequest->setHeaders($headers);
            }

            $this->apiService->execute($apiRequest);
        } catch (Throwable $exception) {
            $this->logger->critical(
                '[MageStack][ApiRetry] Failed to process retry message.',
                [
                    'exception_class' => $exception::class,
                    'error_message' => 'Retry processing failed; request details omitted.',
                    'stack_trace' => $exception->getTraceAsString(),
                ]
            );

            throw $exception;
        } finally {
            if (isset($retryId) && $retryId !== null && $retryId > 0) {
                $this->retryRecordManager->consumedById($retryId, $attempt);
            }
        }
    }

    private function decryptArray(?string $encryptedValue): ?array
    {
        if ($encryptedValue === null || $encryptedValue === '') {
            return null;
        }

        $decryptedValue = $this->encryptor->decrypt($encryptedValue);
        $value = $this->serializer->unserialize($decryptedValue);

        if (!is_array($value)) {
            throw new \UnexpectedValueException(
                'Decrypted retry payload field must contain an array.'
            );
        }

        return $value;
    }
}
