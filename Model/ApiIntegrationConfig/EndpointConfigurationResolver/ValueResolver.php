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

namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver;

/**
 * Resolves the first non-null value at a path across ordered configuration sources;
 *
 * Class ValueResolver
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver
 */
class ValueResolver
{
    /**
     * Explicit false, zero and empty string values are preserved.
     *
     * @param array<int, array<string, mixed>> $sources Ordered by priority.
     * @param array<int, string> $path Keys to follow inside each source.
     */
    public function resolve(array $sources, array $path, mixed $default = null): mixed
    {
        foreach ($sources as $source) {
            $value = $source;

            foreach ($path as $key) {
                if (!is_array($value) || !array_key_exists($key, $value)) {
                    continue 2;
                }

                $value = $value[$key];
            }

            if ($value !== null) {
                return $value;
            }
        }

        return $default;
    }
}
