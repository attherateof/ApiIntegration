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

use InvalidArgumentException;

/**
 * Locates the api, website and endpoint nodes inside the configuration tree;
 *
 * Class ConfigurationLocator
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver
 */
class ConfigurationLocator
{
    /**
     * @throws InvalidArgumentException
     */
    public function getApi(array $configuration, string $apiCode): array
    {
        $apis = $configuration['apis'] ?? [];

        if (!isset($apis[$apiCode]) || !is_array($apis[$apiCode])) {
            throw new InvalidArgumentException(
                sprintf('API configuration "%s" does not exist.', $apiCode)
            );
        }

        return $apis[$apiCode];
    }

    public function getWebsite(array $apiConfiguration, string $websiteCode): array
    {
        $websites = $apiConfiguration['websites'] ?? [];

        return isset($websites[$websiteCode]) && is_array($websites[$websiteCode])
            ? $websites[$websiteCode]
            : [];
    }

    public function getEndpoint(array $websiteConfiguration, string $endpointCode): array
    {
        $endpoints = $websiteConfiguration['endpoints'] ?? [];

        return isset($endpoints[$endpointCode]) && is_array($endpoints[$endpointCode])
            ? $endpoints[$endpointCode]
            : [];
    }
}
