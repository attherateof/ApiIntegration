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

namespace MageStack\ApiIntegration\Test\Unit\Model\AdminConfig\Dynamic;

use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\PathBuilder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Builds API integration configuration paths;
 *
 * Class PathBuilderTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\AdminConfig\Dynamic
 */
#[CoversClass(PathBuilder::class)]
class PathBuilderTest extends TestCase
{
    public function testBuildsAllSupportedConfigurationPaths(): void
    {
        $builder = new PathBuilder();

        self::assertSame('api_integration/orders/enabled', $builder->enabled('orders'));
        self::assertSame('api_integration/orders/environment', $builder->environment('orders'));
        self::assertSame(
            'api_integration/orders/client_secret',
            $builder->authentication('orders', 'client_secret')
        );
    }

    public function testDoesNotSilentlyRewriteCallerProvidedSegments(): void
    {
        $builder = new PathBuilder();

        self::assertSame('api_integration//enabled', $builder->enabled(''));
        self::assertSame('api_integration/orders/a/b', $builder->authentication('orders', 'a/b'));
    }
}
