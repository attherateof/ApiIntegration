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
use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Api\ApiConfigurationCacheInterface;
use MageStack\ApiIntegration\Api\EndpointConfigurationCacheInterface;
use MageStack\ApiIntegration\Api\EndpointConfigurationResolverInterface;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegration;

/**
 * Caches resolved endpoint configuration values.
 */
class EndpointConfigurationCache implements EndpointConfigurationCacheInterface
{
    private const CACHE_TAG = ApiIntegration::CACHE_TAG . '_ENDPOINT_CONFIG';

    public function __construct(
        private readonly ConfigurationValueCache $configurationValueCache,
        private readonly EndpointConfigurationResolverInterface $endpointConfigurationResolver,
        private readonly ApiConfigurationCacheInterface $apiConfigurationCache
    ) {}

    /**
     * Retrieve an endpoint configuration value, resolving and caching the full
     * endpoint configuration on a cache miss.
     *
     * @throws InvalidArgumentException
     * @throws LocalizedException
     */
    public function get(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $relativePath
    ): mixed {
        $this->validateIdentifiers($apiCode, $websiteCode, $endpointCode);
        $this->validateRelativePath($relativePath);

        $namespace = $this->getEndpointCacheNamespace($apiCode, $websiteCode, $endpointCode);
        $normalizedPath = $this->normalizeRelativePath($relativePath);
        $cacheKey = $this->getEndpointCacheKey($namespace, $normalizedPath);
        $cachedValue = $this->configurationValueCache->load($cacheKey);

        if ($cachedValue['hit']) {
            return $cachedValue['value'];
        }

        $configuration = $this->endpointConfigurationResolver->resolve(
            $apiCode,
            $websiteCode,
            $endpointCode,
            fn(): ?string => $this->apiConfigurationCache->getBaseUrl($apiCode, $websiteCode)
        );

        if (!array_key_exists($normalizedPath, $configuration)) {
            throw new InvalidArgumentException(
                sprintf(
                    'Configuration property "%s" does not exist for endpoint "%s".',
                    $relativePath,
                    $namespace
                )
            );
        }

        foreach ($configuration as $configurationPath => $value) {
            $this->configurationValueCache->save(
                $this->getEndpointCacheKey($namespace, $configurationPath),
                $value,
                [self::CACHE_TAG]
            );
        }

        return $configuration[$normalizedPath];
    }

    /**
     * Check whether an endpoint configuration value exists in cache.
     */
    public function isCached(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $relativePath
    ): bool {
        $this->validateIdentifiers($apiCode, $websiteCode, $endpointCode);
        $this->validateRelativePath($relativePath);

        $namespace = $this->getEndpointCacheNamespace($apiCode, $websiteCode, $endpointCode);
        $cacheKey = $this->getEndpointCacheKey(
            $namespace,
            $this->normalizeRelativePath($relativePath)
        );

        return $this->configurationValueCache->isCached($cacheKey);
    }

    private function validateIdentifiers(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): void {
        $identifiers = [
            'API code' => $apiCode,
            'Website code' => $websiteCode,
            'Endpoint code' => $endpointCode
        ];

        foreach ($identifiers as $label => $value) {
            if ($value === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $value)) {
                throw new InvalidArgumentException(sprintf('Invalid %s: %s', $label, $value));
            }
        }
    }

    private function getEndpointCacheNamespace(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): string {
        return strtolower(implode('_', [$apiCode, $websiteCode, $endpointCode]));
    }

    private function getEndpointCacheKey(string $namespace, string $relativePath): string
    {
        return strtolower($namespace . '_' . $relativePath);
    }

    private function normalizeRelativePath(string $relativePath): string
    {
        return str_replace('.', '_', $relativePath);
    }

    private function validateRelativePath(string $relativePath): void
    {
        if (
            $relativePath === ''
            || !preg_match('/^[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)*$/', $relativePath)
        ) {
            throw new InvalidArgumentException(
                sprintf('Invalid configuration relative path: %s', $relativePath)
            );
        }
    }
}
