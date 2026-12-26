<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Retry\Queue;

use Magento\Framework\MessageQueue\PublisherInterface;
use Magento\Framework\Serialize\SerializerInterface;
use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;
use MageStack\ApiIntegration\Model\Retry\RecordManager;
use Psr\Log\LoggerInterface;
use Throwable;

class Publisher
{
    private const TOPIC_NAME = 'magestack.api.retry';

    public function __construct(
        private readonly PublisherInterface $publisher,
        private readonly SerializerInterface $serializer,
        private readonly RecordManager $recordManager,
        private readonly LoggerInterface $logger
    ) {}

    public function publish(ApiRetryInterface $retry): void
    {
        $retryId = $retry->getEntityId();

        $context = [
            'retry_id' => $retryId,
            'api_code' => $retry->getApiCode(),
            'website_code' => $retry->getWebsiteCode(),
            'endpoint_code' => $retry->getEndpointCode(),
            'attempt' => $retry->getAttempt(),
            'topic' => self::TOPIC_NAME,
        ];

        if (
            $retryId === null
            || $retryId <= 0
            || $retry->getIsInQueue()
            || $retry->getIsMaxAttemptExceeded()
        ) {
            $this->logger->warning(
                '[MageStack][ApiRetry] Retry dispatch skipped.',
                [
                    ...$context,
                    'reason' => $retryId === null || $retryId <= 0
                        ? 'invalid_retry_id'
                        : ($retry->getIsInQueue()
                            ? 'already_in_queue'
                            : 'max_attempt_exceeded'),
                    'is_in_queue' => $retry->getIsInQueue(),
                    'is_max_attempt_exceeded' => $retry->getIsMaxAttemptExceeded(),
                ]
            );

            return;
        }

        $serializedData = $this->serializer->serialize($retry->getData());

        if (!$this->recordManager->dispatchById($retryId)) {
            $this->logger->warning(
                '[MageStack][ApiRetry] Retry dispatch skipped because the record could not be claimed.',
                [
                    ...$context,
                    'reason' => 'claim_failed',
                ]
            );

            return;
        }

        $this->publisher->publish(self::TOPIC_NAME, $serializedData);

        $this->logger->info(
            '[MageStack][ApiRetry] Retry message published successfully.',
            $context
        );
    }
}
