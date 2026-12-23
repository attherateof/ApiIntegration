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

/**
 * Contract for parsers that turn one XML element into a config array;
 *
 * Class ParserInterface
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser
 */
interface ParserInterface
{
    /**
     * @param DOMElement $parent
     * @return array<string, mixed>
     */
    public function parse(DOMElement $parent): array;
}
