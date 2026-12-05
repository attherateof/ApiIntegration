<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license  MIT
 * @link     https://github.com/attherateof/MagentoDocker
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Api;

/**
 * Stores transient state used by resilience guards;
 *
 * Interface ResilienceStateStorageInterface
 *
 * @namespace MageStack\ApiIntegration\Api
 */
interface ResilienceStateStorageInterface
{
    /**
     * Retrieve a stored state record.
     *
     * @param string $key
     *
     * @return array<string, mixed>|null
     */
    public function get(string $key): ?array;

    /**
     * Store a state record for the specified duration.
     *
     * @param string $key
     * @param array $value
     * @param int $ttlSeconds
     *
     * @return void
     * @phpstan-param array<string, mixed> $value
     */
    public function set(string $key, array $value, int $ttlSeconds): void;

    /**
     * Remove a stored state record.
     *
     * @param string $key
     *
     * @return void
     */
    public function delete(string $key): void;

    /**
     * Increment a state counter and set its expiration.
     *
     * @param string $key
     * @param int    $ttlSeconds
     *
     * @return int
     */
    public function increment(string $key, int $ttlSeconds): int;
}
