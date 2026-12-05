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

namespace MageStack\ApiIntegration\Test\Unit\Model\ApiIntegrationConfig;

use MageStack\ApiIntegration\Model\ApiIntegrationConfig\ConfigProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Magento\Framework\Config\ReaderInterface;
use RuntimeException;

/**
 * Loads merged API configuration once and propagates reader failures;
 *
 * Class ConfigProviderTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\ApiIntegrationConfig
 */
#[CoversClass(ConfigProvider::class)]
class ConfigProviderTest extends TestCase
{
    public function testReadsConfigurationOnceAndReturnsCachedValue(): void
    {
        $configuration = ['apis' => ['orders' => []]];
        $reader = $this->createMock(ReaderInterface::class);
        $reader->expects(self::once())->method('read')->willReturn($configuration);

        $provider = new ConfigProvider($reader);

        self::assertSame($configuration, $provider->resolve());
        self::assertSame($configuration, $provider->resolve());
    }

    public function testPropagatesReaderFailure(): void
    {
        $reader = $this->createMock(ReaderInterface::class);
        $reader->expects(self::once())
            ->method('read')
            ->willThrowException(new RuntimeException('Configuration unavailable.'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Configuration unavailable.');

        (new ConfigProvider($reader))->resolve();
    }
}
