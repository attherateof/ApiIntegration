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
 * Resolves which parts of the request and response are logged for an endpoint;
 *
 * Class LogSectionResolver
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\Section
 */
class LogSectionResolver implements SectionResolverInterface
{
    private const DEFAULT_LOG_FLAG = false;

    private const LOG_FIELDS = [
        'request' => ['payload', 'headers', 'url', 'query'],
        'response' => ['headers', 'raw'],
    ];

    public function __construct(private readonly ValueResolver $valueResolver)
    {
    }

    /**
     * Log settings are endpoint-specific, so only endpoint sources are consulted.
     */
    public function resolve(EndpointResolutionContext $context): array
    {
        $sources = $context->getEndpointSources();
        $log = [];

        foreach (self::LOG_FIELDS as $section => $fields) {
            foreach ($fields as $field) {
                $log[$section][$field] = (bool) $this->valueResolver->resolve(
                    $sources,
                    ['log', $section, $field],
                    self::DEFAULT_LOG_FLAG
                );
            }
        }

        return ['log' => $log];
    }
}
