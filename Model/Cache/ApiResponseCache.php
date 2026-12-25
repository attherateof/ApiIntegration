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

namespace MageStack\ApiIntegration\Model\Cache;

use Magento\Framework\Serialize\SerializerInterface;
use MageStack\ApiIntegration\Model\ApiConfigService;
use MageStack\ApiIntegration\Api\ApiRequestInterface;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegrationResponse;

/**
 * Stores and retrieves cached API responses for cacheable endpoints;
 *
 * Class ApiResponseCache
 *
 * @namespace MageStack\ApiIntegration\Model\Cache
 */
class ApiResponseCache
{
    private const CACHE_TAG = ApiIntegrationResponse::CACHE_TAG . '_END_POINT_RESPONSE';

    public function __construct(
        private readonly ApiConfigService $endpointConfiguration,
        private readonly ApiIntegrationResponse $cache,
        private readonly SerializerInterface $serializer
    ) {
    }

    /**
     * Returns a cache key, or null when the call must not be cached.
     * Only idempotent GET calls are cached.
     */
    public function resolveKey(
        ApiRequestInterface $apiRequest,
        string $method
    ): ?string {

        if (!$this->endpointConfiguration->isEndpointCacheEnabled(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        )) {
            return null;
        }

        $prefix = $this->endpointConfiguration->getEndpointCacheKeyPrefix(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        );

        return $prefix . hash('sha256', $this->serializer->serialize([
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode(),
            $apiRequest->getContextHeaders(),
            $apiRequest->getContextBody(),
            $apiRequest->getContextQuery(),
            $apiRequest->getContextUriParams(),
            $method
        ]));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function load(string $cacheKey): ?array
    {
        $cached = $this->cache->load($cacheKey);

        if ($cached === false || $cached === '') {
            return null;
        }

        try {
            $data = $this->serializer->unserialize($cached);
        } catch (\InvalidArgumentException $e) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    /**
     * @param array<string, mixed> $response
     */
    public function save(
        string $cacheKey,
        array $response,
        ApiRequestInterface $apiRequest
    ): void {
        $ttl = $this->endpointConfiguration->getEndpointCacheTtl(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        );

        $this->cache->save($this->serializer->serialize($response), $cacheKey, [self::CACHE_TAG], $ttl);
    }
}
