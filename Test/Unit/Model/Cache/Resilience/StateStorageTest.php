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

namespace MageStack\ApiIntegration\Test\Unit\Model\Cache\Resilience;

use MageStack\ApiIntegration\Model\Cache\Resilience\StateStorage;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegration;
use Magento\Framework\Serialize\SerializerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Stores resilience state and handles unreadable cache entries;
 *
 * Class StateStorageTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Cache\Resilience
 */
#[CoversClass(StateStorage::class)]
class StateStorageTest extends TestCase
{
    public function testStoresReadsAndIncrementsStateWithMinimumTtl(): void
    {
        $cache = $this->createMock(ApiIntegration::class);
        $serializer = $this->createStub(SerializerInterface::class);
        $serializer->method('serialize')->willReturn('{"count":1}');
        $serializer->method('unserialize')->willReturn(['count' => 1]);
        $cache->expects(self::once())->method('save')
            ->with('{"count":1}', self::stringStartsWith('MAGESTACK_API_RESILIENCE_'), ['MAGESTACK_API_RESILIENCE'], 1);
        $cache->method('load')->willReturn('{"count":1}');

        $storage = new StateStorage($cache, $serializer, $this->createStub(LoggerInterface::class));

        self::assertSame(['count' => 1], $storage->get('bucket'));
        self::assertSame(2, $storage->increment('bucket', 0));
    }

    public function testReturnsNullAndWarnsForUnreadableState(): void
    {
        $cache = $this->createStub(ApiIntegration::class);
        $cache->method('load')->willReturn('unreadable');
        $serializer = $this->createStub(SerializerInterface::class);
        $serializer->method('unserialize')->willThrowException(new \InvalidArgumentException('Invalid state'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning')->with(
            self::stringContains('Discarding unreadable state entry'),
            self::arrayHasKey('error_message')
        );

        self::assertNull((new StateStorage($cache, $serializer, $logger))->get('bucket'));
    }
}
