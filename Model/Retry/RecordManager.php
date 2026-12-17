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
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;

class RecordManager
{
    /**
     * @param ApiRetryFactory $apiRetryFactory
     * @param ApiRetryRepositoryInterface $apiRetryRepository
     * @param SerializerInterface $serializer
     * @param DateTime $dateTime
     */
    public function __construct(
        private readonly ApiRetryFactory $apiRetryFactory,
        private readonly ApiRetryRepositoryInterface $apiRetryRepository,
        private readonly SerializerInterface $serializer,
        private readonly DateTime $dateTime
    ) {
    }

    /**
     * Save a retry record.
     *
     * @param ApiRetryInterface $apiRetry
     * @return int
     */
    public function schedule(ApiRetryInterface $apiRetry): int
    {
        $this->apiRetryRepository->save($apiRetry);

        return (int) $apiRetry->getEntityId();
    }

    /**
     * Create or update a retry record using an API request.
     *
     * @param ApiRequestInterface $apiRequest
     * @param string $nextRetryAt
     * @return int
     * @throws LocalizedException
     */
    public function scheduleByApiRequest(
        ApiRequestInterface $apiRequest,
        string $nextRetryAt
    ): int {
        $retryId = $apiRequest->getRetryId();

        $apiRetry = $this->apiRetryFactory->create()
            ->setApiCode($apiRequest->getApiCode())
            ->setWebsiteCode($apiRequest->getWebsiteCode())
            ->setEndpointCode($apiRequest->getEndpointCode())
            ->setHeaders($this->serializeContext($apiRequest->getContextHeaders()))
            ->setBody($this->serializeContext($apiRequest->getContextBody()))
            ->setQuery($this->serializeContext($apiRequest->getContextQuery()))
            ->setUriParams($this->serializeContext($apiRequest->getContextUriParams()))
            ->setAttempt($apiRequest->getAttempt() + 1)
            ->setApplyAuth($apiRequest->shouldApplyAuth())
            ->setNextRetryAt($nextRetryAt)
            ->setIsInQueue(false)
            ->setIsMaxAttemptExceeded(false);

        if ($retryId !== null) {
            $updated = $this->apiRetryRepository->atomicUpdate(
                $apiRetry,
                $retryId,
                $apiRequest->getAttempt()
            );

            if (!$updated) {
                throw new LocalizedException(
                    __('The retry record was modified or deleted by another process.')
                );
            }

            return $retryId;
        }

        return $this->schedule($apiRetry);
    }

    /**
     * Atomically claim a retry record for queue dispatch.
     *
     * @param int $retryId
     * @return bool
     */
    public function dispatchById(int $retryId): bool
    {
        return $this->apiRetryRepository->claimForQueue(
            $retryId,
            $this->dateTime->gmtDate('Y-m-d H:i:s')
        );
    }

    /**
     * Atomically claim a retry record using an API request.
     *
     * @param ApiRequestInterface $apiRequest
     * @return bool
     */
    public function dispatchByApiRequest(ApiRequestInterface $apiRequest): bool
    {
        $retryId = $apiRequest->getRetryId();

        return $retryId !== null && $this->dispatchById($retryId);
    }

    /**
     * Delete a retry record by ID.
     *
     * @param int $retryId
     * @return void
     */
    public function clearById(int $retryId): void
    {
        $this->apiRetryRepository->deleteById($retryId);
    }

    /**
     * Delete a retry record using an API request.
     *
     * @param ApiRequestInterface $apiRequest
     * @return void
     */
    public function clearByApiRequest(ApiRequestInterface $apiRequest): void
    {
        $retryId = $apiRequest->getRetryId();

        if ($retryId !== null) {
            $this->clearById($retryId);
        }
    }

    /**
     * Atomically mark a retry record as terminal.
     *
     * @param int $retryId
     * @param int $expectedAttempt
     * @return bool
     */
    public function markMaxAttemptExceededById(
        int $retryId,
        int $expectedAttempt
    ): bool {
        return $this->apiRetryRepository->markMaxAttemptExceeded(
            $retryId,
            $expectedAttempt
        );
    }

    /**
     * Atomically mark a retry record as terminal using an API request.
     *
     * @param ApiRequestInterface $apiRequest
     * @return bool
     */
    public function markMaxAttemptExceededByApiRequest(
        ApiRequestInterface $apiRequest
    ): bool {
        $retryId = $apiRequest->getRetryId();

        return $retryId !== null && $this->markMaxAttemptExceededById(
            $retryId,
            $apiRequest->getAttempt()
        );
    }

    /**
     * Atomically mark a retry record as consumed.
     *
     * @param int $retryId
     * @param int $expectedAttempt
     * @return bool
     */
    public function consumedById(int $retryId, int $expectedAttempt): bool
    {
        return $this->apiRetryRepository->markConsumed($retryId, $expectedAttempt);
    }

    /**
     * Atomically mark a retry record as consumed using an API request.
     *
     * @param ApiRequestInterface $apiRequest
     * @return bool
     */
    public function consumedByApiRequest(ApiRequestInterface $apiRequest): bool
    {
        $retryId = $apiRequest->getRetryId();

        return $retryId !== null && $this->consumedById(
            $retryId,
            $apiRequest->getAttempt()
        );
    }

    /**
     * Serialize retry request context.
     *
     * @param array<mixed> $context
     * @return string
     * @throws LocalizedException
     */
    private function serializeContext(array $context): string
    {
        $serialized = $this->serializer->serialize($context);

        if (!is_string($serialized)) {
            throw new LocalizedException(
                __('Unable to serialize retry request context.')
            );
        }

        return $serialized;
    }
}
