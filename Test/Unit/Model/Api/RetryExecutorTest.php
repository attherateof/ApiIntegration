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

use MageStack\ApiIntegration\Api\EndpointConfigurationInterface;
use MageStack\ApiIntegration\Model\Api\RetryExecutor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Exercises the retry executor's currently available policy checks;
 *
 * Class RetryExecutorTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Api
 */
#[CoversClass(RetryExecutor::class)]
class RetryExecutorTest extends TestCase
{
    public function testEvaluatesRetryPolicyWhenRetrySwitchIsDisabled(): void
    {
        $configuration = $this->createMock(EndpointConfigurationInterface::class);
        $configuration->expects(self::once())->method('isEndpointRetryEnabled')->willReturn(false);
        $configuration->expects(self::once())->method('getEndpointRetryMaxAttempts')->willReturn(3);
        $configuration->expects(self::once())->method('getEndpointRetryHttpCodes')->willReturn([503]);
        $configuration->expects(self::once())->method('getEndpointRetryBackoffMultiplier')->willReturn(2.0);

        (new RetryExecutor($configuration))->execute([], 'orders', 'default', 'create', 503, 0);
    }

    public function testReturnsImmediatelyWhenRetrySwitchIsEnabled(): void
    {
        $configuration = $this->createMock(EndpointConfigurationInterface::class);
        $configuration->expects(self::once())->method('isEndpointRetryEnabled')->willReturn(true);
        $configuration->expects(self::never())->method('getEndpointRetryMaxAttempts');
        $configuration->expects(self::never())->method('getEndpointRetryHttpCodes');

        (new RetryExecutor($configuration))->execute([], 'orders', 'default', 'create', 503, 2);
    }
}
