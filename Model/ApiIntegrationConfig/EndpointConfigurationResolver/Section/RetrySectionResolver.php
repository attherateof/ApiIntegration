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
 * Resolves the retry settings with endpoint, website and default inheritance;
 *
 * Class RetrySectionResolver
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\Section
 */
class RetrySectionResolver implements SectionResolverInterface
{
    private const DEFAULT_ENABLED = false;
    private const DEFAULT_INITIAL_DELAY = 300;
    private const DEFAULT_BACKOFF_MULTIPLIER = 2.0;
    private const DEFAULT_MAX_ATTEMPTS = 3;
    private const DEFAULT_HTTP_CODES = [429, 500, 502, 503, 504];

    public function __construct(private readonly ValueResolver $valueResolver)
    {
    }

    public function resolve(EndpointResolutionContext $context): array
    {
        $sources = $context->getInheritedSources();

        return [
            'retry' => [
                'enabled' => $this->valueResolver->resolve($sources, ['retry', 'enabled'], self::DEFAULT_ENABLED),
                'initial_delay' => $this->valueResolver->resolve(
                    $sources,
                    ['retry', 'initial_delay'],
                    self::DEFAULT_INITIAL_DELAY
                ),
                'backoff_multiplier' => $this->valueResolver->resolve(
                    $sources,
                    ['retry', 'backoff_multiplier'],
                    self::DEFAULT_BACKOFF_MULTIPLIER
                ),
                'max_attempts' => $this->valueResolver->resolve(
                    $sources,
                    ['retry', 'max_attempts'],
                    self::DEFAULT_MAX_ATTEMPTS
                ),
                'http_codes' => $this->valueResolver->resolve(
                    $sources,
                    ['retry', 'http_codes'],
                    self::DEFAULT_HTTP_CODES
                ),
            ],
        ];
    }
}
