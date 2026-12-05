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

use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Model\Cache\ConfigurationValueCache;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Serializes configuration cache values and reports malformed data;
 *
 * Class ConfigurationValueCacheTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Cache
 */
#[CoversClass(ConfigurationValueCache::class)]
class ConfigurationValueCacheTest extends TestCase
{
    public function testLoadsAndSavesSerializedCacheValues(): void
    {
        $cache = $this->createMock(ApiIntegration::class);
        $cache->expects(self::once())->method('save')
            ->with('{"enabled":true}', 'api_config', ['api-tag']);
        $cache->expects(self::once())->method('load')
            ->with('api_config')
            ->willReturn('{"enabled":true}');

        $valueCache = new ConfigurationValueCache($cache);
        $valueCache->save('api_config', ['enabled' => true], ['api-tag']);

        self::assertSame(['hit' => true, 'value' => ['enabled' => true]], $valueCache->load('api_config'));
    }

    public function testRemovesMalformedCachedValueAndReturnsMiss(): void
    {
        $cache = $this->createMock(ApiIntegration::class);
        $cache->method('load')->willReturn('{invalid');
        $cache->expects(self::once())->method('remove')->with('api_config');

        self::assertSame(
            ['hit' => false, 'value' => null],
            (new ConfigurationValueCache($cache))->load('api_config')
        );
    }

    public function testWrapsSerializationFailureInLocalizedException(): void
    {
        $cache = $this->createStub(ApiIntegration::class);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Unable to encode API configuration cache value.');

        (new ConfigurationValueCache($cache))->save('invalid', fopen('php://memory', 'r'), []);
    }
}
