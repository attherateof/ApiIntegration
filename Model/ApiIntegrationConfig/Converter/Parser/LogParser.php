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
 * Parses the endpoint logging configuration for request and response sections;
 *
 * Class LogParser
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser
 */
class LogParser implements ParserInterface
{
    private const TAG_LOG = 'log';
    private const TAG_REQUEST = 'request';
    private const TAG_RESPONSE = 'response';
    private const TAG_PAYLOAD = 'payload';
    private const TAG_HEADERS = 'headers';
    private const TAG_URL = 'url';
    private const TAG_QUERY = 'query';
    private const TAG_RAW = 'raw';

    public function __construct(private readonly NodeReader $nodeReader)
    {
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public function parse(DOMElement $parent): array
    {
        $node = $this->nodeReader->getChild($parent, self::TAG_LOG);

        return [
            self::TAG_REQUEST => $this->parseSection(
                self::TAG_REQUEST,
                [self::TAG_PAYLOAD, self::TAG_HEADERS, self::TAG_URL, self::TAG_QUERY],
                $node
            ),
            self::TAG_RESPONSE => $this->parseSection(
                self::TAG_RESPONSE,
                [self::TAG_HEADERS, self::TAG_RAW],
                $node
            ),
        ];
    }

    /**
     * @param array<int, string> $fields
     * @return array<string, bool>
     */
    private function parseSection(string $section, array $fields, ?DOMElement $log): array
    {
        $configuration = array_fill_keys($fields, false);

        $node = $log ? $this->nodeReader->getChild($log, $section) : null;
        if (!$node) {
            return $configuration;
        }

        foreach ($fields as $field) {
            $value = $this->nodeReader->getChildText($node, $field);
            $configuration[$field] = $value !== '' && filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        return $configuration;
    }
}
