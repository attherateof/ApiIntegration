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

/**
 * Contract for resolvers that contribute one section to the endpoint configuration;
 *
 * Class SectionResolverInterface
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\EndpointConfigurationResolver\Section
 */
interface SectionResolverInterface
{
    /**
     * @return array<string, mixed>
     */
    public function resolve(EndpointResolutionContext $context): array;
}
