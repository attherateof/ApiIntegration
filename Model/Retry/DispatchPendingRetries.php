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
use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\Stdlib\DateTime\DateTime;
use MageStack\ApiIntegration\Model\Retry\Queue\Publisher;
use Psr\Log\LoggerInterface;

class DispatchPendingRetries
{
    private const BATCH_SIZE = 100;

    private const RETRY_DELAY_SECONDS = 60;

    public function __construct(
        private readonly ApiRetryRepositoryInterface $apiRetryRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly SortOrderBuilder $sortOrderBuilder,
        private readonly DateTime $dateTime,
        private readonly Publisher $publisher,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Fetch and dispatch pending retry requests.
     */
    public function execute(): void
    {
        $currentTimestamp = $this->dateTime->gmtTimestamp();

        $dueFrom = $this->dateTime->gmtDate(
            'Y-m-d H:i:s',
            $currentTimestamp - self::RETRY_DELAY_SECONDS
        );

        $dueTo = $this->dateTime->gmtDate(
            'Y-m-d H:i:s',
            $currentTimestamp
        );

        $this->dispatchPendingRetries($dueFrom, $dueTo);
    }

    /**
     * Fetch and dispatch pending retries recursively.
     */
    private function dispatchPendingRetries(
        string $dueFrom,
        string $dueTo,
        int $lastEntityId = 0
    ): void {
        $criteria = $this->buildSearchCriteria($dueFrom, $dueTo, $lastEntityId);
        $retries = $this->apiRetryRepository
            ->getList($criteria);

        $count = $retries->getTotalCount();

        if (0 === $count) {
            $this->logger->info('[MageStack][ApiRetry] No Pending retry requests to be fetched.');

            return;
        }

        $this->logger->info(
            '[MageStack][ApiRetry] Pending retry requests fetched.',
            ['count' => $count]
        );

        /** @var ApiRetryInterface $apiRetry */
        foreach ($retries->getItems() as $apiRetry) {
            $lastEntityId = (int) $apiRetry->getEntityId();

            $this->dispatch($apiRetry);
        }

        $this->dispatchPendingRetries($dueFrom, $dueTo, $lastEntityId);
    }

    private function dispatch(ApiRetryInterface $apiRetry): void
    {
        $this->publisher->publish($apiRetry);

        $this->logger->info(
            '[MageStack][ApiRetry] Retry dispatched.',
            ['retry_id' => $apiRetry->getEntityId()]
        );
    }

    private function buildSearchCriteria(
        string $dueFrom,
        string $dueTo,
        int $lastEntityId
    ): SearchCriteria {
        $sortOrder = $this->sortOrderBuilder
            ->setField(ApiRetryInterface::ENTITY_ID)
            ->setAscendingDirection()
            ->create();

        return $this->searchCriteriaBuilder
            ->addFilter(ApiRetryInterface::NEXT_RETRY_AT, $dueFrom, 'gteq')
            ->addFilter(ApiRetryInterface::NEXT_RETRY_AT, $dueTo, 'lteq')
            ->addFilter(ApiRetryInterface::IS_MAX_ATTEMPT_EXCEEDED, 0, 'eq')
            ->addFilter(ApiRetryInterface::IS_IN_QUEUE, 0, 'eq')
            ->addFilter(ApiRetryInterface::ENTITY_ID, $lastEntityId, 'gt')
            ->setSortOrders([$sortOrder])
            ->setPageSize(self::BATCH_SIZE)
            ->create();
    }
}
