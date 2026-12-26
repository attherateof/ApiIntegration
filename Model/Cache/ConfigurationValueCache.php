<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Cache;

use JsonException;
use Magento\Framework\Cache\FrontendInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Stores JSON-encoded values in an injected Magento cache frontend.
 */
class ConfigurationValueCache
{
    public function __construct(
        private readonly FrontendInterface $cache
    ) {}

    /**
     * @return array{hit: bool, value: mixed}
     */
    public function load(string $cacheKey): array
    {
        $cachedValue = $this->cache->load($cacheKey);

        if ($cachedValue === false) {
            return ['hit' => false, 'value' => null];
        }

        try {
            return [
                'hit' => true,
                'value' => $this->decode($cachedValue)
            ];
        } catch (LocalizedException) {
            $this->cache->remove($cacheKey);

            return ['hit' => false, 'value' => null];
        }
    }

    public function isCached(string $cacheKey): bool
    {
        return $this->cache->load($cacheKey) !== false;
    }

    /**
     * @param array<int, string> $tags
     *
     * @throws LocalizedException
     */
    /**
     * @param array<int, string> $tags
     *
     * @throws LocalizedException
     */
    public function save(
        string $cacheKey,
        mixed $value,
        array $tags,
        ?int $lifeTime = null
    ): void {
        try {
            $encodedValue = json_encode($value, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new LocalizedException(
                __('Unable to encode API configuration cache value.'),
                $exception
            );
        }

        $this->cache->save($encodedValue, $cacheKey, $tags, $lifeTime);
    }

    /**
     * @throws LocalizedException
     */
    private function decode(string $value): mixed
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
}
