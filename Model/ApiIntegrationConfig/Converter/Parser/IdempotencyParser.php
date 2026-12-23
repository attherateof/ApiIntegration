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
 * Parses the idempotency element at website or endpoint level;
 *
 * Class IdempotencyParser
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser
 */
class IdempotencyParser implements ParserInterface
{
    private const TAG_IDEMPOTENCY = 'idempotency';
    private const TAG_ENABLED = 'enabled';
    private const TAG_HEADER = 'header';
    private const TAG_METHODS = 'methods';

    public function __construct(private readonly NodeReader $nodeReader)
    {
    }

    public function parse(DOMElement $parent): array
    {
        $node = $this->nodeReader->getChild($parent, self::TAG_IDEMPOTENCY);
        if (!$node) {
            return [];
        }

        $configuration = [
            self::TAG_ENABLED => $this->nodeReader->getOptionalBoolAttribute($node, self::TAG_ENABLED),
            self::TAG_HEADER => $this->nodeReader->getOptionalStringAttribute($node, self::TAG_HEADER),
        ];

        $methods = $this->nodeReader->getOptionalStringAttribute($node, self::TAG_METHODS);
        if ($methods !== null) {
            $methodList = preg_split('/\s+/', trim($methods)) ?: [];
            $configuration[self::TAG_METHODS] = array_values(
                array_filter($methodList, static fn(string $method): bool => $method !== '')
            );
        }

        return array_filter($configuration, static fn(mixed $value): bool => $value !== null);
    }
}
