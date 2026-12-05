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

use Magento\Framework\Module\Dir;
use Magento\Framework\Module\Dir\Reader;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\SchemaLocator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Locates the module XML schema;
 *
 * Class SchemaLocatorTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\ApiIntegrationConfig
 */
#[CoversClass(SchemaLocator::class)]
class SchemaLocatorTest extends TestCase
{
    public function testUsesModuleAndFileOverridesForBothSchemaMethods(): void
    {
        $reader = $this->createMock(Reader::class);
        $reader->expects(self::once())
            ->method('getModuleDir')
            ->with(Dir::MODULE_ETC_DIR, 'Vendor_Module')
            ->willReturn('/module/etc');

        $locator = new SchemaLocator($reader, 'Vendor_Module', 'custom.xsd');
        $expected = '/module/etc' . DIRECTORY_SEPARATOR . 'custom.xsd';

        self::assertSame($expected, $locator->getSchema());
        self::assertSame($expected, $locator->getPerFileSchema());
    }

    public function testPropagatesModulePathLookupFailure(): void
    {
        $reader = $this->createStub(Reader::class);
        $reader->method('getModuleDir')->willThrowException(new RuntimeException('Module path unavailable.'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Module path unavailable.');

        new SchemaLocator($reader);
    }
}
