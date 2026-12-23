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

namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\Section;

use MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\EndpointResolutionContext;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\ValueResolver;

/**
 * Resolves the response cache settings and cache key prefix;
 *
 * Class CacheSectionResolver
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\Section
 */
class CacheSectionResolver implements SectionResolverInterface
{
    private const DEFAULT_CACHE_ENABLED = false;
    private const DEFAULT_CACHE_TTL = 3600;

    public function __construct(private readonly ValueResolver $valueResolver)
    {
    }

    public function resolve(EndpointResolutionContext $context): array
    {
        $sources = $context->getInheritedSources();

        return [
            'cache' => [
                'enabled' => $this->valueResolver->resolve($sources, ['cache', 'enabled'], self::DEFAULT_CACHE_ENABLED),
                'ttl' => $this->valueResolver->resolve($sources, ['cache', 'ttl'], self::DEFAULT_CACHE_TTL),
                'key_prefix' => $this->getKeyPrefix($context),
            ],
        ];
    }

    private function getKeyPrefix(EndpointResolutionContext $context): string
    {
        return strtolower(
            implode('_', [$context->getApiCode(), $context->getWebsiteCode(), $context->getEndpointCode()])
        );
    }
}
