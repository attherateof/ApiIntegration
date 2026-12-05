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

use MageStack\ApiIntegration\Model\Api\Resilience\CircuitBreaker;
use MageStack\ApiIntegration\Model\Cache\Resilience\StateStorage;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Records failures and opens a circuit at its configured threshold;
 *
 * Class CircuitBreakerTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Api\Resilience
 */
#[CoversClass(CircuitBreaker::class)]
class CircuitBreakerTest extends TestCase
{
    public function testOpensCircuitAtConfiguredFailureThreshold(): void
    {
        $storage = $this->createMock(StateStorage::class);
        $storage->expects(self::once())
            ->method('get')
            ->with('circuit:example:default')
            ->willReturn(null);
        $storage->expects(self::once())
            ->method('set')
            ->with(
                'circuit:example:default',
                [
                    'state' => 'open',
                    'opened_at' => 1000,
                    'failures' => 1,
                ],
                120
            );

        $dateTime = $this->createStub(DateTime::class);
        $dateTime->method('gmtTimestamp')->willReturn(1000);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning');

        $circuitBreaker = new CircuitBreaker($storage, $dateTime, $logger);

        $circuitBreaker->recordFailure(
            'example',
            'default',
            true,
            1,
            60,
            30,
            'HTTP 500'
        );
    }

    public function testRejectsCallsWhileCircuitRemainsOpen(): void
    {
        $storage = $this->createMock(StateStorage::class);
        $storage->expects(self::once())
            ->method('get')
            ->with('circuit:example:default')
            ->willReturn([
                'state' => 'open',
                'opened_at' => 995,
            ]);
        $storage->expects(self::never())->method('set');

        $dateTime = $this->createStub(DateTime::class);
        $dateTime->method('gmtTimestamp')->willReturn(1000);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Retry in 25 seconds.');

        (new CircuitBreaker(
            $storage,
            $dateTime,
            $this->createStub(LoggerInterface::class)
        ))->assertCallPermitted('example', 'default', true, 30, 60);
    }
}
