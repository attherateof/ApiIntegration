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

use MageStack\ApiIntegration\Api\ResilienceStateStorageInterface;
use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Model\Api\Resilience\RateLimiter;
use Magento\Framework\Stdlib\DateTime\DateTime;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Enforces request limits and caps server-requested blocks;
 *
 * Class RateLimiterTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Api\Resilience
 */
#[CoversClass(RateLimiter::class)]
class RateLimiterTest extends TestCase
{
    public function testThrowsWithRetryDelayWhenRequestLimitIsExceeded(): void
    {
        $storage = $this->createMock(ResilienceStateStorageInterface::class);
        $storage->expects(self::once())
            ->method('get')
            ->with('ratelimit_block:example:default')
            ->willReturn(null);
        $storage->expects(self::once())
            ->method('increment')
            ->with('ratelimit:example:default:16', 60)
            ->willReturn(3);

        $dateTime = $this->createStub(DateTime::class);
        $dateTime->method('gmtTimestamp')->willReturn(1000);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning');

        $rateLimiter = new RateLimiter($storage, $dateTime, $logger);

        try {
            $rateLimiter->acquire('example', 'default', true, 2, 60);
            self::fail('Expected rate-limit rejection.');
        } catch (LocalizedException $exception) {
            self::assertStringContainsString('Retry in 20 seconds.', $exception->getMessage());
        }
    }

    public function testDoesNothingWhenRateLimitingIsDisabled(): void
    {
        $storage = $this->createMock(ResilienceStateStorageInterface::class);
        $storage->expects(self::never())->method('get');
        $storage->expects(self::never())->method('increment');

        (new RateLimiter(
            $storage,
            $this->createStub(DateTime::class),
            $this->createStub(LoggerInterface::class)
        ))->acquire('example', 'default', false, 1, 60);
    }

    public function testCapsServerRequestedBlockDuration(): void
    {
        $storage = $this->createMock(ResilienceStateStorageInterface::class);
        $storage->expects(self::once())
            ->method('set')
            ->with(
                'ratelimit_block:example:default',
                ['until' => 1010],
                10
            );

        $dateTime = $this->createStub(DateTime::class);
        $dateTime->method('gmtTimestamp')->willReturn(1000);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning');

        $rateLimiter = new RateLimiter($storage, $dateTime, $logger);

        $rateLimiter->blockFor('example', 'default', 30, true, 10);
    }
}
