<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_Integration
 * @author   Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license  MIT
 * @link     <module link>
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig;

use MageStack\ApiIntegration\Api\ApiConfigReaderInterface;
use MageStack\ApiIntegration\Api\ApiResilienceConfigReaderInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\PathBuilder;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\Source\Environments;

/**
 * Reads API integration settings.
 */
class ApiConfigReader implements ApiConfigReaderInterface, ApiResilienceConfigReaderInterface
{
    /**
     * Runtime configuration cache.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $websiteConfigCache = [];

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param ConfigProvider $configProvider
     * @param EncryptorInterface $encryptor
     * @param PathBuilder $pathBuilder
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ConfigProvider $configProvider,
        private readonly EncryptorInterface $encryptor,
        private readonly PathBuilder $pathBuilder
    ) {}

    /**
     * Return whether an integration is enabled, falling back to its configured default.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return bool
     */
    public function isEnabled(string $apiCode, string $websiteCode): bool
    {
        $value = $this->getValue($this->pathBuilder->enabled($apiCode), $websiteCode);

        return $value === null
            ? (bool)($this->getWebsiteConfig($apiCode, $websiteCode)['enabled'] ?? false)
            : (bool)(int)$value;
    }

    /**
     * Selected environment code (falls back to the first environment of the website's config).
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return string
     */
    public function getEnvironment(string $apiCode, string $websiteCode): string
    {
        $value = $this->getValue($this->pathBuilder->environment($apiCode), $websiteCode);
        if ($value !== null && $value !== '') {
            return (string)$value;
        }

        $environments = $this->getWebsiteConfig($apiCode, $websiteCode)['environments'] ?? [];

        return (string)(array_key_first($environments) ?? '');
    }

    /**
     * Base URL of the selected environment, from the website's config.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return string|null
     */
    public function getBaseUrl(string $apiCode, string $websiteCode): ?string
    {
        $environment = $this->getEnvironment($apiCode, $websiteCode);

        return $this->getWebsiteConfig($apiCode, $websiteCode)['environments'][$environment]['base_url'] ?? null;
    }

    /**
     * Authentication type configured for the API and website.
     */
    public function getAuthType(string $apiCode, string $websiteCode): ?string
    {
        $type = $this->getWebsiteConfig($apiCode, $websiteCode)['authentication']['type'] ?? null;

        return $type !== null ? (string)$type : null;
    }

    public function getAuthController(string $apiCode, string $websiteCode): ?string
    {
        $controllerId = $this->getWebsiteConfig($apiCode, $websiteCode)['authentication']['controller'] ?? null;

        return $controllerId !== null ? (string)$controllerId : null;
    }

    public function getAuthLocation(string $apiCode, string $websiteCode): ?string
    {
        $location = $this->getWebsiteConfig($apiCode, $websiteCode)['authentication']['location'] ?? null;

        return $location !== null ? (string)$location : null;
    }

    public function getAuthKey(string $apiCode, string $websiteCode): ?string
    {
        $key = $this->getWebsiteConfig($apiCode, $websiteCode)['authentication']['key'] ?? null;

        return $key !== null ? (string)$key : null;
    }

    public function getAuthPrefix(string $apiCode, string $websiteCode): ?string
    {
        $prefix = $this->getWebsiteConfig($apiCode, $websiteCode)['authentication']['prefix'] ?? null;

        return $prefix !== null ? (string)$prefix : null;
    }

    /**
     * Decrypted authentication value shared by all environments.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $fieldCode
     * @return string|null
     */
    private function getAuthValue(
        string $apiCode,
        string $websiteCode,
        string $fieldCode
    ): ?string {
        $value = $this->getValue(
            $this->pathBuilder->authentication($apiCode, $fieldCode),
            $websiteCode
        );
        if ($value === null || $value === '') {
            return null;
        }

        // ScopeConfig returns the raw database value, so encrypted fields must be decrypted here.
        $fieldConfig = $this->getWebsiteConfig($apiCode, $websiteCode)['authentication']['configuration'][$fieldCode]
            ?? [];

        return ($fieldConfig['encrypted'] ?? false)
            ? $this->encryptor->decrypt((string)$value)
            : (string)$value;
    }

