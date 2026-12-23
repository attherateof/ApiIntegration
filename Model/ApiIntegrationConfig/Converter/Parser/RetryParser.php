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
 * Parses the retry element at website or endpoint level;
 *
 * Class RetryParser
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser
 */
class RetryParser implements ParserInterface
{
    private const TAG_RETRY = 'retry';
    private const TAG_ENABLED = 'enabled';
    private const TAG_MAX_ATTEMPTS = 'max_attempts';
    private const TAG_INITIAL_DELAY = 'initial_delay';
    private const TAG_BACKOFF_MULTIPLIER = 'backoff_multiplier';
    private const TAG_HTTP_CODE = 'http_code';
    private const TAG_HTTP_CODES = 'http_codes';

    public function __construct(private readonly NodeReader $nodeReader)
    {
    }

    public function parse(DOMElement $parent): array
    {
        $node = $this->nodeReader->getChild($parent, self::TAG_RETRY);
        if (!$node) {
            return [];
        }

        $httpCodes = [];
        foreach ($this->nodeReader->getChildren($node, self::TAG_HTTP_CODE) as $child) {
            $httpCodes[] = (int) trim($child->textContent);
        }

        return [
            self::TAG_ENABLED => $this->nodeReader->getOptionalBoolAttribute($node, self::TAG_ENABLED),
            self::TAG_MAX_ATTEMPTS => $this->nodeReader->getOptionalIntAttribute($node, self::TAG_MAX_ATTEMPTS),
            self::TAG_INITIAL_DELAY => $this->nodeReader->getOptionalIntAttribute($node, self::TAG_INITIAL_DELAY),
            self::TAG_BACKOFF_MULTIPLIER => $this->nodeReader->getOptionalFloatAttribute(
                $node,
                self::TAG_BACKOFF_MULTIPLIER
            ),
            self::TAG_HTTP_CODES => $httpCodes,
        ];
    }
}
