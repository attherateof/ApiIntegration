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
use MageStack\ApiIntegration\Model\Api\Pool;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Stringable;

/**
 * Validates and retrieves named pool entries;
 *
 * Class PoolTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Api
 */
#[CoversClass(Pool::class)]
class PoolTest extends TestCase
{
    public function testReturnsConfiguredObject(): void
    {
        $item = $this->createStub(Stringable::class);

        self::assertSame($item, (new Pool(['json' => $item], Stringable::class, 'Builder'))->get('json'));
    }

    public function testRejectsUnknownAndInvalidConfiguredItems(): void
    {
        $pool = new Pool(['invalid' => new \stdClass()], Stringable::class, 'Builder');

        try {
            $pool->get('missing');
            self::fail('Expected an exception for an unknown component.');
        } catch (LocalizedException $exception) {
            self::assertStringContainsString('not configured', $exception->getMessage());
        }

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('must implement');

        $pool->get('invalid');
    }
}
