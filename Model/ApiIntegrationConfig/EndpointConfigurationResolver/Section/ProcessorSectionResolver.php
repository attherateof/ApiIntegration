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
 * Resolves the endpoint-specific request and response processor classes;
 *
 * Class ProcessorSectionResolver
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\Section
 */
class ProcessorSectionResolver implements SectionResolverInterface
{
    private const PROCESSOR_KEYS = [
        'request_builder',
        'request_validator',
        'response_handler',
        'response_validator',
    ];

    public function __construct(private readonly ValueResolver $valueResolver)
    {
    }

    public function resolve(EndpointResolutionContext $context): array
    {
        $sources = $context->getEndpointSources();
        $processors = [];

        foreach (self::PROCESSOR_KEYS as $key) {
            $processors[$key] = $this->valueResolver->resolve($sources, [$key]);
        }

        return $processors;
    }
}
