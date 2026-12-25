<?php

/**
 * MageStack
 *
 * @category  MageStack
 * @package   MageStack_ApiIntegration
 * @author    MageStack
 * @license   MIT
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\PathBuilder;
use MageStack\ApiIntegration\Model\Cache\ApiConfigCache;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\ApiConfigResolver;

class AuthenticationConfig
{
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly EncryptorInterface $encryptor,
        private readonly PathBuilder $pathBuilder,
        private readonly ApiConfigResolver $configResolver,
        private readonly ApiConfigCache $configCache
    ) {
    }

    public function getType(string $apiCode, string $websiteCode): ?string
    {
        return $this->getConfigurationValue($apiCode, $websiteCode, 'type');
    }

    public function getController(string $apiCode, string $websiteCode): ?string
    {
        return $this->getConfigurationValue($apiCode, $websiteCode, 'controller');
    }

    public function getLocation(string $apiCode, string $websiteCode): ?string
    {
        return $this->getConfigurationValue($apiCode, $websiteCode, 'location');
    }

    public function getKey(string $apiCode, string $websiteCode): ?string
    {
        return $this->getConfigurationValue($apiCode, $websiteCode, 'key');
    }

    public function getPrefix(string $apiCode, string $websiteCode): ?string
    {
        return $this->getConfigurationValue($apiCode, $websiteCode, 'prefix');
    }

    /**
     * @return array<string, string|null>
     */
    public function getValues(string $apiCode, string $websiteCode): array
    {
        $values = $this->configCache->get(
            $apiCode,
            $websiteCode,
            'auth_values',
            function () use ($apiCode, $websiteCode): array {
                $fields = $this->getWebsiteConfig(
                    $apiCode,
                    $websiteCode
                )['authentication']['configuration'] ?? [];

                $values = [];

                foreach (array_keys($fields) as $fieldCode) {
                    $values[(string)$fieldCode] = $this->getAuthValue(
                        $apiCode,
                        $websiteCode,
                        (string)$fieldCode
                    );
                }

                return $this->encryptValues($values);
            },
            null,
            true
        );

        return $this->decryptValues($values);
    }

    private function getConfigurationValue(
        string $apiCode,
        string $websiteCode,
        string $field
    ): ?string {
        return $this->configCache->get(
            $apiCode,
            $websiteCode,
            'auth_' . $field,
            function () use ($apiCode, $websiteCode, $field): ?string {
                $value = $this->getWebsiteConfig(
                    $apiCode,
                    $websiteCode
                )['authentication'][$field] ?? null;

                return $value !== null ? (string)$value : null;
            },
            null,
            true
        );
    }

    private function getAuthValue(
        string $apiCode,
        string $websiteCode,
        string $fieldCode
    ): ?string {
        $value = $this->scopeConfig->getValue(
            $this->pathBuilder->authentication($apiCode, $fieldCode),
            $websiteCode === 'default'
                ? ScopeConfigInterface::SCOPE_TYPE_DEFAULT
                : ScopeInterface::SCOPE_WEBSITE,
            $websiteCode === 'default' ? null : $websiteCode
        );

        if ($value === null || $value === '') {
            return null;
        }

        $fieldConfig = $this->getWebsiteConfig(
            $apiCode,
            $websiteCode
        )['authentication']['configuration'][$fieldCode] ?? [];

        return ($fieldConfig['encrypted'] ?? false)
            ? $this->encryptor->decrypt((string)$value)
            : (string)$value;
    }

    /**
     * @param array<string, string|null> $values
     * @return array<string, string|null>
     */
    private function encryptValues(array $values): array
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
    private function decryptValues(array $values): array
    {
        foreach ($values as $fieldCode => $value) {
            if ($value !== null) {
                $values[$fieldCode] = $this->encryptor->decrypt($value);
            }
        }

        return $values;
    }

    /**
     * @return array<string, mixed>
     */
    private function getWebsiteConfig(string $apiCode, string $websiteCode): array
    {
        return $this->configCache->get(
            $apiCode,
            $websiteCode,
            'website_config',
            fn(): array => $this->configResolver->getWebsiteConfig(
                $apiCode,
                $websiteCode
            )
        );
    }
}
