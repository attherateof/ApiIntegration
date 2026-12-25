<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Retry\Queue;

use Magento\Framework\MessageQueue\PublisherInterface;
use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;
use MageStack\ApiIntegration\Model\Retry\RecordManager;

class Publisher
{
    private const TOPIC_NAME = 'magestack.api.retry';

    public function __construct(
        private readonly PublisherInterface $publisher,
        private readonly RecordManager $recordManager
    ) {
    }

    /**
     * Publish a typed retry record to the queue;
     *
     * @param ApiRetryInterface $retry
     * @return void
     */
    public function publish(ApiRetryInterface $retry): void
    {
        if ($retry->getIsInQueue() || $retry->getIsMaxAttemptExceeded()) {
            // log with id,queue status and maxattemped status
            return;
        }

        if (!$this->recordManager->dispatchById($retry->getEntityId())) {
            // log
            return;
        }

        $this->publisher->publish(
            self::TOPIC_NAME,
            $retry
        );
    }
}
