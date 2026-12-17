<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Retry\Queue;

use Magento\Framework\MessageQueue\PublisherInterface;

class Publisher
{
    private const TOPIC_NAME = 'magestack.api.retry';

    public function __construct(
        private readonly PublisherInterface $publisher
    ) {}

    public function publish(array $retry): void
    {
        $this->publisher->publish(
            self::TOPIC_NAME,
            $retry
        );
    }
}
