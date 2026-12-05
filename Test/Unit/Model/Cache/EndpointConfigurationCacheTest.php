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

use InvalidArgumentException;
use MageStack\ApiIntegration\Api\ApiConfigurationCacheInterface;
use MageStack\ApiIntegration\Api\EndpointConfigurationResolverInterface;
use MageStack\ApiIntegration\Model\Cache\ConfigurationValueCache;
use MageStack\ApiIntegration\Model\Cache\EndpointConfigurationCache;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Resolves endpoint settings and validates cache keys;
 *
 * Class EndpointConfigurationCacheTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Cache
 */
#[CoversClass(EndpointConfigurationCache::class)]
class EndpointConfigurationCacheTest extends TestCase
{
    public function testResolvesAndCachesAllEndpointValuesOnCacheMiss(): void
    {
        $valueCache = $this->createMock(ConfigurationValueCache::class);
        $valueCache->expects(self::once())->method('load')
            ->with('orders_default_create_retry_enabled')
            ->willReturn(['hit' => false, 'value' => null]);
        $valueCache->expects(self::exactly(2))->method('save');

        $resolver = $this->createMock(EndpointConfigurationResolverInterface::class);
        $resolver->expects(self::once())->method('resolve')
            ->willReturn(['retry_enabled' => true, 'timeout' => 10]);
        $apiConfiguration = $this->createStub(ApiConfigurationCacheInterface::class);
        $apiConfiguration->method('getBaseUrl')->willReturn('https://api.example');

        $cache = new EndpointConfigurationCache($valueCache, $resolver, $apiConfiguration);

        self::assertTrue($cache->get('orders', 'default', 'create', 'retry.enabled'));
    }

    public function testRejectsInvalidIdentifiersAndRelativePaths(): void
    {
        $cache = new EndpointConfigurationCache(
            $this->createStub(ConfigurationValueCache::class),
            $this->createStub(EndpointConfigurationResolverInterface::class),
            $this->createStub(ApiConfigurationCacheInterface::class)
        );

        try {
            $cache->get('../orders', 'default', 'create', 'timeout');
            self::fail('Expected invalid API identifier to be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('Invalid API code', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid configuration relative path');

        $cache->isCached('orders', 'default', 'create', 'retry..enabled');
    }
}
