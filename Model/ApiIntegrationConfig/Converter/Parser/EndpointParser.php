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
 * Parses a single endpoint element by composing the section parsers;
 *
 * Class EndpointParser
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser
 */
class EndpointParser implements ParserInterface
{
    private const TAG_METHOD = 'method';
    private const TAG_PATH = 'path';
    private const TAG_ENABLED = 'enabled';
    private const TAG_TIMEOUT = 'timeout';
    private const TAG_CACHE = 'cache';
    private const TAG_RETRY = 'retry';
    private const TAG_IDEMPOTENCY = 'idempotency';
    private const TAG_LOG = 'log';
    private const TAG_REQUEST_BUILDER = 'request_builder';
    private const TAG_REQUEST_VALIDATOR = 'request_validator';
    private const TAG_RESPONSE_HANDLER = 'response_handler';
    private const TAG_RESPONSE_VALIDATOR = 'response_validator';

    public function __construct(
        private readonly NodeReader $nodeReader,
        private readonly CacheParser $cacheParser,
        private readonly RetryParser $retryParser,
        private readonly IdempotencyParser $idempotencyParser,
        private readonly LogParser $logParser
    ) {
    }

    public function parse(DOMElement $parent): array
    {
        return [
            self::TAG_METHOD => $this->nodeReader->getOptionalStringAttribute($parent, self::TAG_METHOD),
            self::TAG_PATH => $this->nodeReader->getOptionalStringAttribute($parent, self::TAG_PATH),
            self::TAG_ENABLED => $this->nodeReader->getOptionalBoolAttribute($parent, self::TAG_ENABLED),
            self::TAG_TIMEOUT => $this->nodeReader->getOptionalIntAttribute($parent, self::TAG_TIMEOUT),
            self::TAG_CACHE => $this->cacheParser->parse($parent),
            self::TAG_RETRY => $this->retryParser->parse($parent),
            self::TAG_IDEMPOTENCY => $this->idempotencyParser->parse($parent),
            self::TAG_LOG => $this->logParser->parse($parent),
            self::TAG_REQUEST_BUILDER => $this->nodeReader->getChildText($parent, self::TAG_REQUEST_BUILDER) ?: null,
            self::TAG_REQUEST_VALIDATOR => $this->nodeReader->getChildText(
                $parent,
                self::TAG_REQUEST_VALIDATOR
            ) ?: null,
            self::TAG_RESPONSE_HANDLER => $this->nodeReader->getChildText(
                $parent,
                self::TAG_RESPONSE_HANDLER
            ) ?: null,
            self::TAG_RESPONSE_VALIDATOR => $this->nodeReader->getChildText(
                $parent,
                self::TAG_RESPONSE_VALIDATOR
            ) ?: null,
        ];
    }
}
