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
        private readonly DispatchRetry $dispatchRetry,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Fetch and dispatch pending retry requests.
     */
    public function execute(): void
    {
        $items = $this->apiRetryRepository
            ->getList($this->buildSearchCriteria())
            ->getItems();

        if ($items === []) {
            return;
        }

        $this->logger->info(
            '[MageStack][ApiRetry] Pending retry requests fetched.',
            ['count' => count($items)]
        );

        foreach ($items as $apiRetry) {
            $this->dispatch($apiRetry);
        }
    }

    private function dispatch(ApiRetryInterface $apiRetry): void
    {
        try {
            $this->dispatchRetry->execute($apiRetry);
            $this->logger->info(
                '[MageStack][ApiRetry] Retry dispatched.',
                [
                    'retry_id' => $apiRetry->getEntityId()
                ]
            );
        } catch (\Throwable $th) {
            $this->logger->error(
                '[MageStack][ApiRetry] Failed to dispatch retry request.',
                [
                    'retry_id' => $apiRetry->getEntityId(),
                    'error_message' => $th->getMessage(),
                    'stack_trace' => $th->getTraceAsString()
                ]
            );
        }
    }

    private function buildSearchCriteria(): SearchCriteria
    {
        $dueBefore = $this->dateTime->gmtDate(
            'Y-m-d H:i:s',
            $this->dateTime->gmtTimestamp() - self::RETRY_DELAY_SECONDS
        );

        $sortOrder = $this->sortOrderBuilder
            ->setField(ApiRetryInterface::ENTITY_ID)
            ->setAscendingDirection()
            ->create();

        return $this->searchCriteriaBuilder
            ->addFilter(ApiRetryInterface::NEXT_RETRY_AT, $dueBefore, 'lteq')
            ->addFilter(ApiRetryInterface::IS_MAX_ATTEMPT_EXCEEDED, 0, 'eq')
            ->addFilter(ApiRetryInterface::IS_IN_QUEUE, 0, 'eq')
            ->setSortOrders([$sortOrder])
            ->setPageSize(self::BATCH_SIZE)
            ->create();
    }
}
