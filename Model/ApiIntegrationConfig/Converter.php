<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig;

use DOMDocument;
use DOMElement;
use Magento\Framework\Config\ConverterInterface;

class Converter implements ConverterInterface
{
    private const KEY_APIS = 'apis';
    private const TAG_API = 'api';
    private const TAG_WEBSITES = 'websites';
    private const TAG_WEBSITE = 'website';
    private const TAG_TITLE = 'title';
    private const TAG_ENABLED = 'enabled';
    private const TAG_ENVIRONMENTS = 'environments';
    private const TAG_ENVIRONMENT = 'environment';
    private const TAG_BASE_URL = 'base_url';
    private const TAG_AUTHENTICATION = 'authentication';
    private const TAG_CONFIGURATION = 'configuration';
    private const TAG_FIELD = 'field';
    private const TAG_LABEL = 'label';
    private const TAG_TYPE = 'type';
    private const TAG_ENCRYPTED = 'encrypted';
    private const TAG_CLASS = 'class';
    private const TAG_VALUE = 'value';
    private const TAG_TIMEOUT = 'timeout';
    private const TAG_RETRY = 'retry';
    private const TAG_MAX_ATTEMPTS = 'max_attempts';
    private const TAG_INITIAL_DELAY = 'initial_delay';
    private const TAG_BACKOFF_MULTIPLIER = 'backoff_multiplier';
    private const TAG_HTTP_CODE = 'http_code';
    private const TAG_HTTP_CODES = 'http_codes';
    private const TAG_CACHE = 'cache';
    private const TAG_TTL = 'ttl';
    private const TAG_ENDPOINTS = 'endpoints';
    private const TAG_ENDPOINT = 'endpoint';
    private const TAG_METHOD = 'method';
    private const TAG_PATH = 'path';
    private const TAG_REQUEST_BUILDER = 'request_builder';
    private const TAG_REQUEST_VALIDATOR = 'request_validator';
    private const TAG_RESPONSE_HANDLER = 'response_handler';
    private const TAG_RESPONSE_VALIDATOR = 'response_validator';
    private const TAG_AUTH_CONTROLLER = 'controller';
    private const TAG_AUTH_LOCATION = 'location';
    private const TAG_AUTH_KEY = 'key';
    private const TAG_AUTH_PREFIX = 'prefix';
    private const TAG_IDEMPOTENCY = 'idempotency';
    private const TAG_HEADER = 'header';
    private const TAG_METHODS = 'methods';

    private const TAG_CIRCUIT_BREAKER = 'circuit_breaker';
    private const TAG_FAILURE_THRESHOLD = 'failure_threshold';
    private const TAG_FAILURE_WINDOW_SECONDS = 'failure_window_seconds';
    private const TAG_OPEN_SECONDS = 'open_seconds';
    private const TAG_FAILURE_STATUS_FROM = 'failure_status_from';


    private const TAG_RATE_LIMIT = 'rate_limit';
    private const TAG_REQUESTS = 'requests';
    private const TAG_PERIOD_SECONDS = 'period_seconds';
    private const TAG_HONOR_RETRY_AFTER = 'honor_retry_after';
    private const TAG_MAX_BLOCK_SECONDS = 'max_block_seconds';


    public function convert($source): array
    {
        $config = [self::KEY_APIS => []];

        if (!$source instanceof DOMDocument || !$source->documentElement) {
            return $config;
        }

        foreach ($source->documentElement->childNodes as $child) {
            if (!$child instanceof DOMElement || $child->tagName !== self::TAG_API) {
                continue;
            }

            $apiId = $child->getAttribute('id');
            $config[self::KEY_APIS][$apiId] = [
                self::TAG_WEBSITES => $this->parseWebsites($child),
            ];
        }

        return $config;
    }

