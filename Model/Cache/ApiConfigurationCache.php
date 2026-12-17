<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   MageStack
 * @license  MIT
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Cache;

use InvalidArgumentException;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\ApiConfigReader;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegrationAuth;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegrationConfig;

/**
 * Caches API configuration values.
 */
class ApiConfigurationCache
{
    private const CONFIG_CACHE_TAG = ApiIntegrationConfig::CACHE_TAG . '_API_CONFIG';
    private const AUTH_CACHE_TAG = ApiIntegrationAuth::CACHE_TAG . '_AUTH_CONFIG';

    public function __construct(
        private readonly ConfigurationValueCache $configurationValueCache,
        private readonly ConfigurationValueCache $authValueCache,
        private readonly ApiConfigReader $apiConfigReader,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    public function isEnabled(string $apiCode, string $websiteCode): bool
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'enabled',
            fn(): bool => $this->apiConfigReader->isEnabled($apiCode, $websiteCode)
        );
    }

    public function getEnvironment(string $apiCode, string $websiteCode): string
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'environment',
            fn(): string => $this->apiConfigReader->getEnvironment($apiCode, $websiteCode)
        );
    }

    public function getBaseUrl(string $apiCode, string $websiteCode): ?string
    {
        $environment = $this->getEnvironment($apiCode, $websiteCode);

        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'base_url_' . $environment,
            fn(): ?string => $this->apiConfigReader->getBaseUrl($apiCode, $websiteCode)
        );
    }

    public function getAuthType(string $apiCode, string $websiteCode): ?string
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'auth_type',
            fn(): ?string => $this->apiConfigReader->getAuthType($apiCode, $websiteCode),
            null,
            true
        );
    }

    public function getAuthController(string $apiCode, string $websiteCode): ?string
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'auth_controller',
            fn(): ?string => $this->apiConfigReader->getAuthController($apiCode, $websiteCode),
            null,
            true
        );
    }

    public function getAuthLocation(string $apiCode, string $websiteCode): ?string
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'auth_location',
            fn(): ?string => $this->apiConfigReader->getAuthLocation($apiCode, $websiteCode),
            null,
            true
        );
    }

    public function getAuthKey(string $apiCode, string $websiteCode): ?string
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'auth_key',
            fn(): ?string => $this->apiConfigReader->getAuthKey($apiCode, $websiteCode),
            null,
            true
        );
    }

    public function getAuthPrefix(string $apiCode, string $websiteCode): ?string
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'auth_prefix',
            fn(): ?string => $this->apiConfigReader->getAuthPrefix($apiCode, $websiteCode),
            null,
            true
        );
    }

    /**
     * Return decrypted auth values, while storing only encrypted values in cache.
     *
     * @return array<string, string|null>
     */
    public function getAuthValues(string $apiCode, string $websiteCode): array
    {
        $environment = $this->getEnvironment($apiCode, $websiteCode);
        $encryptedValues = $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'auth_values_' . $environment,
            fn(): array => $this->encryptAuthValues(
                $this->apiConfigReader->getAuthValues($apiCode, $websiteCode)
            ),
            null,
            true
        );

        return $this->decryptAuthValues($encryptedValues);
    }

    /**
     * Get cached idempotency enabled state.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $endpointCode
     * @return bool|null
     */
    public function getIdempotencyEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?bool {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'idempotency_enabled_' . $endpointCode,
            fn(): ?bool => $this->apiConfigReader->getIdempotencyEnabled(
                $apiCode,
                $websiteCode,
                $endpointCode
            ),
            $endpointCode
        );
    }

    /**
     * Get the cached idempotency header name.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $endpointCode
     * @return string|null
     */
    public function getIdempotencyHeader(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?string {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'idempotency_header_' . $endpointCode,
            fn(): ?string => $this->apiConfigReader->getIdempotencyHeader(
                $apiCode,
                $websiteCode,
                $endpointCode
            ),
            $endpointCode
        );
    }

    /**
     * Get the cached idempotency method list.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $endpointCode
     * @return list<string>|null
     */
    public function getIdempotencyMethods(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?array {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'idempotency_methods_' . $endpointCode,
            fn(): ?array => $this->apiConfigReader->getIdempotencyMethods(
                $apiCode,
                $websiteCode,
                $endpointCode
            ),
            $endpointCode
        );
    }

    /**
     * Get cached circuit-breaker enabled state.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return bool|null
     */
    public function getCircuitBreakerEnabled(string $apiCode, string $websiteCode): ?bool
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'circuit_breaker_enabled',
            fn(): ?bool => $this->apiConfigReader->getCircuitBreakerEnabled(
                $apiCode,
                $websiteCode
            )
        );
    }

    /**
     * Get the cached circuit-breaker failure threshold.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getCircuitBreakerFailureThreshold(string $apiCode, string $websiteCode): ?int
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'circuit_breaker_failure_threshold',
            fn(): ?int => $this->apiConfigReader->getCircuitBreakerFailureThreshold(
                $apiCode,
                $websiteCode
            )
        );
    }

    /**
     * Get the cached circuit-breaker failure window.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getCircuitBreakerFailureWindowSeconds(string $apiCode, string $websiteCode): ?int
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'circuit_breaker_failure_window_seconds',
            fn(): ?int => $this->apiConfigReader->getCircuitBreakerFailureWindowSeconds(
                $apiCode,
                $websiteCode
            )
        );
    }

    /**
     * Get the cached circuit-breaker open duration.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getCircuitBreakerOpenSeconds(string $apiCode, string $websiteCode): ?int
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'circuit_breaker_open_seconds',
            fn(): ?int => $this->apiConfigReader->getCircuitBreakerOpenSeconds(
                $apiCode,
                $websiteCode
            )
        );
    }

    /**
     * Get the cached circuit-breaker failure status threshold.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getCircuitBreakerFailureStatusFrom(string $apiCode, string $websiteCode): ?int
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'circuit_breaker_failure_status_from',
            fn(): ?int => $this->apiConfigReader->getCircuitBreakerFailureStatusFrom(
                $apiCode,
                $websiteCode
            )
        );
    }

    /**
     * Get cached rate-limit enabled state.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return bool|null
     */
    public function getRateLimitEnabled(string $apiCode, string $websiteCode): ?bool
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'rate_limit_enabled',
            fn(): ?bool => $this->apiConfigReader->getRateLimitEnabled(
                $apiCode,
                $websiteCode
            )
        );
    }

    /**
     * Get the cached rate-limit request count.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getRateLimitRequests(string $apiCode, string $websiteCode): ?int
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'rate_limit_requests',
            fn(): ?int => $this->apiConfigReader->getRateLimitRequests(
                $apiCode,
                $websiteCode
            )
        );
    }

    /**
     * Get the cached rate-limit period.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getRateLimitPeriodSeconds(string $apiCode, string $websiteCode): ?int
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'rate_limit_period_seconds',
            fn(): ?int => $this->apiConfigReader->getRateLimitPeriodSeconds(
                $apiCode,
                $websiteCode
            )
        );
    }

    /**
     * Get whether the cached rate limiter honors Retry-After.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return bool|null
     */
    public function getRateLimitHonorRetryAfter(string $apiCode, string $websiteCode): ?bool
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'rate_limit_honor_retry_after',
            fn(): ?bool => $this->apiConfigReader->getRateLimitHonorRetryAfter(
                $apiCode,
                $websiteCode
            )
        );
    }

    /**
     * Get the cached maximum Retry-After block duration.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getRateLimitMaxBlockSeconds(string $apiCode, string $websiteCode): ?int
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'rate_limit_max_block_seconds',
            fn(): ?int => $this->apiConfigReader->getRateLimitMaxBlockSeconds(
                $apiCode,
                $websiteCode
            )
        );
    }

    /**
     * Resolve a configuration value from cache or the provided reader.
     *
     * @param string      $apiCode
     * @param string      $websiteCode
     * @param string      $configurationCode
     * @param callable    $resolver
     * @param string|null $endpointCode
     * @param bool        $authValue
     *
     * @return mixed
     * @throws InvalidArgumentException
     * @throws LocalizedException
     */
    private function getCachedValue(
        string $apiCode,
        string $websiteCode,
        string $configurationCode,
        callable $resolver,
        ?string $endpointCode = null,
        bool $authValue = false
    ): mixed {
        $this->validateIdentifiers($apiCode, $websiteCode, $endpointCode);
        $cacheKey = $this->getCacheKey($apiCode, $websiteCode, $configurationCode);
        $cache = $authValue ? $this->authValueCache : $this->configurationValueCache;
        $cacheTag = $authValue ? self::AUTH_CACHE_TAG : self::CONFIG_CACHE_TAG;
        $cachedValue = $cache->load($cacheKey);

        if ($cachedValue['hit']) {
            return $cachedValue['value'];
        }

        $value = $resolver();
        $cache->save($cacheKey, $value, [$cacheTag]);

        return $value;
    }

    /**
     * @param array<string, string|null> $values
     * @return array<string, string|null>
     */
    private function encryptAuthValues(array $values): array
    {
        foreach ($values as $fieldCode => $value) {
            if ($value !== null) {
                $values[$fieldCode] = $this->encryptor->encrypt($value);
            }
        }

        return $values;
    }

    /**
     * @param array<string, string|null> $values
     * @return array<string, string|null>
     */
    private function decryptAuthValues(array $values): array
    {
        foreach ($values as $fieldCode => $value) {
            if ($value !== null) {
                $values[$fieldCode] = $this->encryptor->decrypt($value);
            }
        }

        return $values;
    }

    private function getCacheKey(
        string $apiCode,
        string $websiteCode,
        string $configurationCode
    ): string {
        return strtolower(
            implode('_', ['api_config', $apiCode, $websiteCode, $configurationCode])
        );
    }

    /**
     * Validate identifiers before using them in a cache key.
     *
     * @param string      $apiCode
     * @param string      $websiteCode
     * @param string|null $endpointCode
     *
     * @return void
     * @throws InvalidArgumentException
     */
    private function validateIdentifiers(
        string $apiCode,
        string $websiteCode,
        ?string $endpointCode = null
    ): void {
        $identifiers = [
            'API code' => $apiCode,
            'Website code' => $websiteCode,
        ];
        if ($endpointCode !== null) {
            $identifiers['Endpoint code'] = $endpointCode;
        }

        foreach ($identifiers as $label => $value) {
            if ($value === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $value)) {
                throw new InvalidArgumentException(sprintf('Invalid %s: %s', $label, $value));
            }
        }
    }
}
