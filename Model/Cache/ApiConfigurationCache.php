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
use MageStack\ApiIntegration\Api\ApiConfigReaderInterface;
use MageStack\ApiIntegration\Api\ApiConfigurationCacheInterface;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegration;

/**
 * Caches API configuration values.
 */
class ApiConfigurationCache implements ApiConfigurationCacheInterface
{
    private const CACHE_TAG = ApiIntegration::CACHE_TAG . '_CONFIG';

    public function __construct(
        private readonly ConfigurationValueCache $configurationValueCache,
        private readonly ApiConfigReaderInterface $apiConfigReader,
        private readonly EncryptorInterface $encryptor
    ) {}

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
            fn(): ?string => $this->apiConfigReader->getAuthType($apiCode, $websiteCode)
        );
    }

    public function getAuthController(string $apiCode, string $websiteCode): ?string
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'auth_controller',
            fn(): ?string => $this->apiConfigReader->getAuthController($apiCode, $websiteCode)
        );
    }

    public function getAuthLocation(string $apiCode, string $websiteCode): ?string
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'auth_location',
            fn(): ?string => $this->apiConfigReader->getAuthLocation($apiCode, $websiteCode)
        );
    }

    public function getAuthKey(string $apiCode, string $websiteCode): ?string
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'auth_key',
            fn(): ?string => $this->apiConfigReader->getAuthKey($apiCode, $websiteCode)
        );
    }

    public function getAuthPrefix(string $apiCode, string $websiteCode): ?string
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'auth_prefix',
            fn(): ?string => $this->apiConfigReader->getAuthPrefix($apiCode, $websiteCode)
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
            )
        );

        return $this->decryptAuthValues($encryptedValues);
    }

    /**
     * @param callable(): mixed $resolver
     *
     * @throws InvalidArgumentException
     * @throws LocalizedException
     */
    private function getCachedValue(
        string $apiCode,
        string $websiteCode,
        string $configurationCode,
        callable $resolver
    ): mixed {
        $this->validateIdentifiers($apiCode, $websiteCode);
        $cacheKey = $this->getCacheKey($apiCode, $websiteCode, $configurationCode);
        $cachedValue = $this->configurationValueCache->load($cacheKey);

        if ($cachedValue['hit']) {
            return $cachedValue['value'];
        }

        $value = $resolver();
        $this->configurationValueCache->save($cacheKey, $value, [self::CACHE_TAG]);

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

    private function validateIdentifiers(string $apiCode, string $websiteCode): void
    {
        foreach (['API code' => $apiCode, 'Website code' => $websiteCode] as $label => $value) {
            if ($value === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $value)) {
                throw new InvalidArgumentException(sprintf('Invalid %s: %s', $label, $value));
            }
        }
    }
}
