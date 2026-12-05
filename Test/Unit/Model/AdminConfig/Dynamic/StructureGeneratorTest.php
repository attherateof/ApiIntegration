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

use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\FieldBuilder;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\StructureGenerator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Generates dynamic admin configuration groups;
 *
 * Class StructureGeneratorTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\AdminConfig\Dynamic
 */
#[CoversClass(StructureGenerator::class)]
class StructureGeneratorTest extends TestCase
{
    public function testGeneratesAGroupForValidApiConfiguration(): void
    {
        $fieldBuilder = $this->createStub(FieldBuilder::class);
        $fieldBuilder->method('buildEnabled')->willReturn(['id' => 'enabled']);
        $fieldBuilder->method('buildEnvironment')->willReturn(['id' => 'environment']);
        $fieldBuilder->method('buildAuthentication')->willReturn(['id' => 'token']);

        $result = (new StructureGenerator($fieldBuilder))->generate([
            'apis' => [
                'orders' => [
                    'websites' => [
                        'default' => [
                            'title' => 'Order service',
                            'authentication' => [
                                'type' => 'bearer',
                                'configuration' => ['token' => ['encrypted' => true]],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        self::assertSame('Order service', $result['orders']['label']);
        self::assertSame(['id' => 'token'], $result['orders']['children']['token']);
    }

    public function testRejectsUnsafeApiCodes(): void
    {
        $this->expectException(LocalizedException::class);

        (new StructureGenerator($this->createStub(FieldBuilder::class)))
            ->generate(['apis' => ['bad-code' => []]]);
    }
}
