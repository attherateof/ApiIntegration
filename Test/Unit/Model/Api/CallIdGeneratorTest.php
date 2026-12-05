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

use Magento\Framework\Stdlib\DateTime\DateTime;
use MageStack\ApiIntegration\Model\Api\CallIdGenerator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Verifies timestamped UUID call identifiers;
 *
 * Class CallIdGeneratorTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Api
 */
#[CoversClass(CallIdGenerator::class)]
class CallIdGeneratorTest extends TestCase
{
    public function testGeneratesTimestampAndVersionFourUuid(): void
    {
        $dateTime = $this->createMock(DateTime::class);
        $dateTime->expects(self::once())
            ->method('gmtDate')
            ->with('Ymd\\THis\\Z')
            ->willReturn('20261206T043000Z');

        $callId = (new CallIdGenerator($dateTime))->generate();

        self::assertMatchesRegularExpression(
            '/^20261206T043000Z-[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $callId
        );
    }

    public function testPropagatesTimestampProviderFailure(): void
    {
        $dateTime = $this->createStub(DateTime::class);
        $dateTime->method('gmtDate')->willThrowException(new RuntimeException('Clock failed.'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Clock failed.');

        (new CallIdGenerator($dateTime))->generate();
    }
}
