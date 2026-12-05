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

namespace MageStack\ApiIntegration\Test\Unit\Model\ApiIntegrationConfig;

use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\PathBuilder;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\ApiConfigReader;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\ConfigProvider;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Reads scoped resilience settings from merged API configuration;
 *
 * Class ApiConfigReaderTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\ApiIntegrationConfig
 */
#[CoversClass(ApiConfigReader::class)]
class ApiConfigReaderTest extends TestCase
{
    /**
     * Verify per-key inheritance and explicit false values across supported scopes.
     */
    public function testResolvesResilienceSettingsByScopeAndKey(): void
    {
        $configuration = [
            'apis' => [
                'example' => [
                    'websites' => [
                        'default' => [
                            'idempotency' => [
                                'enabled' => true,
                                'header' => 'X-Default-Key',
                                'methods' => ['POST', 'PATCH'],
                            ],
                            'circuit_breaker' => [
                                'enabled' => true,
                                'failure_threshold' => 5,
                                'failure_window_seconds' => 60,
                                'open_seconds' => 30,
                                'failure_status_from' => 500,
                            ],
                            'rate_limit' => [
                                'enabled' => true,
                                'requests' => 60,
                                'period_seconds' => 60,
                                'honor_retry_after' => true,
                                'max_block_seconds' => 3600,
                            ],
                            'endpoints' => [
                                'submit' => [
                                    'idempotency' => [
                                        'header' => 'X-Default-Endpoint-Key',
                                        'methods' => ['POST', 'PUT'],
                                    ],
                                ],
                            ],
                        ],
                        'storefront' => [
                            'idempotency' => [
                                'enabled' => true,
                                'header' => 'X-Website-Key',
                            ],
                            'circuit_breaker' => [
                                'enabled' => false,
                                'failure_threshold' => 8,
                            ],
                            'rate_limit' => [
                                'enabled' => false,
                                'requests' => 20,
                                'honor_retry_after' => false,
                            ],
                            'endpoints' => [
                                'submit' => [
                                    'idempotency' => [
                                        'enabled' => false,
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $configProvider = $this->createStub(ConfigProvider::class);
        $configProvider->method('resolve')->willReturn($configuration);

        $reader = new ApiConfigReader(
            $this->createStub(ScopeConfigInterface::class),
            $configProvider,
            $this->createStub(EncryptorInterface::class),
            new PathBuilder()
        );

        self::assertFalse($reader->getIdempotencyEnabled('example', 'storefront', 'submit'));
        self::assertSame('X-Website-Key', $reader->getIdempotencyHeader('example', 'storefront', 'submit'));
        self::assertSame(['POST', 'PUT'], $reader->getIdempotencyMethods('example', 'storefront', 'submit'));
        self::assertFalse($reader->getCircuitBreakerEnabled('example', 'storefront'));
        self::assertSame(8, $reader->getCircuitBreakerFailureThreshold('example', 'storefront'));
        self::assertSame(60, $reader->getCircuitBreakerFailureWindowSeconds('example', 'storefront'));
        self::assertSame(30, $reader->getCircuitBreakerOpenSeconds('example', 'storefront'));
        self::assertSame(500, $reader->getCircuitBreakerFailureStatusFrom('example', 'storefront'));
        self::assertFalse($reader->getRateLimitEnabled('example', 'storefront'));
        self::assertSame(20, $reader->getRateLimitRequests('example', 'storefront'));
        self::assertSame(60, $reader->getRateLimitPeriodSeconds('example', 'storefront'));
        self::assertFalse($reader->getRateLimitHonorRetryAfter('example', 'storefront'));
        self::assertSame(3600, $reader->getRateLimitMaxBlockSeconds('example', 'storefront'));
    }

    /**
     * Verify unset values remain null for policy-level defaults.
     */
    public function testReturnsNullWhenNoResilienceSettingIsConfigured(): void
    {
        $configProvider = $this->createStub(ConfigProvider::class);
        $configProvider->method('resolve')->willReturn(['apis' => []]);

        $reader = new ApiConfigReader(
            $this->createStub(ScopeConfigInterface::class),
            $configProvider,
            $this->createStub(EncryptorInterface::class),
            new PathBuilder()
        );

        self::assertNull($reader->getIdempotencyEnabled('unknown', 'default', 'endpoint'));
        self::assertNull($reader->getIdempotencyHeader('unknown', 'default', 'endpoint'));
        self::assertNull($reader->getIdempotencyMethods('unknown', 'default', 'endpoint'));
        self::assertNull($reader->getCircuitBreakerEnabled('unknown', 'default'));
        self::assertNull($reader->getCircuitBreakerFailureThreshold('unknown', 'default'));
        self::assertNull($reader->getCircuitBreakerFailureWindowSeconds('unknown', 'default'));
        self::assertNull($reader->getCircuitBreakerOpenSeconds('unknown', 'default'));
        self::assertNull($reader->getCircuitBreakerFailureStatusFrom('unknown', 'default'));
        self::assertNull($reader->getRateLimitEnabled('unknown', 'default'));
        self::assertNull($reader->getRateLimitRequests('unknown', 'default'));
        self::assertNull($reader->getRateLimitPeriodSeconds('unknown', 'default'));
        self::assertNull($reader->getRateLimitHonorRetryAfter('unknown', 'default'));
        self::assertNull($reader->getRateLimitMaxBlockSeconds('unknown', 'default'));
    }
}
