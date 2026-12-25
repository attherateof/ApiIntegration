<?php

/**
 * Copyright (c) MageStack
 *
 * @category  MageStack
 * @package   MageStack_ApiIntegration
 * @author    Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license   MIT
 * @link      https://github.com/yourusername/SampleModule
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Cache;

use InvalidArgumentException;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver;
use MageStack\ApiIntegration\Model\Cache\Endpoint\EndpointCacheKeyBuilder;
use MageStack\ApiIntegration\Model\Cache\Endpoint\EndpointConfigurationInputValidator;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegrationConfig;
use Magento\Framework\Exception\LocalizedException;

/**
 * Caches resolved endpoint configuration values;
 *
 * Class EndpointConfigurationCache
 *
 * @namespace MageStack\ApiIntegration\Model\Cache
 */
class EndpointConfigurationCache
{
    private const CACHE_TAG = ApiIntegrationConfig::CACHE_TAG . '_ENDPOINT_CONFIG';

    public function __construct(
        private readonly ConfigurationValueCache $configurationValueCache,
        private readonly EndpointConfigurationResolver $endpointConfigurationResolver,
        private readonly EndpointConfigurationInputValidator $inputValidator,
        private readonly EndpointCacheKeyBuilder $keyBuilder
    ) {
    }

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
        $this->inputValidator->validate($apiCode, $websiteCode, $endpointCode, $relativePath);

        $namespace = $this->keyBuilder->buildNamespace($apiCode, $websiteCode, $endpointCode);
        $property = $this->keyBuilder->normalizePath($relativePath);

        $cachedValue = $this->configurationValueCache->load(
            $this->keyBuilder->buildKey($namespace, $property)
        );

        if ($cachedValue['hit']) {
            return $cachedValue['value'];
        }

        $configuration = $this->resolveConfiguration($apiCode, $websiteCode, $endpointCode);

        if (!array_key_exists($property, $configuration)) {
            throw new InvalidArgumentException(
                sprintf(
                    'Configuration property "%s" does not exist for endpoint "%s/%s/%s".',
                    $relativePath,
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                )
            );
        }

        $this->store($namespace, $configuration);

        return $configuration[$property];
    }

    /**
     * Check whether an endpoint configuration value exists in cache.
     *
     * @throws InvalidArgumentException
     */
    public function isCached(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $relativePath
    ): bool {
        $this->inputValidator->validate($apiCode, $websiteCode, $endpointCode, $relativePath);

        $namespace = $this->keyBuilder->buildNamespace($apiCode, $websiteCode, $endpointCode);

        return $this->configurationValueCache->isCached(
            $this->keyBuilder->buildKey($namespace, $this->keyBuilder->normalizePath($relativePath))
        );
    }

    /**
     * @return array<string, mixed>
     * @throws InvalidArgumentException
     */
    private function resolveConfiguration(string $apiCode, string $websiteCode, string $endpointCode): array
    {
        return $this->endpointConfigurationResolver->resolve(
            $apiCode,
            $websiteCode,
            $endpointCode
        );
    }

    /**
     * @param array<string, mixed> $configuration
     */
    private function store(string $namespace, array $configuration): void
    {
        foreach ($configuration as $property => $value) {
            $this->configurationValueCache->save(
                $this->keyBuilder->buildKey($namespace, (string) $property),
                $value,
                [self::CACHE_TAG]
            );
        }
    }
}
