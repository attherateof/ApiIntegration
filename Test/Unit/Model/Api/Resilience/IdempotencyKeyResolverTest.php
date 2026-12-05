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

namespace MageStack\ApiIntegration\Test\Unit\Model\Api\Resilience;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use MageStack\ApiIntegration\Model\Api\Resilience\IdempotencyKeyResolver;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Generates and validates idempotency keys;
 *
 * Class IdempotencyKeyResolverTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Api\Resilience
 */
#[CoversClass(IdempotencyKeyResolver::class)]
class IdempotencyKeyResolverTest extends TestCase
{
    public function testReusesValidKeyAndCanAttachAndDetachItFromContext(): void
    {
        $dateTime = $this->createMock(DateTime::class);
        $dateTime->expects(self::never())->method('gmtDate');
        $resolver = new IdempotencyKeyResolver($dateTime);
        $context = ['order_id' => 7];

        self::assertSame('stable-key', $resolver->resolve([
            IdempotencyKeyResolver::CONTEXT_KEY => 'stable-key',
        ]));
        self::assertSame(
            ['order_id' => 7, IdempotencyKeyResolver::CONTEXT_KEY => 'stable-key'],
            $resolver->attach($context, 'stable-key')
        );
        self::assertSame($context, $resolver->detach([
            'order_id' => 7,
            IdempotencyKeyResolver::CONTEXT_KEY => 'stable-key',
        ]));
    }

    public function testRejectsKeyThatCouldBreakAnHttpHeader(): void
    {
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('1-255 printable ASCII characters');

        (new IdempotencyKeyResolver($this->createStub(DateTime::class)))->resolve([
            IdempotencyKeyResolver::CONTEXT_KEY => "invalid key\r\n",
        ]);
    }
}
