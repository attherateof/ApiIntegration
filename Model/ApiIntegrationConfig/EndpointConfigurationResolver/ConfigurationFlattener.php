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
 * Flattens nested configuration arrays into underscore-joined keys;
 *
 * Class ConfigurationFlattener
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver
 */
class ConfigurationFlattener
{
    /**
     * Example: ['retry' => ['enabled' => true]] becomes ['retry_enabled' => true].
     *
     * @return array<string, mixed>
     */
    public function flatten(array $configuration, string $parentPath = ''): array
    {
        $result = [];

        foreach ($configuration as $key => $value) {
            $currentPath = $parentPath === '' ? (string) $key : $parentPath . '_' . $key;

            if (is_array($value) && !array_is_list($value)) {
                $result += $this->flatten($value, $currentPath);
                continue;
            }

            $result[$currentPath] = $value;
        }

        return $result;
    }
}
