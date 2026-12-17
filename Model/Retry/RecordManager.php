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

namespace MageStack\ApiIntegration\Model\Retry;

use MageStack\ApiIntegration\Api\ApiRequestInterface;
use MageStack\ApiIntegration\Api\ApiRetryRepositoryInterface;
use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;
use MageStack\ApiIntegration\Model\ApiRetryFactory;
use Magento\Framework\Serialize\SerializerInterface;

class RecordManager
{
    public function __construct(
        private readonly ApiRetryFactory $apiRetryFactory,
        private readonly ApiRetryRepositoryInterface $apiRetryRepository,
        private readonly SerializerInterface $serializer
    ) {}

    /**
     * Save a retry record.
     */
    public function schedule(ApiRetryInterface $apiRetry): int
    {
        $this->apiRetryRepository->save($apiRetry);

        return (int) $apiRetry->getEntityId();
    }

    /**
     * Update and schedule a retry record by ID.
     */
    public function scheduleById(
        int $retryId,
        ApiRequestInterface $apiRequest,
        string $nextRetryAt
    ): int {
        $apiRetry = $this->apiRetryRepository->getById($retryId);

        return $this->scheduleApiRequest($apiRetry, $apiRequest, $nextRetryAt);
    }

    /**
     * Create or update a retry record using an API request.
     */
    public function scheduleByApiRequest(
        ApiRequestInterface $apiRequest,
        string $nextRetryAt
    ): int {
        $retryId = $apiRequest->getRetryId();

        $apiRetry = $retryId === null
            ? $this->apiRetryFactory->create()
            : $this->apiRetryRepository->getById($retryId);

        return $this->scheduleApiRequest($apiRetry, $apiRequest, $nextRetryAt);
    }

    /**
     * Dispatch a retry record.
     */
    public function dispatch(ApiRetryInterface $apiRetry): void
    {
        $apiRetry->setIsInQueue(true);

        $this->apiRetryRepository->save($apiRetry);
    }

    /**
     * Dispatch a retry record by ID.
     */
    public function dispatchById(int $retryId): void
    {
        $apiRetry = $this->apiRetryRepository->getById($retryId);

        $this->dispatch($apiRetry);
    }

    /**
     * Dispatch a retry record using an API request.
     */
    public function dispatchByApiRequest(ApiRequestInterface $apiRequest): void
    {
        $retryId = $apiRequest->getRetryId();

        if ($retryId === null) {
            return;
        }

        $this->dispatchById($retryId);
    }

    /**
     * Delete a retry record.
     */
    public function clear(ApiRetryInterface $apiRetry): void
    {
        $this->clearById((int) $apiRetry->getEntityId());
    }

    /**
     * Delete a retry record by ID.
     */
    public function clearById(int $retryId): void
    {
        $this->apiRetryRepository->deleteById($retryId);
    }

    /**
     * Delete a retry record using an API request.
     */
    public function clearByApiRequest(ApiRequestInterface $apiRequest): void
    {
        $retryId = $apiRequest->getRetryId();

        if ($retryId !== null) {
            $this->clearById($retryId);
        }
    }

    /**
     * Mark a retry record as terminal.
     */
    public function markMaxAttemptExceeded(ApiRetryInterface $apiRetry): void
    {
        $apiRetry
            ->setNextRetryAt(null)
            ->setIsInQueue(false)
            ->setIsMaxAttemptExceeded(true);

        $this->apiRetryRepository->save($apiRetry);
    }

    /**
     * Mark a retry record as terminal by ID.
     */
    public function markMaxAttemptExceededById(int $retryId): void
    {
        $apiRetry = $this->apiRetryRepository->getById($retryId);

        $this->markMaxAttemptExceeded($apiRetry);
    }

    /**
     * Mark a retry record as terminal using an API request.
     */
    public function markMaxAttemptExceededByApiRequest(
        ApiRequestInterface $apiRequest
    ): void {
        $retryId = $apiRequest->getRetryId();

        if ($retryId !== null) {
            $this->markMaxAttemptExceededById($retryId);
        }
    }

    /**
     * Populate and save a retry record using API request context.
     */
    private function scheduleApiRequest(
        ApiRetryInterface $apiRetry,
        ApiRequestInterface $apiRequest,
        string $nextRetryAt
    ): int {
        $apiRetry
            ->setApiCode($apiRequest->getApiCode())
            ->setWebsiteCode($apiRequest->getWebsiteCode())
            ->setEndpointCode($apiRequest->getEndpointCode())
            ->setHeaders($this->serializer->serialize($apiRequest->getContextHeaders()))
            ->setBody($this->serializer->serialize($apiRequest->getContextBody()))
            ->setQuery($this->serializer->serialize($apiRequest->getContextQuery()))
            ->setUriParams($this->serializer->serialize($apiRequest->getContextUriParams()))
            ->setAttempt($apiRequest->getAttempt() + 1)
            ->setApplyAuth($apiRequest->shouldApplyAuth())
            ->setNextRetryAt($nextRetryAt)
            ->setIsMaxAttemptExceeded(false)
            ->setIsInQueue(false);

        return $this->schedule($apiRetry);
    }
}
