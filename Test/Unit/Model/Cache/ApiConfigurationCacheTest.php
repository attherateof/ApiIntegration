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

use MageStack\ApiIntegration\Api\ApiConfigReaderInterface;
use MageStack\ApiIntegration\Api\ApiResilienceConfigReaderInterface;
use MageStack\ApiIntegration\Model\Cache\ApiConfigurationCache;
use MageStack\ApiIntegration\Model\Cache\ConfigurationValueCache;
use InvalidArgumentException;
use Magento\Framework\Encryption\EncryptorInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Caches API resilience configuration values;
 *
 * Class ApiConfigurationCacheTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Cache
 */
#[CoversClass(ApiConfigurationCache::class)]
class ApiConfigurationCacheTest extends TestCase
{
    public function testRejectsInvalidIdentifiersBeforeCacheAccess(): void
    {
        $valueCache = $this->createMock(ConfigurationValueCache::class);
        $valueCache->expects(self::never())->method('load');

        $configurationCache = new ApiConfigurationCache(
            $valueCache,
            $this->createStub(ApiConfigReaderInterface::class),
            $this->createStub(ApiResilienceConfigReaderInterface::class),
            $this->createStub(EncryptorInterface::class)
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid API code');

        $configurationCache->getBaseUrl('../orders', 'default');
    }

    /**
     * Verify endpoint idempotency keys do not collide and false values are cached.
     */
    public function testCachesEndpointAndWebsiteResilienceSettings(): void
    {
        $cachedValues = [];
        $configurationValueCache = $this->createStub(ConfigurationValueCache::class);
        $configurationValueCache->method('load')->willReturnCallback(
            static function (string $cacheKey) use (&$cachedValues): array {
                return array_key_exists($cacheKey, $cachedValues)
                    ? ['hit' => true, 'value' => $cachedValues[$cacheKey]]
                    : ['hit' => false, 'value' => null];
            }
        );
        $configurationValueCache->method('save')->willReturnCallback(
            static function (string $cacheKey, mixed $value, array $tags) use (&$cachedValues): void {
                $cachedValues[$cacheKey] = $value;
            }
        );

        $resilienceConfigReader = $this->createMock(ApiResilienceConfigReaderInterface::class);
        $resilienceConfigReader
            ->expects(self::exactly(2))
            ->method('getIdempotencyHeader')
            ->willReturn('Idempotency-Key');
        $resilienceConfigReader
            ->expects(self::once())
            ->method('getRateLimitEnabled')
            ->willReturn(false);
        $resilienceConfigReader
            ->expects(self::once())
            ->method('getCircuitBreakerFailureThreshold')
            ->willReturn(null);

        $configurationCache = new ApiConfigurationCache(
            $configurationValueCache,
            $this->createStub(ApiConfigReaderInterface::class),
            $resilienceConfigReader,
            $this->createStub(EncryptorInterface::class)
        );

        self::assertSame(
            'Idempotency-Key',
            $configurationCache->getIdempotencyHeader('example', 'default', 'create_order')
        );
        self::assertSame(
            'Idempotency-Key',
            $configurationCache->getIdempotencyHeader('example', 'default', 'create_order')
        );
        self::assertSame(
            'Idempotency-Key',
            $configurationCache->getIdempotencyHeader('example', 'default', 'cancel_order')
        );
        self::assertFalse($configurationCache->getRateLimitEnabled('example', 'default'));
        self::assertFalse($configurationCache->getRateLimitEnabled('example', 'default'));
        self::assertNull(
            $configurationCache->getCircuitBreakerFailureThreshold('example', 'default')
        );
        self::assertNull(
            $configurationCache->getCircuitBreakerFailureThreshold('example', 'default')
        );

        self::assertArrayHasKey(
            'api_config_example_default_idempotency_header_create_order',
            $cachedValues
        );
        self::assertArrayHasKey(
            'api_config_example_default_idempotency_header_cancel_order',
            $cachedValues
        );
        self::assertCount(4, $cachedValues);
    }
}
