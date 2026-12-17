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

namespace MageStack\ApiIntegration\Api;

use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;
use MageStack\ApiIntegration\Api\Data\ApiRetrySearchResultsInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Persistence contract for API retry requests;
 * Interface ApiRetryRepositoryInterface
 *
 * @namespace MageStack\ApiIntegration\Api
 */
interface ApiRetryRepositoryInterface
{
    /**
     * @param ApiRetryInterface $apiRetry
     * @return ApiRetryInterface
     * @throws CouldNotSaveException
     */
    public function save(ApiRetryInterface $apiRetry): ApiRetryInterface;

    /**
     * @param int $entityId
     * @return ApiRetryInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $entityId): ApiRetryInterface;

    /**
     * @param SearchCriteriaInterface $searchCriteria
     * @return ApiRetrySearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): ApiRetrySearchResultsInterface;

    /**
     * @param ApiRetryInterface $apiRetry
     * @return bool
     * @throws CouldNotDeleteException
     */
    public function delete(ApiRetryInterface $apiRetry): bool;

    /**
     * @param int $entityId
     * @return bool
     * @throws NoSuchEntityException
     * @throws CouldNotDeleteException
     */
    public function deleteById(int $entityId): bool;

    public function claimForQueue(int $retryId, string $currentTime): bool;

    public function markConsumed(int $retryId, int $expectedAttempt): bool;

    public function markMaxAttemptExceeded(int $retryId, int $expectedAttempt): bool;

    public function atomicUpdate(
        ApiRetryInterface $apiRetry,
        int $retryId,
        int $expectedAttempt
    ): bool;
}
