<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Cache;

use InvalidArgumentException;
use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Model\Cache\Key\CacheKeyBuilder;
use MageStack\ApiIntegration\Model\Cache\Key\IdentifierValidator;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegrationAuth;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegrationConfig;

class ApiConfigCache
{
    private const CONFIG_CACHE_TAG = ApiIntegrationConfig::CACHE_TAG . '_API_CONFIG';
    private const AUTH_CACHE_TAG = ApiIntegrationAuth::CACHE_TAG . '_AUTH_CONFIG';

    public function __construct(
        private readonly ConfigurationValueCache $configurationCache,
        private readonly ConfigurationValueCache $authValueCache,
        private readonly CacheKeyBuilder $cacheKeyBuilder,
        private readonly IdentifierValidator $identifierValidator
    ) {
    }

    /**
     * Retrieve a value from cache or resolve and store it.
     *
     * @throws InvalidArgumentException
     * @throws LocalizedException
     */
    public function get(
        string $apiCode,
        string $websiteCode,
        string $configurationCode,
        callable $resolver,
        ?string $endpointCode = null,
        bool $authValue = false
    ): mixed {
        $identifiers = [
            'API code' => $apiCode,
            'Website code' => $websiteCode,
        ];

        if ($endpointCode !== null) {
            $identifiers['Endpoint code'] = $endpointCode;
        }

        $this->identifierValidator->assertValid($identifiers);

        $cacheKey = $this->cacheKeyBuilder->build(
            'api_config',
            $apiCode,
            $websiteCode,
            $configurationCode
        );

        $cache = $authValue
            ? $this->authValueCache
            : $this->configurationCache;

        $cacheTag = $authValue
            ? self::AUTH_CACHE_TAG
            : self::CONFIG_CACHE_TAG;

        $cachedValue = $cache->load($cacheKey);

        if ($cachedValue['hit']) {
            return $cachedValue['value'];
        }

        $value = $resolver();

        $cache->save($cacheKey, $value, [$cacheTag]);

        return $value;
    }
}
