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
 * Parses the websites container of an api element;
 *
 * Class WebsitesParser
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser
 */
class WebsitesParser implements ParserInterface
{
    private const TAG_WEBSITES = 'websites';
    private const TAG_WEBSITE = 'website';

    public function __construct(
        private readonly NodeReader $nodeReader,
        private readonly WebsiteParser $websiteParser
    ) {
    }

    public function parse(DOMElement $parent): array
    {
        $container = $this->nodeReader->getChild($parent, self::TAG_WEBSITES);
        if (!$container) {
            return [];
        }

        $websites = [];
        foreach ($this->nodeReader->getChildren($container, self::TAG_WEBSITE) as $website) {
            $websites[$website->getAttribute('code')] = $this->websiteParser->parse($website);
        }

        return $websites;
    }
}
