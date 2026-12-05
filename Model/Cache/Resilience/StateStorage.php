<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   Amit Biswas
 * @license  MIT
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Cache\Resilience;

use MageStack\ApiIntegration\Api\ResilienceStateStorageInterface;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegration;
use Magento\Framework\Serialize\SerializerInterface;
use Psr\Log\LoggerInterface;

/**
 * Keeps resilience state in the Magento cache; counters are not atomic;
 *
 * Class CacheStateStorage
 *
 * Counters can under-count when requests run concurrently. Replace this
 * implementation through a di.xml preference (for example with one that uses
 * Redis INCR) when strict rate limits are required.
 *
 * @namespace MageStack\ApiIntegration\Model\Api\Resilience
 */
class StateStorage implements ResilienceStateStorageInterface
{
    private const ID_PREFIX = 'MAGESTACK_API_RESILIENCE_';
    private const CACHE_TAG = 'MAGESTACK_API_RESILIENCE';

    public function __construct(
        private readonly ApiIntegration $cache,
        private readonly SerializerInterface $serializer,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * @inheritdoc
     */
    public function get(string $key): ?array
    {
        $raw = $this->cache->load($this->resolveId($key));

        if (!is_string($raw) || $raw === '') {
            return null;
        }

        try {
            $value = $this->serializer->unserialize($raw);
        } catch (\InvalidArgumentException $e) {
            $this->logger->warning(
                '[MageStack][ApiIntegration][Resilience] Discarding unreadable state entry',
                [
                    'error_message' => $e->getMessage(),
                    'stack_trace'   => $e->getTraceAsString(),
                ]
            );

            return null;
        }

        return is_array($value) ? $value : null;
    }

    /**
     * @inheritdoc
     */
    public function set(string $key, array $value, int $ttlSeconds): void
    {
        $this->cache->save(
            $this->serializer->serialize($value),
            $this->resolveId($key),
            [self::CACHE_TAG],
            max(1, $ttlSeconds)
        );
    }

    /**
     * @inheritdoc
     */
    public function delete(string $key): void
    {
        $this->cache->remove($this->resolveId($key));
    }

    /**
     * @inheritdoc
     */
    public function increment(string $key, int $ttlSeconds): int
    {
        $count = (int)($this->get($key)['count'] ?? 0) + 1;

        $this->set($key, ['count' => $count], $ttlSeconds);

        return $count;
    }

    /**
     * Build a cache id; Magento cache ids only allow letters, digits and underscores.
     *
     * @param string $key
     *
     * @return string
     */
    private function resolveId(string $key): string
    {
        return self::ID_PREFIX . hash('sha1', $key);
    }
}
