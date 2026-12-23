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
 * Parses the circuit breaker element at website level;
 *
 * Class CircuitBreakerParser
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser
 */
class CircuitBreakerParser implements ParserInterface
{
    private const TAG_CIRCUIT_BREAKER = 'circuit_breaker';
    private const TAG_ENABLED = 'enabled';
    private const TAG_FAILURE_THRESHOLD = 'failure_threshold';
    private const TAG_FAILURE_WINDOW_SECONDS = 'failure_window_seconds';
    private const TAG_OPEN_SECONDS = 'open_seconds';
    private const TAG_FAILURE_STATUS_FROM = 'failure_status_from';

    public function __construct(private readonly NodeReader $nodeReader)
    {
    }

    public function parse(DOMElement $parent): array
    {
        $node = $this->nodeReader->getChild($parent, self::TAG_CIRCUIT_BREAKER);
        if (!$node) {
            return [];
        }

        return array_filter([
            self::TAG_ENABLED => $this->nodeReader->getOptionalBoolAttribute($node, self::TAG_ENABLED),
            self::TAG_FAILURE_THRESHOLD => $this->nodeReader->getOptionalIntAttribute(
                $node,
                self::TAG_FAILURE_THRESHOLD
            ),
            self::TAG_FAILURE_WINDOW_SECONDS => $this->nodeReader->getOptionalIntAttribute(
                $node,
                self::TAG_FAILURE_WINDOW_SECONDS
            ),
            self::TAG_OPEN_SECONDS => $this->nodeReader->getOptionalIntAttribute($node, self::TAG_OPEN_SECONDS),
            self::TAG_FAILURE_STATUS_FROM => $this->nodeReader->getOptionalIntAttribute(
                $node,
                self::TAG_FAILURE_STATUS_FROM
            ),
        ], static fn(mixed $value): bool => $value !== null);
    }
}
