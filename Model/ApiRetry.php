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
use MageStack\ApiIntegration\Model\Retry\DataCryptor;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;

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

    public function __construct(
        private readonly DataCryptor $requestDataCryptor,
        Context $context,
        Registry $registry
    ) {
        parent::__construct($context, $registry);
    }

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
    public function getIdempotencyKey(): ?string
    {
        return $this->requestDataCryptor->decryptString(
            $this->getData(ApiRetryInterface::IDEMPOTENCY_KEY)
        );
    }

    /**
     * @inheritDoc
     */
    public function setIdempotencyKey(string $itempotencyKey): ApiRetryInterface
    {
        return $this->setData(
            ApiRetryInterface::IDEMPOTENCY_KEY,
            $this->requestDataCryptor->encryptString($itempotencyKey)
        );
    }

    /**
     * @inheritDoc
     */
    public function getHeaders(): ?array
    {
        return $this->requestDataCryptor->decryptArray(
            $this->getData(ApiRetryInterface::HEADERS)
        );
    }

    /**
     * @inheritDoc
     */
    public function setHeaders(?array $headers): ApiRetryInterface
    {
        return $this->setData(
            ApiRetryInterface::HEADERS,
            $this->requestDataCryptor->encryptArray($headers)
        );
    }

    /**
     * @inheritDoc
     */
    public function getBody(): ?array
    {
        return $this->requestDataCryptor->decryptArray(
            $this->getData(ApiRetryInterface::BODY)
        );
    }

    /**
     * @inheritDoc
     */
    public function setBody(?array $body): ApiRetryInterface
    {
        return $this->setData(
            ApiRetryInterface::BODY,
            $this->requestDataCryptor->encryptArray($body)
        );
    }

    /**
     * @inheritDoc
     */
    public function getQuery(): ?array
    {
        return $this->requestDataCryptor->decryptArray(
            $this->getData(ApiRetryInterface::QUERY)
        );
    }

    /**
     * @inheritDoc
     */
    public function setQuery(?array $query): ApiRetryInterface
    {
        return $this->setData(
            ApiRetryInterface::QUERY,
            $this->requestDataCryptor->encryptArray($query)
        );
    }

    /**
     * @inheritDoc
     */
    public function getUriParams(): ?array
    {
        return $this->requestDataCryptor->decryptArray(
            $this->getData(ApiRetryInterface::URI_PARAMS)
        );
    }

    /**
     * @inheritDoc
     */
    public function setUriParams(?array $uriParams): ApiRetryInterface
    {
        return $this->setData(
            ApiRetryInterface::URI_PARAMS,
            $this->requestDataCryptor->encryptArray($uriParams)
        );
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
