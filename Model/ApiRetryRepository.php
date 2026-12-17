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

namespace MageStack\ApiIntegration\Model;

use MageStack\ApiIntegration\Api\ApiRetryRepositoryInterface;
use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;
use MageStack\ApiIntegration\Api\Data\ApiRetrySearchResultsInterface;
use MageStack\ApiIntegration\Api\Data\ApiRetrySearchResultsInterfaceFactory;
use MageStack\ApiIntegration\Model\ResourceModel\ApiRetry as ApiRetryResource;
use MageStack\ApiIntegration\Model\ResourceModel\ApiRetry\CollectionFactory;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Log\LoggerInterface;

/**
 * Repository for stored API retry requests;
 * Class ApiRetryRepository
 *
 * @namespace MageStack\ApiIntegration\Model
 */
class ApiRetryRepository implements ApiRetryRepositoryInterface
{
    /**
     * @param ApiRetryResource $resource
     * @param ApiRetryFactory $apiRetryFactory
     * @param CollectionFactory $collectionFactory
     * @param ApiRetrySearchResultsInterfaceFactory $searchResultsFactory
     * @param CollectionProcessorInterface $collectionProcessor
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ApiRetryResource $resource,
        private readonly ApiRetryFactory $apiRetryFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly ApiRetrySearchResultsInterfaceFactory $searchResultsFactory,
        private readonly CollectionProcessorInterface $collectionProcessor,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function save(ApiRetryInterface $apiRetry): ApiRetryInterface
    {
        try {
            /** @var ApiRetry $apiRetry */
            $this->resource->save($apiRetry);
        } catch (\Exception $e) {
            $this->logger->error(
                '[MageStack][ApiRetry][Repository] Failed to save API retry request.',
                [
                    'entity_id' => $apiRetry->getEntityId(),
                    'api_code' => $apiRetry->getApiCode(),
                    'website_code' => $apiRetry->getWebsiteCode(),
                    'endpoint_code' => $apiRetry->getEndpointCode(),
                    'error_message' => $e->getMessage(),
                    'stack_trace' => $e->getTraceAsString(),
                ]
            );

            throw new CouldNotSaveException(
                __('Could not save the API retry request: %1', $e->getMessage()),
                $e
            );
        }

        return $apiRetry;
    }

    /**
     * @inheritDoc
     */
    public function getById(int $entityId): ApiRetryInterface
    {
        $apiRetry = $this->apiRetryFactory->create();
        $this->resource->load($apiRetry, $entityId);

        if (!$apiRetry->getId()) {
            throw new NoSuchEntityException(
                __('The API retry request with ID "%1" does not exist.', $entityId)
            );
        }

        return $apiRetry;
    }

    /**
     * @inheritDoc
     */
    public function getList(SearchCriteriaInterface $searchCriteria): ApiRetrySearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);
        $searchResults->setItems($collection->getItems());
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }

    /**
     * @inheritDoc
     */
    public function delete(ApiRetryInterface $apiRetry): bool
    {
        try {
            /** @var ApiRetry $apiRetry */
            $this->resource->delete($apiRetry);
        } catch (\Exception $e) {
            $this->logger->error(
                '[MageStack][ApiRetry][Repository] Failed to delete API retry request.',
                [
                    'entity_id' => $apiRetry->getEntityId(),
                    'error_message' => $e->getMessage(),
                    'stack_trace' => $e->getTraceAsString(),
                ]
            );

            throw new CouldNotDeleteException(
                __('Could not delete the API retry request: %1', $e->getMessage()),
                $e
            );
        }

        return true;
    }

    /**
     * @inheritDoc
     */
    public function deleteById(int $entityId): bool
    {
        return $this->delete($this->getById($entityId));
    }

    public function claimForQueue(int $retryId, string $currentTime): bool
    {
        return $this->resource->claimForQueue(
            $retryId,
            $currentTime
        );
    }


    public function markConsumed(int $retryId, int $expectedAttempt): bool
    {
        return $this->resource->markConsumed(
            $retryId,
            $expectedAttempt
        );
    }

    public function markMaxAttemptExceeded(int $retryId, int $expectedAttempt): bool
    {
        return $this->resource->markMaxAttemptExceeded(
            $retryId,
            $expectedAttempt
        );
    }

    public function atomicUpdate(
        ApiRetryInterface $apiRetry,
        int $retryId,
        int $expectedAttempt
    ): bool {
        return $this->resource->atomicUpdate(
            $apiRetry->getData(),
            $retryId,
            $expectedAttempt
        );
    }
}
