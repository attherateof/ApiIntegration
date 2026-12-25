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
 * Resolves and validates the endpoint enabled flag, HTTP method and path;
 *
 * Class EndpointDefinitionResolver
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver
 */
class EndpointDefinitionResolver
{
    private const DEFAULT_ENDPOINT_ENABLED = true;

    public function __construct(private readonly ValueResolver $valueResolver)
    {
    }

    /**
     * @return array{enabled: mixed, method: string, path: string}
     * @throws InvalidArgumentException
     */
    public function resolve(EndpointResolutionContext $context): array
    {
        $sources = $context->getEndpointSources();

        $method = $this->valueResolver->resolve($sources, ['method']);
        $path = $this->valueResolver->resolve($sources, ['path']);

        if (!is_string($method) || $method === '') {
            throw new InvalidArgumentException(
                sprintf('HTTP method is not configured for endpoint "%s".', $context->getEndpointCode())
            );
        }

        if (!is_string($path) || $path === '') {
            throw new InvalidArgumentException(
                sprintf('Endpoint path is not configured for endpoint "%s".', $context->getEndpointCode())
            );
        }

        return [
            'enabled' => $this->valueResolver->resolve($sources, ['enabled'], self::DEFAULT_ENDPOINT_ENABLED),
            'method' => $method,
            'url' => $path,
        ];
    }
}
