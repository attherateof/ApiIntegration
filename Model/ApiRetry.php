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

use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;
use MageStack\ApiIntegration\Model\ResourceModel\ApiRetry as ApiRetryResource;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Model\AbstractModel;

/**
 * Represents a stored API request awaiting retry;
 * Class ApiRetry
 * 
 * @method $this setEntityId(int $entityId): ApiRetryInterface
 * @method mixed getData(string $key = '', string|int|null $index = null)
 *
 * @namespace MageStack\ApiIntegration\Model
 */
class ApiRetry extends AbstractModel implements ApiRetryInterface, IdentityInterface
{
    public const CACHE_TAG = 'magestack_api_retry';

    /**
     * @var string
     */
    protected $_cacheTag = self::CACHE_TAG;

    /**
     * @var string
     */
    protected $_eventPrefix = 'magestack_api_retry';

    /**
     * @var string
     */
    protected $_eventObject = 'api_retry';

    /**
     * @inheritDoc
     */
    protected function _construct(): void
    {
        $this->_init(ApiRetryResource::class);
    }

    /**
     * @inheritDoc
     */
    public function getIdentities(): array
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
    }

    /**
     * @inheritDoc
     */
    public function getEntityId(): ?int
    {
        $value = $this->getData(ApiRetryInterface::ENTITY_ID);

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritDoc
     */
    public function getApiCode(): ?string
    {
        $value = $this->getData(ApiRetryInterface::API_CODE);

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setApiCode(string $apiCode): ApiRetryInterface
    {
        return $this->setData(ApiRetryInterface::API_CODE, $apiCode);
    }

    /**
     * @inheritDoc
     */
    public function getWebsiteCode(): ?string
    {
        $value = $this->getData(ApiRetryInterface::WEBSITE_CODE);

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setWebsiteCode(string $websiteCode): ApiRetryInterface
    {
        return $this->setData(ApiRetryInterface::WEBSITE_CODE, $websiteCode);
    }

    /**
     * @inheritDoc
     */
    public function getEndpointCode(): ?string
    {
        $value = $this->getData(ApiRetryInterface::ENDPOINT_CODE);

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setEndpointCode(string $endpointCode): ApiRetryInterface
    {
        return $this->setData(ApiRetryInterface::ENDPOINT_CODE, $endpointCode);
    }

    /**
     * @inheritDoc
     */
    public function getHeaders(): ?string
    {
        $value = $this->getData(ApiRetryInterface::HEADERS);

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setHeaders(?string $headers): ApiRetryInterface
    {
        return $this->setData(ApiRetryInterface::HEADERS, $headers);
    }

    /**
     * @inheritDoc
     */
    public function getBody(): ?string
    {
        $value = $this->getData(ApiRetryInterface::BODY);

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setBody(?string $body): ApiRetryInterface
    {
        return $this->setData(ApiRetryInterface::BODY, $body);
    }

    /**
     * @inheritDoc
     */
    public function getQuery(): ?string
    {
        $value = $this->getData(ApiRetryInterface::QUERY);

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setQuery(?string $query): ApiRetryInterface
    {
        return $this->setData(ApiRetryInterface::QUERY, $query);
    }

    /**
     * @inheritDoc
     */
    public function getUriParams(): ?string
    {
        $value = $this->getData(ApiRetryInterface::URI_PARAMS);

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setUriParams(?string $uriParams): ApiRetryInterface
    {
        return $this->setData(ApiRetryInterface::URI_PARAMS, $uriParams);
    }

    /**
     * @inheritDoc
     */
    public function getAttempt(): int
    {
        return (int) $this->getData(ApiRetryInterface::ATTEMPT);
    }

    /**
     * @inheritDoc
     */
    public function setAttempt(int $attempt): ApiRetryInterface
    {
        return $this->setData(ApiRetryInterface::ATTEMPT, $attempt);
    }

    /**
     * @inheritDoc
     */
    public function getApplyAuth(): bool
    {
        return (bool) $this->getData(ApiRetryInterface::APPLY_AUTH);
    }

    /**
     * @inheritDoc
     */
    public function setApplyAuth(bool $applyAuth): ApiRetryInterface
    {
        return $this->setData(ApiRetryInterface::APPLY_AUTH, (int) $applyAuth);
    }

    /**
     * @inheritDoc
     */
    public function getNextRetryAt(): ?string
    {
        $value = $this->getData(self::NEXT_RETRY_AT);

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setNextRetryAt(?string $nextRetryAt): ApiRetryInterface
    {
        return $this->setData(self::NEXT_RETRY_AT, $nextRetryAt);
    }

    /**
     * @inheritDoc
     */
    public function getIsMaxAttemptExceeded(): bool
    {
        return (bool) $this->getData(self::IS_MAX_ATTEMPT_EXCEEDED);
    }

    /**
     * @inheritDoc
     */
    public function setIsMaxAttemptExceeded(bool $isMaxAttemptExceeded): ApiRetryInterface
    {
        return $this->setData(self::IS_MAX_ATTEMPT_EXCEEDED, (int) $isMaxAttemptExceeded);
    }


    /**
     * @inheritDoc
     */
    public function getIsInQueue(): bool
    {
        return (bool) $this->getData(self::IS_IN_QUEUE);
    }

    /**
     * @inheritDoc
     */
    public function setIsInQueue(bool $isInQueue): ApiRetryInterface
    {
        return $this->setData(self::IS_IN_QUEUE, (int) $isInQueue);
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt(): ?string
    {
        $value = $this->getData(ApiRetryInterface::CREATED_AT);

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setCreatedAt(string $createdAt): ApiRetryInterface
    {
        return $this->setData(ApiRetryInterface::CREATED_AT, $createdAt);
    }

    /**
     * @inheritDoc
     */
    public function getUpdatedAt(): ?string
    {
        $value = $this->getData(ApiRetryInterface::UPDATED_AT);

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setUpdatedAt(string $updatedAt): ApiRetryInterface
    {
        return $this->setData(ApiRetryInterface::UPDATED_AT, $updatedAt);
    }
}
