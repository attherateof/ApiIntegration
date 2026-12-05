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

use MageStack\ApiIntegration\Api\ApiConfigurationInterface;
use MageStack\ApiIntegration\Api\ApiResilienceConfigInterface;
use MageStack\ApiIntegration\Api\EndpointConfigurationInterface;
use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Model\Api\AuthApplier;
use MageStack\ApiIntegration\Model\Api\EndpointExecutor;
use MageStack\ApiIntegration\Model\Api\Http\Client;
use MageStack\ApiIntegration\Model\Api\Resilience\CircuitBreaker;
use MageStack\ApiIntegration\Model\Api\Resilience\IdempotencyKeyResolver;
use MageStack\ApiIntegration\Model\Api\Resilience\RateLimiter;
use MageStack\ApiIntegration\Model\Api\RetryExecutor;
use MageStack\ApiIntegration\Model\Cache\ApiResponseCache;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Uses cached resilience configuration during endpoint execution;
 *
 * Class EndpointExecutorTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Api
 */
#[CoversClass(EndpointExecutor::class)]
class EndpointExecutorTest extends TestCase
{
    public function testRejectsDisabledApiBeforeCheckingEndpoint(): void
    {
        $apiConfiguration = $this->createMock(ApiConfigurationInterface::class);
        $apiConfiguration->expects(self::once())->method('isEnabled')->willReturn(false);
        $endpointConfiguration = $this->createMock(EndpointConfigurationInterface::class);
        $endpointConfiguration->expects(self::never())->method('isEndpointEnabled');

        $executor = new EndpointExecutor(
            $apiConfiguration,
            $endpointConfiguration,
            $this->createStub(ApiResilienceConfigInterface::class),
            $this->createStub(Client::class),
            $this->createStub(RetryExecutor::class),
            $this->createStub(ApiResponseCache::class),
            $this->createStub(AuthApplier::class),
            $this->createStub(IdempotencyKeyResolver::class),
            $this->createStub(CircuitBreaker::class),
            $this->createStub(RateLimiter::class),
            $this->createStub(LoggerInterface::class)
        );

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('is disabled');

        $executor->assertEnabled('example', 'default', 'submit');
    }

    public function testUsesCachedSettingsAndInjectsConfiguredIdempotencyHeader(): void
    {
        $apiCode = 'example';
        $websiteCode = 'default';
        $endpointCode = 'submit';
        $context = [IdempotencyKeyResolver::CONTEXT_KEY => 'stable-key'];
        $response = [
            'status_code' => 200,
            'headers' => [],
            'body' => '',
            'data' => null,
        ];

        $endpointConfiguration = $this->createStub(EndpointConfigurationInterface::class);
        $endpointConfiguration->method('getEndpointMethod')->willReturn('POST');
        $endpointConfiguration->method('getEndpointRequestValidator')->willReturn(null);
        $endpointConfiguration->method('getEndpointRequestBuilder')->willReturn(null);
        $endpointConfiguration->method('getEndpointUrl')->willReturn('https://example.test/submit');
        $endpointConfiguration->method('getEndpointTimeout')->willReturn(10);
        $endpointConfiguration->method('getEndpointResponseValidator')->willReturn(null);
        $endpointConfiguration->method('getEndpointResponseHandler')->willReturn(null);

        $resilienceConfiguration = $this->createStub(ApiResilienceConfigInterface::class);
        $resilienceConfiguration->method('getIdempotencyEnabled')->willReturn(true);
        $resilienceConfiguration->method('getIdempotencyHeader')->willReturn('X-Request-Key');
        $resilienceConfiguration->method('getIdempotencyMethods')->willReturn(['POST']);

        $idempotencyKeyResolver = $this->createMock(IdempotencyKeyResolver::class);
        $idempotencyKeyResolver
            ->expects(self::once())
            ->method('resolve')
            ->with([])
            ->willReturn('stable-key');
        $idempotencyKeyResolver
            ->expects(self::once())
            ->method('attach')
            ->with([], 'stable-key')
            ->willReturn($context);
        $idempotencyKeyResolver
            ->expects(self::once())
            ->method('detach')
            ->with($context)
            ->willReturn([]);

        $responseCache = $this->createMock(ApiResponseCache::class);
        $responseCache
            ->expects(self::once())
            ->method('resolveKey')
            ->willReturn(null);
        $httpClient = $this->createMock(Client::class);
        $httpClient
            ->expects(self::once())
            ->method('send')
            ->with(
                'POST',
                'https://example.test/submit',
                10,
                ['X-Request-Key' => 'stable-key'],
                [],
                []
            )
            ->willReturn($response);

        $circuitBreaker = $this->createMock(CircuitBreaker::class);
        $circuitBreaker
            ->expects(self::once())
            ->method('assertCallPermitted')
            ->with($apiCode, $websiteCode, false, 30, 60);
        $circuitBreaker
            ->expects(self::once())
            ->method('recordSuccess')
            ->with($apiCode, $websiteCode, false);

        $rateLimiter = $this->createMock(RateLimiter::class);
        $rateLimiter
            ->expects(self::once())
            ->method('acquire')
            ->with($apiCode, $websiteCode, false, 60, 60);

        $retryExecutor = $this->createMock(RetryExecutor::class);
        $retryExecutor
            ->expects(self::once())
            ->method('execute')
            ->with($context, $apiCode, $websiteCode, $endpointCode, 200, 0);

        $executor = new EndpointExecutor(
            $this->createStub(ApiConfigurationInterface::class),
            $endpointConfiguration,
            $resilienceConfiguration,
            $httpClient,
            $retryExecutor,
            $responseCache,
            $this->createStub(AuthApplier::class),
            $idempotencyKeyResolver,
            $circuitBreaker,
            $rateLimiter,
            $this->createStub(LoggerInterface::class)
        );

        self::assertSame(
            $response,
            $executor->execute(
                $apiCode,
                $websiteCode,
                $endpointCode,
                [],
                0,
                false
            )
        );
    }
}
