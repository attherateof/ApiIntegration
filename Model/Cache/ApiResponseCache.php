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

use MageStack\ApiIntegration\Model\ApiConfigService;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegration;
use Magento\Framework\Serialize\SerializerInterface;

/**
 * Stores and retrieves cached API responses for cacheable endpoints;
 *
 * Class ApiResponseCache
 *
 * @namespace MageStack\ApiIntegration\Model\Cache
 */
class ApiResponseCache
{
    private const CACHE_TAG = 'MAGESTACK_API_RESPONSE';

    public function __construct(
        private readonly ApiConfigService $apiConfigService,
        private readonly ApiIntegration $cache,
        private readonly SerializerInterface $serializer
    ) {}

    /**
     * Returns a cache key, or null when the call must not be cached.
     * Only idempotent GET calls are cached.
     *
     * @param array<string, mixed> $request
     */
    public function resolveKey(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $method,
        array $request
    ): ?string {

        // allow if endpoint used for authentication so that it can cache token
        if (
            $method !== 'GET'
            || !$this->apiConfigService->isEndpointCacheEnabled($apiCode, $websiteCode, $endpointCode)
        ) {
            return null;
        }

        $prefix = $this->apiConfigService->getEndpointCacheKeyPrefix($apiCode, $websiteCode, $endpointCode);

        return $prefix . hash('sha256', $this->serializer->serialize([
            $apiCode,
            $websiteCode,
            $endpointCode,
            $request['header'] ?? [],
            $request['body'] ?? [],
            $request['url_params'] ?? []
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
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): void {
        $ttl = $this->apiConfigService->getEndpointCacheTtl($apiCode, $websiteCode, $endpointCode);

        $this->cache->save($this->serializer->serialize($response), $cacheKey, [self::CACHE_TAG], $ttl);
    }
}
