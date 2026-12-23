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

namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig;

use InvalidArgumentException;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\ConfigurationFlattener;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\ConfigurationLocator;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\EndpointDefinitionResolver;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\EndpointResolutionContext;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\EndpointResolutionContextFactory;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\Section\SectionResolverInterface;

/**
 * Resolves endpoint configuration inheritance and defaults by orchestrating focused resolvers;
 *
 * Class EndpointConfigurationResolver
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig
 */
class EndpointConfigurationResolver
{
    private const DEFAULT_WEBSITE_CODE = 'default';

    /**
     * @param EndpointResolutionContextFactory $contextFactory
     * @param ConfigProvider $configProvider
     * @param ConfigurationLocator $locator
     * @param EndpointDefinitionResolver $definitionResolver
     * @param ConfigurationFlattener $flattener
     * @param array<int|string, SectionResolverInterface> $sectionResolvers
     * @throws InvalidArgumentException
     */
    public function __construct(
        private readonly EndpointResolutionContextFactory $contextFactory,
        private readonly ConfigProvider $configProvider,
        private readonly ConfigurationLocator $locator,
        private readonly EndpointDefinitionResolver $definitionResolver,
        private readonly ConfigurationFlattener $flattener,
        private readonly array $sectionResolvers = []
    ) {
        foreach ($sectionResolvers as $sectionResolver) {
            if (!$sectionResolver instanceof SectionResolverInterface) {
                throw new InvalidArgumentException(
                    sprintf('Section resolver must implement %s.', SectionResolverInterface::class)
                );
            }
        }
    }

    /**
     * Get the flat configuration of an endpoint for a website
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $endpointCode
     * @return array<string, mixed>
     * @throws InvalidArgumentException
     */
    public function resolve(string $apiCode, string $websiteCode, string $endpointCode): array
    {
        $context = $this->createContext($apiCode, $websiteCode, $endpointCode);
        $sections = [$this->definitionResolver->resolve($context)];

        foreach ($this->sectionResolvers as $sectionResolver) {
            $sections[] = $sectionResolver->resolve($context);
        }

        return $this->flattener->flatten(array_merge(...$sections));
    }

    /**
     * Create a populated resolution context
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $endpointCode
     * @return EndpointResolutionContext
     * @throws InvalidArgumentException
     */
    private function createContext(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): EndpointResolutionContext {
        $api = $this->locator->getApi($this->configProvider->resolve(), $apiCode);
        $website = $this->locator->getWebsite($api, $websiteCode);
        $default = $this->locator->getWebsite($api, self::DEFAULT_WEBSITE_CODE);

        return $this->contextFactory->create()
            ->setApiCode($apiCode)
            ->setWebsiteCode($websiteCode)
            ->setEndpointCode($endpointCode)
            ->setWebsiteConfiguration($website)
            ->setWebsiteEndpoint($this->locator->getEndpoint($website, $endpointCode))
            ->setDefaultConfiguration($default)
            ->setDefaultEndpoint($this->locator->getEndpoint($default, $endpointCode));
    }
}
