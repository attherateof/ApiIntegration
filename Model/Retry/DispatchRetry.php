<?php

/**
 * Copyright (c) MageStack
 *
 * @category  MageStack
 * @package   MageStack_ApiIntegration
 * @author    Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license   MIT
 * @link      <your-repo-url>
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Retry;

use MageStack\ApiIntegration\Api\ApiRetryRepositoryInterface;
use MageStack\ApiIntegration\Model\Retry\Queue\Publisher;
use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;

class DispatchRetry
{
    public function __construct(
        private readonly ApiRetryRepositoryInterface $apiRetryRepository,
        private readonly Publisher $publisher
    ) {}

    /**
     * Dispatch a retry request to the message queue.
     */
    public function executeById(int $retryId): void
    {
        $apiRetry = $this->apiRetryRepository->getById($retryId);

        $this->execute($apiRetry);
    }

    /**
     * Dispatch a retry request to the message queue.
     */
    public function execute(ApiRetryInterface $apiRetry): void
    {
        if ($apiRetry->getIsInQueue() || $apiRetry->getIsMaxAttemptExceeded()) {
            // log with id,queue status and maxattemped status
            return;
        }

        $this->publisher->publish($apiRetry->getData());

        $apiRetry->setIsInQueue(true);

        $this->apiRetryRepository->save($apiRetry);
    }
}
