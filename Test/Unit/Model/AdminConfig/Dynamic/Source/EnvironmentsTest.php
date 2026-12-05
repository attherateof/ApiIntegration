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

namespace MageStack\ApiIntegration\Test\Unit\Model\AdminConfig\Dynamic\Source;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\InvalidArgumentException;
use Magento\Store\Model\StoreManagerInterface;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\Source\Environments;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Provides scoped environment choices;
 *
 * Class EnvironmentsTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\AdminConfig\Dynamic\Source
 */
#[CoversClass(Environments::class)]
class EnvironmentsTest extends TestCase
{
    public function testBuildsDefaultEnvironmentOptionsAndSkipsMalformedValues(): void
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturn(null);

        $source = new Environments($request, $this->createStub(StoreManagerInterface::class));
        $options = $source->toOptionArray('orders', [
            'default' => [
                'environments' => [
                    'dev' => ['base_url' => 'https://dev.example'],
                    'prd' => ['base_url' => ''],
                    'ignored' => 'not-an-array',
                ],
            ],
        ]);

        self::assertSame(
            [
                ['value' => 'dev', 'label' => 'DEV (https://dev.example)'],
                ['value' => 'prd', 'label' => 'PRD'],
            ],
            $options
        );
    }

    public function testRejectsMissingWebsiteConfiguration(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Environments(
            $this->createStub(RequestInterface::class),
            $this->createStub(StoreManagerInterface::class)
        ))->toOptionArray('orders');
    }
}
