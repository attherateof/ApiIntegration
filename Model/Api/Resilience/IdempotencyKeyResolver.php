<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   Amit Biswas
 * @license  MIT
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api\Resilience;

use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Model\Api\CallIdGenerator;
use MageStack\ApiIntegration\Api\ApiRequestInterface;
use MageStack\ApiIntegration\Model\ApiConfigService;

/**
 * Creates idempotency keys and carries them inside the request context;
 *
 * Class IdempotencyKeyResolver
 *
 * @namespace MageStack\ApiIntegration\Model\Api\Resilience
 */
class IdempotencyKeyResolver
{
    public const CONTEXT_KEY = '_idempotency_key';

    public function __construct(
        private readonly CallIdGenerator $callIdGenerator,
        private readonly ApiConfigService $apiConfiguration,
    ) {
    }

    /**
     * Return the key supplied by the caller, or create a new random one.
     *
     * @param array<string, mixed> $context
     *
     * @return string
     *
     * @throws \Exception
     */
    public function resolve(ApiRequestInterface $apiRequest): string
    {
        return $this->callIdGenerator->generate();
    }

    public function isExists(ApiRequestInterface $apiRequest): bool
    {
        $existing = $apiRequest->getHeaders()[$this->getKey($apiRequest)] ?? null;

        if ($existing === null || $existing === '') {
            return false;
        }

        if (!is_string($existing) || preg_match('/^[\x21-\x7E]{1,255}$/', $existing) !== 1) {
            throw new LocalizedException(
                __('The idempotency key must be 1-255 printable ASCII characters without spaces.')
            );
        }

        return true;
    }

    /**
     * Store the key in the context so queued retries reuse it.
     */
    public function attach(ApiRequestInterface $apiRequest, string $key): void
    {
        $headers = $apiRequest->getHeaders();
        $headers[$this->getKey($apiRequest)] = $key;

        $apiRequest->setHeaders($headers);
    }


    public function getKey(ApiRequestInterface $apiRequest): string
    {
        return $this->apiConfiguration->getIdempotencyHeader(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        ) ?? self::CONTEXT_KEY;
    }

    /**
     * Remove the key so it never reaches validators or request builders.
     *
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    public function detach(array $context): array
    {
        unset($context[self::CONTEXT_KEY]);

        return $context;
    }
}
