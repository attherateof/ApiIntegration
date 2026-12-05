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

namespace MageStack\ApiIntegration\Api;

interface EndpointConfigurationCacheInterface
{
    public function get(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $relativePath
    ): mixed;

    public function isCached(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $relativePath
    ): bool;
}
