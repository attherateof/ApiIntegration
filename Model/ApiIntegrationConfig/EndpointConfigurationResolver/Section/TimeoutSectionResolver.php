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
 * Resolves the request timeout with endpoint, website and default inheritance;
 *
 * Class TimeoutSectionResolver
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\Section
 */
class TimeoutSectionResolver implements SectionResolverInterface
{
    private const DEFAULT_TIMEOUT = 30;

    public function __construct(private readonly ValueResolver $valueResolver)
    {
    }

    public function resolve(EndpointResolutionContext $context): array
    {
        return [
            'timeout' => $this->valueResolver->resolve(
                $context->getInheritedSources(),
                ['timeout'],
                self::DEFAULT_TIMEOUT
            ),
        ];
    }
}
