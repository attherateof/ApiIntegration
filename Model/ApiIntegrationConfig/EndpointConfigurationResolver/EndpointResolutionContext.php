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
 * Input data used to resolve an endpoint configuration;
 *
 * Class EndpointResolutionContext
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver
 */
class EndpointResolutionContext
{
    /**
     * @var string
     */
    private string $apiCode = '';

    /**
     * @var string
     */
    private string $websiteCode = '';

    /**
     * @var string
     */
    private string $endpointCode = '';

    /**
     * @var array
     */
    private array $websiteConfiguration = [];

    /**
     * @var array
     */
    private array $websiteEndpoint = [];

    /**
     * @var array
     */
    private array $defaultConfiguration = [];

    /**
     * @var array
     */
    private array $defaultEndpoint = [];

    /**
     * Get the API code
     *
     * @return string
     */
    public function getApiCode(): string
    {
        return $this->apiCode;
    }

    /**
     * Set the API code
     *
     * @param string $apiCode
     * @return $this
     */
    public function setApiCode(string $apiCode): self
    {
        $this->apiCode = $apiCode;

        return $this;
    }

    /**
     * Get the website code
     *
     * @return string
     */
    public function getWebsiteCode(): string
    {
        return $this->websiteCode;
    }

    /**
     * Set the website code
     *
     * @param string $websiteCode
     * @return $this
     */
    public function setWebsiteCode(string $websiteCode): self
    {
        $this->websiteCode = $websiteCode;

        return $this;
    }

    /**
     * Get the endpoint code
     *
     * @return string
     */
    public function getEndpointCode(): string
    {
        return $this->endpointCode;
    }

    /**
     * Set the endpoint code
     *
     * @param string $endpointCode
     * @return $this
     */
    public function setEndpointCode(string $endpointCode): self
    {
        $this->endpointCode = $endpointCode;

        return $this;
    }

    /**
     * Get the website configuration
     *
     * @return array
     */
    public function getWebsiteConfiguration(): array
    {
        return $this->websiteConfiguration;
    }

    /**
     * Set the website configuration
     *
     * @param array $websiteConfiguration
     * @return $this
     */
    public function setWebsiteConfiguration(array $websiteConfiguration): self
    {
        $this->websiteConfiguration = $websiteConfiguration;

        return $this;
    }

    /**
     * Get the website endpoint
     *
     * @return array
     */
    public function getWebsiteEndpoint(): array
    {
        return $this->websiteEndpoint;
    }

    /**
     * Set the website endpoint
     *
     * @param array $websiteEndpoint
     * @return $this
     */
    public function setWebsiteEndpoint(array $websiteEndpoint): self
    {
        $this->websiteEndpoint = $websiteEndpoint;

        return $this;
    }

    /**
     * Get the default configuration
     *
     * @return array
     */
    public function getDefaultConfiguration(): array
    {
        return $this->defaultConfiguration;
    }

    /**
     * Set the default configuration
     *
     * @param array $defaultConfiguration
     * @return $this
     */
    public function setDefaultConfiguration(array $defaultConfiguration): self
    {
        $this->defaultConfiguration = $defaultConfiguration;

        return $this;
    }

    /**
     * Get the default endpoint
     *
     * @return array
     */
    public function getDefaultEndpoint(): array
    {
        return $this->defaultEndpoint;
    }

    /**
     * Set the default endpoint
     *
     * @param array $defaultEndpoint
     * @return $this
     */
    public function setDefaultEndpoint(array $defaultEndpoint): self
    {
        $this->defaultEndpoint = $defaultEndpoint;

        return $this;
    }

    /**
     * Get endpoint-specific sources, highest priority first
     *
     * @return array<int, array<string, mixed>>
     */
    public function getEndpointSources(): array
    {
        return [$this->websiteEndpoint, $this->defaultEndpoint];
    }

    /**
     * Get sources inherited from website level, highest priority first
     *
     * @return array<int, array<string, mixed>>
     */
    public function getInheritedSources(): array
    {
        return [
            $this->websiteEndpoint,
            $this->websiteConfiguration,
            $this->defaultEndpoint,
            $this->defaultConfiguration,
        ];
    }
}
