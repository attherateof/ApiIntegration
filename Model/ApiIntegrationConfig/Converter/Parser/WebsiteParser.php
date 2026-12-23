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
 * Parses a single website element by composing the section parsers;
 *
 * Class WebsiteParser
 *
 * @namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter\Parser
 */
class WebsiteParser implements ParserInterface
{
    private const TAG_TITLE = 'title';
    private const TAG_ENABLED = 'enabled';
    private const TAG_TIMEOUT = 'timeout';
    private const TAG_ENVIRONMENTS = 'environments';
    private const TAG_AUTHENTICATION = 'authentication';
    private const TAG_RETRY = 'retry';
    private const TAG_CACHE = 'cache';
    private const TAG_IDEMPOTENCY = 'idempotency';
    private const TAG_CIRCUIT_BREAKER = 'circuit_breaker';
    private const TAG_RATE_LIMIT = 'rate_limit';
    private const TAG_ENDPOINTS = 'endpoints';

    public function __construct(
        private readonly NodeReader $nodeReader,
        private readonly EnvironmentsParser $environmentsParser,
        private readonly AuthenticationParser $authenticationParser,
        private readonly RetryParser $retryParser,
        private readonly CacheParser $cacheParser,
        private readonly IdempotencyParser $idempotencyParser,
        private readonly CircuitBreakerParser $circuitBreakerParser,
        private readonly RateLimitParser $rateLimitParser,
        private readonly EndpointsParser $endpointsParser
    ) {
    }

    public function parse(DOMElement $parent): array
    {
        $title = $this->nodeReader->getChildText($parent, self::TAG_TITLE);
        $enabled = $this->nodeReader->getChildText($parent, self::TAG_ENABLED);
        $timeout = $this->nodeReader->getChildText($parent, self::TAG_TIMEOUT);

        return [
            self::TAG_TITLE => $title !== '' ? $title : null,
            self::TAG_ENABLED => $enabled !== '' ? filter_var($enabled, FILTER_VALIDATE_BOOLEAN) : null,
            self::TAG_ENVIRONMENTS => $this->environmentsParser->parse($parent),
            self::TAG_AUTHENTICATION => $this->authenticationParser->parse($parent),
            self::TAG_TIMEOUT => $timeout !== '' ? (int) $timeout : null,
            self::TAG_RETRY => $this->retryParser->parse($parent),
            self::TAG_CACHE => $this->cacheParser->parse($parent),
            self::TAG_IDEMPOTENCY => $this->idempotencyParser->parse($parent),
            self::TAG_CIRCUIT_BREAKER => $this->circuitBreakerParser->parse($parent),
            self::TAG_RATE_LIMIT => $this->rateLimitParser->parse($parent),
            self::TAG_ENDPOINTS => $this->endpointsParser->parse($parent),
        ];
    }
}
