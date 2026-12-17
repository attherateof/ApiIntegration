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

namespace MageStack\ApiIntegration\Api\Data;

/**
 * Data contract for a stored API request awaiting retry;
 * Interface ApiRetryInterface
 * 
 * @namespace MageStack\ApiIntegration\Api\Data
 */
interface ApiRetryInterface
{
    public const ENTITY_ID = 'entity_id';
    public const API_CODE = 'api_code';
    public const WEBSITE_CODE = 'website_code';
    public const ENDPOINT_CODE = 'endpoint_code';
    public const HEADERS = 'headers';
    public const BODY = 'body';
    public const QUERY = 'query';
    public const URI_PARAMS = 'uri_params';
    public const ATTEMPT = 'attempt';
    public const APPLY_AUTH = 'apply_auth';
    public const NEXT_RETRY_AT = 'next_retry_at';
    public const IS_MAX_ATTEMPT_EXCEEDED = 'is_max_attempt_exceeded';
    public const IS_IN_QUEUE = 'is_in_queue';
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = 'updated_at';

    /**
     * @return int|null
     */
    public function getEntityId(): ?int;

    /**
     * due to abstruct model
     * 
     * @param int $entityId
     * @return $this
     */
    public function setEntityId($entityId);

    /**
     * @return string|null
     */
    public function getApiCode(): ?string;

    /**
     * @param string $apiCode
     * @return ApiRetryInterface
     */
    public function setApiCode(string $apiCode): ApiRetryInterface;

    /**
     * @return string|null
     */
    public function getWebsiteCode(): ?string;

    /**
     * @param string $websiteCode
     * @return ApiRetryInterface
     */
    public function setWebsiteCode(string $websiteCode): ApiRetryInterface;

    /**
     * @return string|null
     */
    public function getEndpointCode(): ?string;

    /**
     * @param string $endpointCode
     * @return ApiRetryInterface
     */
    public function setEndpointCode(string $endpointCode): ApiRetryInterface;

    /**
     * @return string|null
     */
    public function getHeaders(): ?string;

    /**
     * @param string|null $headers
     * @return ApiRetryInterface
     */
    public function setHeaders(?string $headers): ApiRetryInterface;

    /**
     * @return string|null
     */
    public function getBody(): ?string;

    /**
     * @param string|null $body
     * @return ApiRetryInterface
     */
    public function setBody(?string $body): ApiRetryInterface;

    /**
     * @return string|null
     */
    public function getQuery(): ?string;

    /**
     * @param string|null $query
     * @return ApiRetryInterface
     */
    public function setQuery(?string $query): ApiRetryInterface;

    /**
     * @return string|null
     */
    public function getUriParams(): ?string;

    /**
     * @param string|null $uriParams
     * @return ApiRetryInterface
     */
    public function setUriParams(?string $uriParams): ApiRetryInterface;

    /**
     * @return int
     */
    public function getAttempt(): int;

    /**
     * @param int $attempt
     * @return ApiRetryInterface
     */
    public function setAttempt(int $attempt): ApiRetryInterface;

    /**
     * @return bool
     */
    public function getApplyAuth(): bool;

    /**
     * @param bool $applyAuth
     * @return ApiRetryInterface
     */
    public function setApplyAuth(bool $applyAuth): ApiRetryInterface;

    /**
     * @return string|null
     */
    public function getNextRetryAt(): ?string;

    /**
     * @param string|null $nextRetryAt
     * @return ApiRetryInterface
     */
    public function setNextRetryAt(?string $nextRetryAt): ApiRetryInterface;

    /**
     * @return bool
     */
    public function getIsMaxAttemptExceeded(): bool;

    /**
     * @param bool $isMaxAttemptExceeded
     * @return ApiRetryInterface
     */
    public function setIsMaxAttemptExceeded(bool $isMaxAttemptExceeded): ApiRetryInterface;

    /**
     * @return bool
     */
    public function getIsInQueue(): bool;

    /**
     * @param bool $isInQueue
     * @return ApiRetryInterface
     */
    public function setIsInQueue(bool $isInQueue): ApiRetryInterface;

    /**
     * @return string|null
     */
    public function getCreatedAt(): ?string;

    /**
     * @param string $createdAt
     * @return ApiRetryInterface
     */
    public function setCreatedAt(string $createdAt): ApiRetryInterface;

    /**
     * @return string|null
     */
    public function getUpdatedAt(): ?string;

    /**
     * @param string $updatedAt
     * @return ApiRetryInterface
     */
    public function setUpdatedAt(string $updatedAt): ApiRetryInterface;

    /**
     * Object data getter.
     *
     * @param string $key
     * @param string|int|null $index
     * @return mixed
     */
    public function getData($key = '', $index = null);
}
