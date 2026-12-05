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

namespace MageStack\ApiIntegration\Test\Unit\Model\Api;

use MageStack\ApiIntegration\Api\Api\Pool\RequestBuilderInterface;
use MageStack\ApiIntegration\Model\Api\ApiComponentResolver;
use MageStack\ApiIntegration\Model\Api\Pool;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Resolves typed API components from their pools;
 *
 * Class ApiComponentResolverTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Api
 */
#[CoversClass(ApiComponentResolver::class)]
class ApiComponentResolverTest extends TestCase
{
    public function testResolvesConfiguredComponentAndTreatsInvalidCodeAsAbsent(): void
    {
        $builder = $this->createStub(RequestBuilderInterface::class);
        $requestBuilderPool = new Pool(['json' => $builder], RequestBuilderInterface::class, 'builder');
        $emptyPool = new Pool([], \stdClass::class, 'component');
        $resolver = new ApiComponentResolver(
            $requestBuilderPool,
            $emptyPool,
            $emptyPool,
            $emptyPool,
            $emptyPool
        );

        self::assertSame($builder, $resolver->getRequestBuilder('json'));
        self::assertNull($resolver->getRequestBuilder(''));
        self::assertNull($resolver->getRequestBuilder(null));
        self::assertNull($resolver->getRequestBuilder(123));
    }
}
