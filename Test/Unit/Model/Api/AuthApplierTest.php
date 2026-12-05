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

use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Api\Api\Pool\AuthControllerInterface;
use MageStack\ApiIntegration\Api\ApiConfigurationInterface;
use MageStack\ApiIntegration\Model\Api\AuthApplier;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Applies configured credentials and rejects incomplete authentication;
 *
 * Class AuthApplierTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Api
 */
#[CoversClass(AuthApplier::class)]
class AuthApplierTest extends TestCase
{
    public function testAppliesPrefixedCredentialAtConfiguredLocation(): void
    {
        $controller = $this->createMock(AuthControllerInterface::class);
        $controller->expects(self::once())
            ->method('execute')
            ->with(['token' => 'secret'], 'orders', 'default')
            ->willReturn('value');
        $configuration = $this->createStub(ApiConfigurationInterface::class);
        $configuration->method('getAuthType')->willReturn('bearer');
        $configuration->method('getAuthController')->willReturn($controller);
        $configuration->method('getAuthKey')->willReturn('Authorization');
        $configuration->method('getAuthLocation')->willReturn('header');
        $configuration->method('getAuthValues')->willReturn(['token' => 'secret']);
        $configuration->method('getAuthPrefix')->willReturn('Bearer');

        $result = (new AuthApplier($configuration))->apply('orders', 'default', ['query' => []]);

        self::assertSame(['query' => [], 'header' => ['Authorization' => 'Bearer value']], $result);
    }

    public function testRejectsAuthenticatedApiWithoutController(): void
    {
        $configuration = $this->createStub(ApiConfigurationInterface::class);
        $configuration->method('getAuthType')->willReturn('bearer');
        $configuration->method('getAuthController')->willReturn(null);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('No auth controller configured');

        (new AuthApplier($configuration))->apply('orders', 'default');
    }
}
