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

namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser;

use DOMElement;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Xml\NodeReader;

/**
 * Parses the endpoints container of a website element;
 *
 * Class EndpointsParser
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser
 */
class EndpointsParser implements ParserInterface
{
    private const TAG_ENDPOINTS = 'endpoints';
    private const TAG_ENDPOINT = 'endpoint';

    public function __construct(
        private readonly NodeReader $nodeReader,
        private readonly EndpointParser $endpointParser
    ) {
    }

    public function parse(DOMElement $parent): array
    {
        $container = $this->nodeReader->getChild($parent, self::TAG_ENDPOINTS);
        if (!$container) {
            return [];
        }

        $endpoints = [];
        foreach ($this->nodeReader->getChildren($container, self::TAG_ENDPOINT) as $endpoint) {
            $endpoints[$endpoint->getAttribute('id')] = $this->endpointParser->parse($endpoint);
        }

        return $endpoints;
    }
}
