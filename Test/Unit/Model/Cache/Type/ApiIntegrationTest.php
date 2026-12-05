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

namespace MageStack\ApiIntegration\Test\Unit\Model\Cache\Type;

use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegration;
use Magento\Framework\App\Cache\Type\FrontendPool;
use Magento\Framework\Cache\FrontendInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Verifies cache frontend use and failure propagation;
 *
 * Class ApiIntegrationTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Cache\Type
 */
#[CoversClass(ApiIntegration::class)]
class ApiIntegrationTest extends TestCase
{
    public function testUsesConfiguredFrontendAndTagScopeForCacheOperations(): void
    {
        $frontend = $this->createMock(FrontendInterface::class);
        $frontend->expects(self::once())->method('load')->with('example')->willReturn('value');
        $pool = $this->createMock(FrontendPool::class);
        $pool->expects(self::once())->method('get')->with(ApiIntegration::TYPE_IDENTIFIER)->willReturn($frontend);

        self::assertSame('value', (new ApiIntegration($pool))->load('example'));
    }

    public function testPropagatesMissingCacheFrontendFailure(): void
    {
        $pool = $this->createMock(FrontendPool::class);
        $pool->expects(self::once())
            ->method('get')
            ->with(ApiIntegration::TYPE_IDENTIFIER)
            ->willThrowException(new RuntimeException('Cache frontend unavailable.'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cache frontend unavailable.');

        new ApiIntegration($pool);
    }
}
