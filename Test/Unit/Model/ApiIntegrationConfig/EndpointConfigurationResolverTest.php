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

use InvalidArgumentException;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\ConfigProvider;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Resolves endpoint settings and rejects incomplete definitions;
 *
 * Class EndpointConfigurationResolverTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\ApiIntegrationConfig
 */
#[CoversClass(EndpointConfigurationResolver::class)]
class EndpointConfigurationResolverTest extends TestCase
{
    public function testResolvesEndpointAndAppliesDefaults(): void
    {
        $provider = $this->createMock(ConfigProvider::class);
        $provider->expects(self::once())->method('resolve')->willReturn([
            'apis' => [
                'orders' => [
                    'websites' => [
                        'default' => [
                            'endpoints' => [
                                'create' => ['method' => 'POST', 'path' => '/v1/orders'],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $resolver = new EndpointConfigurationResolver($provider);
        $configuration = $resolver->resolve(
            'orders',
            'default',
            'create',
            static fn(): string => 'https://api.example/'
        );

        self::assertSame('POST', $configuration['method']);
        self::assertSame('https://api.example/v1/orders', $configuration['url']);
        self::assertSame(30, $configuration['timeout']);
        self::assertFalse($configuration['cache_enabled']);
        self::assertSame([429, 500, 502, 503, 504], $configuration['retry_http_codes']);
    }

    public function testRejectsEndpointWithoutRequiredMethod(): void
    {
        $provider = $this->createStub(ConfigProvider::class);
        $provider->method('resolve')->willReturn([
            'apis' => [
                'orders' => [
                    'websites' => [
                        'default' => [
                            'endpoints' => ['create' => ['path' => '/v1/orders']],
                        ],
                    ],
                ],
            ],
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('HTTP method is not configured');

        (new EndpointConfigurationResolver($provider))->resolve(
            'orders',
            'default',
            'create',
            static fn(): string => 'https://api.example'
        );
    }
}
