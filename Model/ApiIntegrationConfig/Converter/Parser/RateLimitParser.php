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
 * Parses the rate limit element at website level;
 *
 * Class RateLimitParser
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser
 */
class RateLimitParser implements ParserInterface
{
    private const TAG_RATE_LIMIT = 'rate_limit';
    private const TAG_ENABLED = 'enabled';
    private const TAG_REQUESTS = 'requests';
    private const TAG_PERIOD_SECONDS = 'period_seconds';
    private const TAG_HONOR_RETRY_AFTER = 'honor_retry_after';
    private const TAG_MAX_BLOCK_SECONDS = 'max_block_seconds';

    public function __construct(private readonly NodeReader $nodeReader)
    {
    }

    public function parse(DOMElement $parent): array
    {
        $node = $this->nodeReader->getChild($parent, self::TAG_RATE_LIMIT);
        if (!$node) {
            return [];
        }

        return array_filter([
            self::TAG_ENABLED => $this->nodeReader->getOptionalBoolAttribute($node, self::TAG_ENABLED),
            self::TAG_REQUESTS => $this->nodeReader->getOptionalIntAttribute($node, self::TAG_REQUESTS),
            self::TAG_PERIOD_SECONDS => $this->nodeReader->getOptionalIntAttribute($node, self::TAG_PERIOD_SECONDS),
            self::TAG_HONOR_RETRY_AFTER => $this->nodeReader->getOptionalBoolAttribute(
                $node,
                self::TAG_HONOR_RETRY_AFTER
            ),
            self::TAG_MAX_BLOCK_SECONDS => $this->nodeReader->getOptionalIntAttribute(
                $node,
                self::TAG_MAX_BLOCK_SECONDS
            ),
        ], static fn(mixed $value): bool => $value !== null);
    }
}
