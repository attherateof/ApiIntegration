<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Cache\Resilience;

use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegrationResilience;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

class StateStorage
{
    private const ID_PREFIX = 'MAGESTACK_API_RESILIENCE_';
    private const CACHE_TAG = 'MAGESTACK_API_RESILIENCE';
    private const LOCK_PREFIX = 'magestack_resilience_';
    private const LOCK_TIMEOUT = 10;

    public function __construct(
        private readonly ApiIntegrationResilience $cache,
        private readonly SerializerInterface $serializer,
        private readonly LockManagerInterface $lockManager,
        private readonly LoggerInterface $logger
    ) {
    }

    public function get(string $key): ?array
    {
        $raw = $this->cache->load($this->resolveId($key));

        if (!is_string($raw) || $raw === '') {
            return null;
        }

        try {
            $value = $this->serializer->unserialize($raw);
        } catch (\InvalidArgumentException $exception) {
            $this->logger->warning(
                '[MageStack][ApiIntegration][Resilience] Invalid state entry',
                [
                    'key' => hash('sha256', $key),
                    'exception' => $exception->getMessage(),
                ]
            );

            return null;
        }

        return is_array($value) ? $value : null;
    }

    public function set(
        string $key,
        array $value,
        int $ttlSeconds
    ): void {
        $this->cache->save(
            $this->serializer->serialize($value),
            $this->resolveId($key),
            [self::CACHE_TAG],
            max(1, $ttlSeconds)
        );
    }

    public function delete(string $key): void
    {
        $this->cache->remove($this->resolveId($key));
    }

    public function increment(
        string $key,
        int $ttlSeconds
    ): int {
        return $this->synchronized(
            $key,
            function () use ($key, $ttlSeconds): int {
                $count = (int) ($this->get($key)['count'] ?? 0);
                $count++;

                $this->set(
                    $key,
                    ['count' => $count],
                    $ttlSeconds
                );

                return $count;
            }
        );
    }

    public function synchronized(
        string $key,
        callable $callback
    ): mixed {
        $lockName = self::LOCK_PREFIX . hash('sha256', $key);

        if (!$this->lockManager->lock(
            $lockName,
            self::LOCK_TIMEOUT
        )) {
            throw new RuntimeException(
                'Unable to acquire MageStack resilience lock.'
            );
        }

        try {
            return $callback();
        } finally {
            $this->lockManager->unlock($lockName);
        }
    }

    private function resolveId(string $key): string
    {
        return self::ID_PREFIX . hash('sha1', $key);
    }
}
