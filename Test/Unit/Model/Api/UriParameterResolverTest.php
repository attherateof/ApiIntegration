<?php
/**
 * MageStack
 *
 * @category  MageStack
 * @package   MageStack_ApiIntegration
 * @author    Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license   MIT
 * @link      https://github.com/attherateof/MagentoDocker
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Test\Unit\Model\Api;

use MageStack\ApiIntegration\Model\Api\UriParameterResolver;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

/**
 * Tests endpoint URL URI-parameter substitution;
 *
 * Class UriParameterResolverTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Api
 */
class UriParameterResolverTest extends TestCase
{
    public function testResolvesRepeatedPlaceholdersAndEncodesValues(): void
    {
        $resolver = new UriParameterResolver();

        $url = $resolver->resolve(
            'https://api.example/orders/{orderId}/items/{itemId}?related={orderId}',
            ['orderId' => 'A/B 1', 'itemId' => 12]
        );

        self::assertSame(
            'https://api.example/orders/A%2FB%201/items/12?related=A%2FB%201',
            $url
        );
    }

    public function testReturnsUrlUnchangedWhenItHasNoPlaceholders(): void
    {
        $resolver = new UriParameterResolver();
        $url = 'https://api.example/orders';

        self::assertSame($url, $resolver->resolve($url, ['orderId' => 12]));
    }

    public function testThrowsWhenPlaceholderHasNoScalarValue(): void
    {
        $resolver = new UriParameterResolver();

        $this->expectException(LocalizedException::class);

        $resolver->resolve('https://api.example/orders/{orderId}', ['orderId' => ['invalid']]);
    }

    public function testThrowsWhenPlaceholderIsMissing(): void
    {
        $resolver = new UriParameterResolver();

        $this->expectException(LocalizedException::class);

        $resolver->resolve('https://api.example/orders/{orderId}', []);
    }
}