    /**
     * All decrypted authentication values, keyed by field code.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return array<string, string|null>
     */
    public function getAuthValues(string $apiCode, string $websiteCode): array
    {
        $fields = $this->getWebsiteConfig($apiCode, $websiteCode)['authentication']['configuration'] ?? [];

        $values = [];
        foreach (array_keys($fields) as $fieldCode) {
            $values[(string)$fieldCode] = $this->getAuthValue($apiCode, $websiteCode, (string)$fieldCode);
        }

        return $values;
    }

    /**
     * Read the resolved idempotency enabled setting.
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
        $value = $this->getResilienceValue(
            $apiCode,
            $websiteCode,
            'idempotency',
            'enabled',
            $endpointCode
        );

        return $value === null ? null : (bool)$value;
    }

    /**
     * Read the resolved idempotency header.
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
        $value = $this->getResilienceValue(
            $apiCode,
            $websiteCode,
            'idempotency',
            'header',
            $endpointCode
        );

        return $value === null ? null : (string)$value;
    }

    /**
     * Read the resolved idempotency method list.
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
        $value = $this->getResilienceValue(
            $apiCode,
            $websiteCode,
            'idempotency',
            'methods',
            $endpointCode
        );

        return is_array($value) ? array_values($value) : null;
    }

    /**
     * Read the resolved circuit-breaker enabled setting.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return bool|null
     */
    public function getCircuitBreakerEnabled(string $apiCode, string $websiteCode): ?bool
    {
        $value = $this->getResilienceValue(
            $apiCode,
            $websiteCode,
            'circuit_breaker',
            'enabled'
        );

        return $value === null ? null : (bool)$value;
    }

    /**
     * Read the resolved circuit-breaker failure threshold.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getCircuitBreakerFailureThreshold(string $apiCode, string $websiteCode): ?int
    {
        $value = $this->getResilienceValue(
            $apiCode,
            $websiteCode,
            'circuit_breaker',
            'failure_threshold'
        );

        return $value === null ? null : (int)$value;
    }

    /**
     * Read the resolved circuit-breaker failure window.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getCircuitBreakerFailureWindowSeconds(string $apiCode, string $websiteCode): ?int
    {
        $value = $this->getResilienceValue(
            $apiCode,
            $websiteCode,
            'circuit_breaker',
            'failure_window_seconds'
        );

        return $value === null ? null : (int)$value;
    }

    /**
     * Read the resolved circuit-breaker open duration.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getCircuitBreakerOpenSeconds(string $apiCode, string $websiteCode): ?int
    {
        $value = $this->getResilienceValue(
            $apiCode,
            $websiteCode,
            'circuit_breaker',
            'open_seconds'
        );

        return $value === null ? null : (int)$value;
    }

    /**
     * Read the resolved circuit-breaker failure status threshold.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getCircuitBreakerFailureStatusFrom(string $apiCode, string $websiteCode): ?int
    {
        $value = $this->getResilienceValue(
            $apiCode,
            $websiteCode,
            'circuit_breaker',
            'failure_status_from'
        );

        return $value === null ? null : (int)$value;
    }

    /**
     * Read the resolved rate-limit enabled setting.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return bool|null
     */
    public function getRateLimitEnabled(string $apiCode, string $websiteCode): ?bool
    {
        $value = $this->getResilienceValue(
            $apiCode,
            $websiteCode,
            'rate_limit',
            'enabled'
        );

        return $value === null ? null : (bool)$value;
    }

    /**
     * Read the resolved rate-limit request count.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getRateLimitRequests(string $apiCode, string $websiteCode): ?int
    {
        $value = $this->getResilienceValue(
            $apiCode,
            $websiteCode,
            'rate_limit',
            'requests'
        );

        return $value === null ? null : (int)$value;
    }

    /**
     * Read the resolved rate-limit period.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getRateLimitPeriodSeconds(string $apiCode, string $websiteCode): ?int
    {
        $value = $this->getResilienceValue(
            $apiCode,
            $websiteCode,
            'rate_limit',
            'period_seconds'
        );

        return $value === null ? null : (int)$value;
    }

    /**
     * Read whether rate limiting should honor Retry-After.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return bool|null
     */
    public function getRateLimitHonorRetryAfter(string $apiCode, string $websiteCode): ?bool
    {
        $value = $this->getResilienceValue(
            $apiCode,
            $websiteCode,
            'rate_limit',
            'honor_retry_after'
        );

        return $value === null ? null : (bool)$value;
    }

