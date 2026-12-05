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

namespace MageStack\ApiIntegration\Test\Unit\Model;

use MageStack\ApiIntegration\Api\ApiComponentResolverInterface;
use MageStack\ApiIntegration\Api\ApiConfigurationCacheInterface;
use MageStack\ApiIntegration\Api\ApiResilienceConfigCacheInterface;
use MageStack\ApiIntegration\Api\EndpointConfigurationCacheInterface;
use MageStack\ApiIntegration\Model\ApiConfigService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Exposes cached resilience settings through the configuration service;
 *
 * Class ApiConfigServiceTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model
 */
#[CoversClass(ApiConfigService::class)]
class ApiConfigServiceTest extends TestCase
{
    public function testPropagatesConfigurationCacheFailure(): void
    {
        $configurationCache = $this->createMock(ApiConfigurationCacheInterface::class);
        $configurationCache->expects(self::once())
            ->method('isEnabled')
            ->willThrowException(new RuntimeException('Configuration cache failed.'));

        $service = new ApiConfigService(
            $configurationCache,
            $this->createStub(ApiResilienceConfigCacheInterface::class),
            $this->createStub(EndpointConfigurationCacheInterface::class),
            $this->createStub(ApiComponentResolverInterface::class)
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Configuration cache failed.');

        $service->isEnabled('orders', 'default');
    }

    /**
     * Verify resilience getters delegate to the cached configuration service.
     */
    public function testDelegatesCachedResilienceSettings(): void
    {
        $apiCode = 'example';
        $websiteCode = 'default';
        $endpointCode = 'create_order';
        $resilienceConfigCache = $this->createMock(ApiResilienceConfigCacheInterface::class);

        $resilienceConfigCache
            ->expects(self::once())
            ->method('getIdempotencyEnabled')
            ->with($apiCode, $websiteCode, $endpointCode)
            ->willReturn(true);
        $resilienceConfigCache
            ->expects(self::once())
            ->method('getIdempotencyHeader')
            ->with($apiCode, $websiteCode, $endpointCode)
            ->willReturn('Idempotency-Key');
        $resilienceConfigCache
            ->expects(self::once())
            ->method('getIdempotencyMethods')
            ->with($apiCode, $websiteCode, $endpointCode)
            ->willReturn(['POST']);
        $resilienceConfigCache
            ->expects(self::once())
            ->method('getCircuitBreakerEnabled')
            ->with($apiCode, $websiteCode)
            ->willReturn(false);
        $resilienceConfigCache
            ->expects(self::once())
            ->method('getCircuitBreakerFailureThreshold')
            ->with($apiCode, $websiteCode)
            ->willReturn(5);
        $resilienceConfigCache
            ->expects(self::once())
            ->method('getCircuitBreakerFailureWindowSeconds')
            ->with($apiCode, $websiteCode)
            ->willReturn(60);
        $resilienceConfigCache
            ->expects(self::once())
            ->method('getCircuitBreakerOpenSeconds')
            ->with($apiCode, $websiteCode)
            ->willReturn(30);
        $resilienceConfigCache
            ->expects(self::once())
            ->method('getCircuitBreakerFailureStatusFrom')
            ->with($apiCode, $websiteCode)
            ->willReturn(500);
        $resilienceConfigCache
            ->expects(self::once())
            ->method('getRateLimitEnabled')
            ->with($apiCode, $websiteCode)
            ->willReturn(true);
        $resilienceConfigCache
            ->expects(self::once())
            ->method('getRateLimitRequests')
            ->with($apiCode, $websiteCode)
            ->willReturn(100);
        $resilienceConfigCache
            ->expects(self::once())
            ->method('getRateLimitPeriodSeconds')
            ->with($apiCode, $websiteCode)
            ->willReturn(60);
        $resilienceConfigCache
            ->expects(self::once())
            ->method('getRateLimitHonorRetryAfter')
            ->with($apiCode, $websiteCode)
            ->willReturn(true);
        $resilienceConfigCache
            ->expects(self::once())
            ->method('getRateLimitMaxBlockSeconds')
            ->with($apiCode, $websiteCode)
            ->willReturn(120);

        $service = new ApiConfigService(
            $this->createStub(ApiConfigurationCacheInterface::class),
            $resilienceConfigCache,
            $this->createStub(EndpointConfigurationCacheInterface::class),
            $this->createStub(ApiComponentResolverInterface::class)
        );

        self::assertTrue($service->getIdempotencyEnabled($apiCode, $websiteCode, $endpointCode));
        self::assertSame(
            'Idempotency-Key',
            $service->getIdempotencyHeader($apiCode, $websiteCode, $endpointCode)
        );
        self::assertSame(
            ['POST'],
            $service->getIdempotencyMethods($apiCode, $websiteCode, $endpointCode)
        );
        self::assertFalse($service->getCircuitBreakerEnabled($apiCode, $websiteCode));
        self::assertSame(5, $service->getCircuitBreakerFailureThreshold($apiCode, $websiteCode));
        self::assertSame(
            60,
            $service->getCircuitBreakerFailureWindowSeconds($apiCode, $websiteCode)
        );
        self::assertSame(30, $service->getCircuitBreakerOpenSeconds($apiCode, $websiteCode));
        self::assertSame(
            500,
            $service->getCircuitBreakerFailureStatusFrom($apiCode, $websiteCode)
        );
        self::assertTrue($service->getRateLimitEnabled($apiCode, $websiteCode));
        self::assertSame(100, $service->getRateLimitRequests($apiCode, $websiteCode));
        self::assertSame(60, $service->getRateLimitPeriodSeconds($apiCode, $websiteCode));
        self::assertTrue($service->getRateLimitHonorRetryAfter($apiCode, $websiteCode));
        self::assertSame(120, $service->getRateLimitMaxBlockSeconds($apiCode, $websiteCode));
    }
}
