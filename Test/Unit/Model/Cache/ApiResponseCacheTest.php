<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license  MIT
 * @link     https://github.com/attherateof/MagentoDocker
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Test\Unit\Model\Cache;

use MageStack\ApiIntegration\Api\EndpointConfigurationInterface;
use MageStack\ApiIntegration\Model\Cache\ApiResponseCache;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegration;
use Magento\Framework\Serialize\SerializerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Caches successful endpoint responses and handles cache misses;
 *
 * Class ApiResponseCacheTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Cache
 */
#[CoversClass(ApiResponseCache::class)]
class ApiResponseCacheTest extends TestCase
{
    public function testCreatesKeyLoadsAndSavesResponseForEnabledEndpoint(): void
    {
        $endpoint = $this->createStub(EndpointConfigurationInterface::class);
        $endpoint->method('isEndpointCacheEnabled')->willReturn(true);
        $endpoint->method('getEndpointCacheKeyPrefix')->willReturn('orders_');
        $endpoint->method('getEndpointCacheTtl')->willReturn(300);

        $serializer = $this->createMock(SerializerInterface::class);
        $serializer->expects(self::exactly(2))->method('serialize')->willReturn('serialized-response');
        $serializer->expects(self::once())->method('unserialize')
            ->with('serialized-response')
            ->willReturn(['status_code' => 200]);
        $cache = $this->createMock(ApiIntegration::class);
        $cache->expects(self::once())->method('save')
            ->with(
                'serialized-response',
                'orders-key',
                [ApiIntegration::CACHE_TAG . '_END_POINT_RESPONSE'],
                300
            );
        $cache->method('load')->with('orders-key')->willReturn('serialized-response');

        $responseCache = new ApiResponseCache($endpoint, $cache, $serializer);
        $key = $responseCache->resolveKey('orders', 'default', 'find', 'GET', ['query' => ['id' => 5]]);

        self::assertNotNull($key);
        $responseCache->save('orders-key', ['status_code' => 200], 'orders', 'default', 'find');
        self::assertSame(['status_code' => 200], $responseCache->load('orders-key'));
    }

    public function testSkipsDisabledCacheAndReturnsMissForInvalidSerializedData(): void
    {
        $endpoint = $this->createStub(EndpointConfigurationInterface::class);
        $endpoint->method('isEndpointCacheEnabled')->willReturn(false);
        $cache = $this->createStub(ApiIntegration::class);
        $cache->method('load')->willReturn('bad');
        $serializer = $this->createStub(SerializerInterface::class);
        $serializer->method('unserialize')->willThrowException(new \InvalidArgumentException('Malformed'));

        $responseCache = new ApiResponseCache($endpoint, $cache, $serializer);

        self::assertNull($responseCache->resolveKey('orders', 'default', 'find', 'POST', []));
        self::assertNull($responseCache->load('key'));
    }
}
