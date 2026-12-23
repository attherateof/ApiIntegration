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

namespace MageStack\ApiIntegration\Model\Cache\Key;

/**
 * Builds collision-free cache keys from a scope and ordered key parts;
 *
 * Class CacheKeyBuilder
 *
 * @namespace MageStack\ApiIntegration\Model\Cache\Key
 */
class CacheKeyBuilder
{
    /**
     * Parts are hashed with a separator that identifiers cannot contain, so ("a_b", "c") and
     * ("a", "b_c") produce different keys. Case is preserved because lookups are case-sensitive.
     */
    public function build(string $scope, string ...$parts): string
    {
        return $scope . '_' . substr(hash('sha256', implode("\0", $parts)), 0, 32);
    }
}