    private function parseWebsites(DOMElement $api): array
    {
        $container = $this->getDirectChild($api, self::TAG_WEBSITES);
        if (!$container) {
            return [];
        }

        $websites = [];
        foreach ($container->childNodes as $child) {
            if (!$child instanceof DOMElement || $child->tagName !== self::TAG_WEBSITE) {
                continue;
            }

            $websiteCode = $child->getAttribute('code');
            $websites[$websiteCode] = $this->parseWebsite($child);
        }

        return $websites;
    }

    private function parseWebsite(DOMElement $website): array
    {
        $title = $this->getDirectChildText($website, self::TAG_TITLE);
        $enabled = $this->getDirectChildText($website, self::TAG_ENABLED);
        $timeout = $this->getDirectChildText($website, self::TAG_TIMEOUT);

        return [
            self::TAG_TITLE => $title !== '' ? $title : null,
            self::TAG_ENABLED => $enabled !== '' ? filter_var($enabled, FILTER_VALIDATE_BOOLEAN) : null,
            self::TAG_ENVIRONMENTS => $this->parseEnvironments($website),
            self::TAG_AUTHENTICATION => $this->parseAuthentication($website),
            self::TAG_TIMEOUT => $timeout !== '' ? (int) $timeout : null,
            self::TAG_RETRY => $this->parseRetry($website),
            self::TAG_CACHE => $this->parseCache($website),
            self::TAG_IDEMPOTENCY => $this->parseIdempotency($website),
            self::TAG_CIRCUIT_BREAKER => $this->parseCircuitBreaker($website),
            self::TAG_RATE_LIMIT => $this->parseRateLimit($website),
            self::TAG_ENDPOINTS => $this->parseEndpoints($website),
        ];
    }

    private function parseEnvironments(DOMElement $website): array
    {
        $container = $this->getDirectChild($website, self::TAG_ENVIRONMENTS);
        if (!$container) {
            return [];
        }

        $environments = [];
        foreach ($container->childNodes as $child) {
            if (!$child instanceof DOMElement || $child->tagName !== self::TAG_ENVIRONMENT) {
                continue;
            }

            $environmentId = $child->getAttribute('id');
            $environments[$environmentId] = [
                self::TAG_BASE_URL => $this->getDirectChildText($child, self::TAG_BASE_URL),
            ];
        }

        return $environments;
    }

    private function parseAuthentication(DOMElement $parent): array
    {
        $node = $this->getDirectChild($parent, self::TAG_AUTHENTICATION);

        if (!$node) {
            return [];
        }

        return [
            self::TAG_TYPE => $this->getDirectChildText($node, self::TAG_TYPE) ?: null,
            self::TAG_AUTH_CONTROLLER => $this->getDirectChildText($node, self::TAG_AUTH_CONTROLLER) ?: null,
            self::TAG_AUTH_LOCATION => $this->getDirectChildText($node, self::TAG_AUTH_LOCATION) ?: null,
            self::TAG_AUTH_KEY => $this->getDirectChildText($node, self::TAG_AUTH_KEY) ?: null,
            self::TAG_AUTH_PREFIX => $this->getDirectChildText($node, self::TAG_AUTH_PREFIX) ?: null,
            self::TAG_CONFIGURATION => $this->parseAuthenticationConfiguration($node),
        ];
    }

    private function parseAuthenticationConfiguration(DOMElement $authentication): array
    {
        $configurationNode = $this->getDirectChild(
            $authentication,
            self::TAG_CONFIGURATION
        );

        if (!$configurationNode) {
            return [];
        }

        $configuration = [];

        foreach ($configurationNode->childNodes as $child) {
            if (!$child instanceof DOMElement || $child->tagName !== self::TAG_FIELD) {
                continue;
            }

            $name = $child->getAttribute('name');

            if ($name === '') {
                continue;
            }

            $configuration[$name] = [
                self::TAG_LABEL => $this->getOptionalStringAttribute($child, self::TAG_LABEL),
                self::TAG_TYPE => $this->getOptionalStringAttribute($child, self::TAG_TYPE),
                self::TAG_ENCRYPTED => $this->getOptionalBoolAttribute($child, self::TAG_ENCRYPTED),
                self::TAG_CLASS => $this->getOptionalStringAttribute($child, self::TAG_CLASS),
                self::TAG_VALUE => $this->getOptionalStringAttribute($child, self::TAG_VALUE),
            ];
        }

        return $configuration;
    }