    /**
     * Read the maximum Retry-After block duration.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getRateLimitMaxBlockSeconds(string $apiCode, string $websiteCode): ?int
    {
        $value = $this->getResilienceValue(
            $apiCode,
            $websiteCode,
            'rate_limit',
            'max_block_seconds'
        );

        return $value === null ? null : (int)$value;
    }

    private function getWebsiteConfig(
        string $apiCode,
        string $websiteCode
    ): array {
        $cacheKey = $apiCode . '_' . $websiteCode;

        if (isset($this->websiteConfigCache[$cacheKey])) {
            return $this->websiteConfigCache[$cacheKey];
        }

        $config = $this->configProvider->resolve();
        $websites = $config["apis"][$apiCode]['websites'] ?? [];
        $defaultConfig = $websites[Environments::DEFAULT_WEBSITE_CODE] ?? [];

        $websiteConfig = $websiteCode === Environments::DEFAULT_WEBSITE_CODE
            ? []
            : ($websites[$websiteCode] ?? []);

        $resolvedConfig = [
            'enabled' => $websiteConfig['enabled']
                ?? $defaultConfig['enabled']
                ?? false,

            'environments' => array_replace_recursive(
                $defaultConfig['environments'] ?? [],
                $websiteConfig['environments'] ?? []
            ),

            'authentication' => array_replace_recursive(
                $defaultConfig['authentication'] ?? [],
                $websiteConfig['authentication'] ?? []
            ),
        ];

        $this->websiteConfigCache[$cacheKey] = $resolvedConfig;

        return $resolvedConfig;
    }

    /**
     * Magento resolves website -> default inheritance itself.
     *
     * @param string $path
     * @param string $websiteCode
     * @return mixed
     */
    private function getValue(string $path, string $websiteCode): mixed
    {
        $websiteCode = ('default' !== $websiteCode) ? $websiteCode : null;
        $scope = $websiteCode
            ? ScopeInterface::SCOPE_WEBSITE
            : ScopeConfigInterface::SCOPE_TYPE_DEFAULT;

        return $this->scopeConfig->getValue(
            $path,
            $scope,
            $websiteCode
        );
    }

    /**
     * Resolve an optional resilience setting, preserving false and zero values.
     *
     * Idempotency can be specified per endpoint or website. Circuit-breaker and
     * rate-limit settings are website-scoped by the configuration schema.
     *
     * @param string      $apiCode
     * @param string      $websiteCode
     * @param string      $section
     * @param string      $key
     * @param string|null $endpointCode
     *
     * @return mixed
     */
    private function getResilienceValue(
        string $apiCode,
        string $websiteCode,
        string $section,
        string $key,
        ?string $endpointCode = null
    ): mixed {
        $websites = $this->configProvider->resolve()['apis'][$apiCode]['websites'] ?? [];
        if (!is_array($websites)) {
            return null;
        }

        $defaultWebsite = $websites[Environments::DEFAULT_WEBSITE_CODE] ?? [];
        $website = $websiteCode === Environments::DEFAULT_WEBSITE_CODE
            ? []
            : ($websites[$websiteCode] ?? []);
        if (!is_array($defaultWebsite) || !is_array($website)) {
            return null;
        }

        $sources = [];
        if ($endpointCode !== null) {
            $sources[] = $website['endpoints'][$endpointCode][$section] ?? [];
        }
        $sources[] = $website[$section] ?? [];
        if ($endpointCode !== null) {
            $sources[] = $defaultWebsite['endpoints'][$endpointCode][$section] ?? [];
        }
        $sources[] = $defaultWebsite[$section] ?? [];

        foreach ($sources as $configuration) {
            if (is_array($configuration)
                && array_key_exists($key, $configuration)
                && $configuration[$key] !== null
            ) {
                return $configuration[$key];
            }
        }

        return null;
    }
}
