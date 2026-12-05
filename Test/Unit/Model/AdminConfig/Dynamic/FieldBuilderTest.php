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

use Magento\Config\Model\Config\Backend\Encrypted;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\FieldBuilder;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\PathBuilder;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\Source\Environments;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Builds dynamic admin configuration fields;
 *
 * Class FieldBuilderTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\AdminConfig\Dynamic
 */
#[CoversClass(FieldBuilder::class)]
class FieldBuilderTest extends TestCase
{
    public function testBuildsEnabledFieldWithDefaultDisabledOptionFirst(): void
    {
        $builder = new FieldBuilder(
            new PathBuilder(),
            $this->createStub(Environments::class)
        );

        $field = $builder->buildEnabled('orders', ['enabled' => false], 10);

        self::assertSame('api_integration/orders/enabled', $field['config_path']);
        self::assertSame('select', $field['type']);
        self::assertSame(
            [
                ['value' => '0', 'label' => 'Disabled'],
                ['value' => '1', 'label' => 'Enabled'],
            ],
            $field['options']['option']
        );
    }

    public function testBuildsEncryptedAuthenticationFieldAndDefaultsForSparseConfig(): void
    {
        $builder = new FieldBuilder(
            new PathBuilder(),
            $this->createStub(Environments::class)
        );

        $field = $builder->buildAuthentication('orders', 'token', ['encrypted' => true], 20);

        self::assertSame('obscure', $field['type']);
        self::assertSame(Encrypted::class, $field['backend_model']);
        self::assertSame('token', $field['label']);
    }

    public function testPropagatesEnvironmentOptionSourceFailure(): void
    {
        $environments = $this->createMock(Environments::class);
        $environments->expects(self::once())
            ->method('toOptionArray')
            ->with('orders', [])
            ->willThrowException(new RuntimeException('Environment options unavailable.'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Environment options unavailable.');

        (new FieldBuilder(new PathBuilder(), $environments))
            ->buildEnvironment('orders', [], 10);
    }
}
