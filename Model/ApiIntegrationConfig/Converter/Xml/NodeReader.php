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

namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Xml;


use DOMElement;

/**
 * Reads direct children and typed attributes from DOM elements;
 *
 * Class NodeReader
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Xml
 */
class NodeReader
{
    public function getChild(DOMElement $parent, string $tagName): ?DOMElement
    {
        foreach ($this->getChildren($parent, $tagName) as $child) {
            return $child;
        }

        return null;
    }

    /**
     * @return DOMElement[]
     */
    public function getChildren(DOMElement $parent, string $tagName): array
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->tagName === $tagName) {
                $children[] = $child;
            }
        }

        return $children;
    }

    public function getChildText(DOMElement $parent, string $tagName): string
    {
        $node = $this->getChild($parent, $tagName);

        return $node ? trim($node->textContent) : '';
    }

    public function getOptionalStringAttribute(DOMElement $node, string $attribute): ?string
    {
        return $node->hasAttribute($attribute) ? $node->getAttribute($attribute) : null;
    }

    public function getOptionalBoolAttribute(DOMElement $node, string $attribute): ?bool
    {
        if (!$node->hasAttribute($attribute)) {
            return null;
        }

        return in_array(strtolower(trim($node->getAttribute($attribute))), ['true', '1', 'yes'], true);
    }

    public function getOptionalIntAttribute(DOMElement $node, string $attribute): ?int
    {
        return $node->hasAttribute($attribute) ? (int) $node->getAttribute($attribute) : null;
    }

    public function getOptionalFloatAttribute(DOMElement $node, string $attribute): ?float
    {
        return $node->hasAttribute($attribute) ? (float) $node->getAttribute($attribute) : null;
    }
}
