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
use JsonException;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\ApiConfigReader;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegration;

/**
 * Caches API-level configuration values.
 */
class ApiConfigurationCache
{
    private const CACHE_TAG = ApiIntegration::CACHE_TAG . '_CONFIG';

    public function __construct(
        private readonly ApiIntegration $cache,
        private readonly ApiConfigReader $apiConfigReader,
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

    public function getAuthEndPointCode(string $apiCode, string $websiteCode): ?string
    {
        return $this->getCachedValue(
            $apiCode,
            $websiteCode,
            'auth_end_point_id',
            fn(): ?string => $this->apiConfigReader->getAuthEndPointCode($apiCode, $websiteCode)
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
        $cachedValue = $this->cache->load($cacheKey);

        if ($cachedValue !== false) {
            try {
                return $this->decodeCacheValue($cachedValue);
            } catch (LocalizedException) {
                $this->cache->remove($cacheKey);
            }
        }

        $value = $resolver();
        $this->saveCacheValue($cacheKey, $value);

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

    /**
     * @throws LocalizedException
     */
    private function decodeCacheValue(string $value): mixed
    {
        try {
            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new LocalizedException(
                __('Unable to decode API configuration cache value.'),
                $exception
            );
        }
    }

    /**
     * @throws LocalizedException
     */
    private function saveCacheValue(string $cacheKey, mixed $value): void
    {
        try {
            $encodedValue = json_encode($value, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new LocalizedException(
                __('Unable to encode API configuration cache value.'),
                $exception
            );
        }

        $this->cache->save($encodedValue, $cacheKey, [self::CACHE_TAG]);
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
