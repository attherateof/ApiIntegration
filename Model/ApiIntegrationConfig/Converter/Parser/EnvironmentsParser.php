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
 * Parses the environments container of a website element;
 *
 * Class EnvironmentsParser
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser
 */
class EnvironmentsParser implements ParserInterface
{
    private const TAG_ENVIRONMENTS = 'environments';
    private const TAG_ENVIRONMENT = 'environment';
    private const TAG_BASE_URL = 'base_url';

    public function __construct(private readonly NodeReader $nodeReader)
    {
    }

    public function parse(DOMElement $parent): array
    {
        $container = $this->nodeReader->getChild($parent, self::TAG_ENVIRONMENTS);
        if (!$container) {
            return [];
        }

        $environments = [];
        foreach ($this->nodeReader->getChildren($container, self::TAG_ENVIRONMENT) as $environment) {
            $environments[$environment->getAttribute('id')] = [
                self::TAG_BASE_URL => $this->nodeReader->getChildText($environment, self::TAG_BASE_URL),
            ];
        }

        return $environments;
    }
}
