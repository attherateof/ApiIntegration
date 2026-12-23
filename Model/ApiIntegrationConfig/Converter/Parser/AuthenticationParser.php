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
 * Parses the authentication element and its configuration fields;
 *
 * Class AuthenticationParser
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser
 */
class AuthenticationParser implements ParserInterface
{
    private const TAG_AUTHENTICATION = 'authentication';
    private const TAG_CONFIGURATION = 'configuration';
    private const TAG_FIELD = 'field';
    private const TAG_TYPE = 'type';
    private const TAG_AUTH_CONTROLLER = 'controller';
    private const TAG_AUTH_LOCATION = 'location';
    private const TAG_AUTH_KEY = 'key';
    private const TAG_AUTH_PREFIX = 'prefix';
    private const TAG_LABEL = 'label';
    private const TAG_ENCRYPTED = 'encrypted';
    private const TAG_CLASS = 'class';
    private const TAG_VALUE = 'value';

    public function __construct(private readonly NodeReader $nodeReader)
    {
    }

    public function parse(DOMElement $parent): array
    {
        $node = $this->nodeReader->getChild($parent, self::TAG_AUTHENTICATION);
        if (!$node) {
            return [];
        }

        return [
            self::TAG_TYPE => $this->nodeReader->getChildText($node, self::TAG_TYPE) ?: null,
            self::TAG_AUTH_CONTROLLER => $this->nodeReader->getChildText($node, self::TAG_AUTH_CONTROLLER) ?: null,
            self::TAG_AUTH_LOCATION => $this->nodeReader->getChildText($node, self::TAG_AUTH_LOCATION) ?: null,
            self::TAG_AUTH_KEY => $this->nodeReader->getChildText($node, self::TAG_AUTH_KEY) ?: null,
            self::TAG_AUTH_PREFIX => $this->nodeReader->getChildText($node, self::TAG_AUTH_PREFIX) ?: null,
            self::TAG_CONFIGURATION => $this->parseConfiguration($node),
        ];
    }

    private function parseConfiguration(DOMElement $authentication): array
    {
        $configurationNode = $this->nodeReader->getChild($authentication, self::TAG_CONFIGURATION);
        if (!$configurationNode) {
            return [];
        }

        $configuration = [];
        foreach ($this->nodeReader->getChildren($configurationNode, self::TAG_FIELD) as $field) {
            $name = $field->getAttribute('name');
            if ($name === '') {
                continue;
            }

            $configuration[$name] = [
                self::TAG_LABEL => $this->nodeReader->getOptionalStringAttribute($field, self::TAG_LABEL),
                self::TAG_TYPE => $this->nodeReader->getOptionalStringAttribute($field, self::TAG_TYPE),
                self::TAG_ENCRYPTED => $this->nodeReader->getOptionalBoolAttribute($field, self::TAG_ENCRYPTED),
                self::TAG_CLASS => $this->nodeReader->getOptionalStringAttribute($field, self::TAG_CLASS),
                self::TAG_VALUE => $this->nodeReader->getOptionalStringAttribute($field, self::TAG_VALUE),
            ];
        }

        return $configuration;
    }
}
