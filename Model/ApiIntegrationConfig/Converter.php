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

namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig;

use DOMDocument;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser\WebsitesParser;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Xml\NodeReader;
use Magento\Framework\Config\ConverterInterface;

/**
 * Converts the api integration XML document into a config array by delegating to section parsers;
 *
 * Class Converter
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig
 */
class Converter implements ConverterInterface
{
    private const KEY_APIS = 'apis';
    private const TAG_API = 'api';
    private const TAG_WEBSITES = 'websites';

    public function __construct(
        private readonly NodeReader $nodeReader,
        private readonly WebsitesParser $websitesParser
    ) {
    }

    public function convert($source): array
    {
        $config = [self::KEY_APIS => []];

        if (!$source instanceof DOMDocument || !$source->documentElement) {
            return $config;
        }

        foreach ($this->nodeReader->getChildren($source->documentElement, self::TAG_API) as $api) {
            $config[self::KEY_APIS][$api->getAttribute('id')] = [
                self::TAG_WEBSITES => $this->websitesParser->parse($api),
            ];
        }

        return $config;
    }
}
