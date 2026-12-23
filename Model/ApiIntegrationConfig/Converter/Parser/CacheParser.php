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
 * Parses the cache element at website or endpoint level;
 *
 * Class CacheParser
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser
 */
class CacheParser implements ParserInterface
{
    private const TAG_CACHE = 'cache';
    private const TAG_ENABLED = 'enabled';
    private const TAG_TTL = 'ttl';

    public function __construct(private readonly NodeReader $nodeReader)
    {
    }

    public function parse(DOMElement $parent): array
    {
        $node = $this->nodeReader->getChild($parent, self::TAG_CACHE);
        if (!$node) {
            return [];
        }

        return [
            self::TAG_ENABLED => $this->nodeReader->getOptionalBoolAttribute($node, self::TAG_ENABLED),
            self::TAG_TTL => $this->nodeReader->getOptionalIntAttribute($node, self::TAG_TTL),
        ];
    }
}
