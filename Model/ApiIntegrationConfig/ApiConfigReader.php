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
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\PathBuilder;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\Source\Environments;

/**
 * Reads API integration settings.
 */
class ApiConfigReader implements ApiConfigReaderInterface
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
}
