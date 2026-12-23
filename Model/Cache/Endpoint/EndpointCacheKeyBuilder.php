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

namespace MageStack\ApiIntegration\Model\Cache\Endpoint;

/**
 * Builds collision-free cache keys for resolved endpoint configuration values;
 *
 * Class EndpointCacheKeyBuilder
 *
 * @namespace MageStack\ApiIntegration\Model\Cache\Endpoint
 */
class EndpointCacheKeyBuilder
{
    /**
     * The identifiers are hashed together because identifiers may contain underscores,
     * so joining them with an underscore is ambiguous ("a_b" + "c" vs "a" + "b_c").
     * Case is preserved because configuration lookups are case-sensitive.
     */
    public function buildNamespace(string $apiCode, string $websiteCode, string $endpointCode): string
    {
        return substr(hash('sha256', implode("\0", [$apiCode, $websiteCode, $endpointCode])), 0, 32);
    }

    /**
     * Converts a dotted path ("log.request.payload") into the flattened property name.
     */
    public function normalizePath(string $relativePath): string
    {
        return str_replace('.', '_', $relativePath);
    }

    public function buildKey(string $namespace, string $property): string
    {
        return $namespace . '_' . $property;
    }
}