    private function parseRetry(DOMElement $parent): array
    {
        $node = $this->getDirectChild($parent, self::TAG_RETRY);
        if (!$node) {
            return [];
        }

        $httpCodes = [];
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && $child->tagName === self::TAG_HTTP_CODE) {
                $httpCodes[] = (int) trim($child->textContent);
            }
        }

        return [
            self::TAG_ENABLED => $this->getOptionalBoolAttribute($node, self::TAG_ENABLED),
            self::TAG_MAX_ATTEMPTS => $this->getOptionalIntAttribute($node, self::TAG_MAX_ATTEMPTS),
            self::TAG_INITIAL_DELAY => $this->getOptionalIntAttribute($node, self::TAG_INITIAL_DELAY),
            self::TAG_BACKOFF_MULTIPLIER => $this->getOptionalFloatAttribute($node, self::TAG_BACKOFF_MULTIPLIER),
            self::TAG_HTTP_CODES => $httpCodes,
        ];
    }

    private function parseCache(DOMElement $parent): array
    {
        $node = $this->getDirectChild($parent, self::TAG_CACHE);
        if (!$node) {
            return [];
        }

        return [
            self::TAG_ENABLED => $this->getOptionalBoolAttribute($node, self::TAG_ENABLED),
            self::TAG_TTL => $this->getOptionalIntAttribute($node, self::TAG_TTL)
        ];
    }

    private function parseRateLimit(DOMElement $parent): array
    {
        $node = $this->getDirectChild($parent, self::TAG_RATE_LIMIT);
        if (!$node) {
            return [];
        }

        return array_filter([
            self::TAG_ENABLED => $this->getOptionalBoolAttribute($node, self::TAG_ENABLED),
            self::TAG_REQUESTS => $this->getOptionalIntAttribute($node, self::TAG_REQUESTS),
            self::TAG_PERIOD_SECONDS => $this->getOptionalIntAttribute($node, self::TAG_PERIOD_SECONDS),
            self::TAG_HONOR_RETRY_AFTER => $this->getOptionalBoolAttribute($node, self::TAG_HONOR_RETRY_AFTER),
            self::TAG_MAX_BLOCK_SECONDS => $this->getOptionalIntAttribute($node, self::TAG_MAX_BLOCK_SECONDS),
        ], static fn(mixed $value): bool => $value !== null);
    }

    private function parseCircuitBreaker(DOMElement $parent): array
    {
        $node = $this->getDirectChild($parent, self::TAG_CIRCUIT_BREAKER);
        if (!$node) {
            return [];
        }

        return array_filter([
            self::TAG_ENABLED => $this->getOptionalBoolAttribute($node, self::TAG_ENABLED),
            self::TAG_FAILURE_THRESHOLD => $this->getOptionalIntAttribute($node, self::TAG_FAILURE_THRESHOLD),
            self::TAG_FAILURE_WINDOW_SECONDS => $this->getOptionalIntAttribute($node, self::TAG_FAILURE_WINDOW_SECONDS),
            self::TAG_OPEN_SECONDS => $this->getOptionalIntAttribute($node, self::TAG_OPEN_SECONDS),
            self::TAG_FAILURE_STATUS_FROM => $this->getOptionalIntAttribute($node, self::TAG_FAILURE_STATUS_FROM),
        ], static fn(mixed $value): bool => $value !== null);
    }

    private function parseIdempotency(DOMElement $parent): array
    {
        $node = $this->getDirectChild($parent, self::TAG_IDEMPOTENCY);
        if (!$node) {
            return [];
        }

        $configuration = [
            self::TAG_ENABLED => $this->getOptionalBoolAttribute($node, self::TAG_ENABLED),
            self::TAG_HEADER => $this->getOptionalStringAttribute($node, self::TAG_HEADER),
        ];

        $methods = $this->getOptionalStringAttribute($node, self::TAG_METHODS);
        if ($methods !== null) {
            $methodList = preg_split('/\s+/', trim($methods)) ?: [];
            $configuration[self::TAG_METHODS] = array_values(
                array_filter($methodList, static fn(string $method): bool => $method !== '')
            );
        }

        return array_filter($configuration, static fn(mixed $value): bool => $value !== null);
    }

    private function parseEndpoints(DOMElement $parent): array
    {
        $container = $this->getDirectChild($parent, self::TAG_ENDPOINTS);
        if (!$container) {
            return [];
        }

        $endpoints = [];
        foreach ($container->childNodes as $child) {
            if (!$child instanceof DOMElement || $child->tagName !== self::TAG_ENDPOINT) {
                continue;
            }

            $endpointId = $child->getAttribute('id');
            $endpoints[$endpointId] = $this->parseEndpoint($child);
        }

        return $endpoints;
    }

    private function parseEndpoint(DOMElement $endpoint): array
    {
        return [
            self::TAG_METHOD => $this->getOptionalStringAttribute($endpoint, self::TAG_METHOD),
            self::TAG_PATH => $this->getOptionalStringAttribute($endpoint, self::TAG_PATH),
            self::TAG_ENABLED => $this->getOptionalBoolAttribute($endpoint, self::TAG_ENABLED),
            self::TAG_TIMEOUT => $this->getOptionalIntAttribute($endpoint, self::TAG_TIMEOUT),
            self::TAG_CACHE => $this->parseCache($endpoint),
            self::TAG_RETRY => $this->parseRetry($endpoint),
            self::TAG_IDEMPOTENCY => $this->parseIdempotency($endpoint),
            self::TAG_REQUEST_BUILDER => $this->getDirectChildText($endpoint, self::TAG_REQUEST_BUILDER) ?: null,
            self::TAG_REQUEST_VALIDATOR => $this->getDirectChildText($endpoint, self::TAG_REQUEST_VALIDATOR) ?: null,
            self::TAG_RESPONSE_HANDLER => $this->getDirectChildText($endpoint, self::TAG_RESPONSE_HANDLER) ?: null,
            self::TAG_RESPONSE_VALIDATOR => $this->getDirectChildText($endpoint, self::TAG_RESPONSE_VALIDATOR) ?: null,
        ];
    }

    private function getDirectChild(DOMElement $parent, string $tagName): ?DOMElement
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->tagName === $tagName) {
                return $child;
            }
        }

        return null;
    }

    private function getDirectChildText(DOMElement $parent, string $tagName): string
    {
        $node = $this->getDirectChild($parent, $tagName);

        return $node ? trim($node->textContent) : '';
    }

    private function getOptionalStringAttribute(DOMElement $node, string $attribute): ?string
    {
        return $node->hasAttribute($attribute) ? $node->getAttribute($attribute) : null;
    }

    private function getOptionalBoolAttribute(DOMElement $node, string $attribute): ?bool
    {
        if (!$node->hasAttribute($attribute)) {
            return null;
        }

        return in_array(strtolower(trim($node->getAttribute($attribute))), ['true', '1', 'yes'], true);
    }

    private function getOptionalIntAttribute(DOMElement $node, string $attribute): ?int
    {
        return $node->hasAttribute($attribute) ? (int) $node->getAttribute($attribute) : null;
    }

    private function getOptionalFloatAttribute(DOMElement $node, string $attribute): ?float
    {
        return $node->hasAttribute($attribute) ? (float) $node->getAttribute($attribute) : null;
    }
}
