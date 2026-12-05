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
use Magento\Framework\Stdlib\DateTime\DateTime;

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
        private readonly DateTime $dateTime
    ) {}

    /**
     * Return the key supplied by the caller, or create a new random one.
     *
     * @param array<string, mixed> $context
     *
     * @return string
     *
     * @throws LocalizedException
     * @throws \Exception
     */
    public function resolve(array $context): string
    {
        $existing = $context[self::CONTEXT_KEY] ?? null;

        if ($existing === null || $existing === '') {
            return $this->generate();
        }

        // The key becomes a header value, so reject anything that could break the header.
        if (!is_string($existing) || preg_match('/^[\x21-\x7E]{1,255}$/', $existing) !== 1) {
            throw new LocalizedException(
                __('The idempotency key must be 1-255 printable ASCII characters without spaces.')
            );
        }

        return $existing;
    }

    private function generate(): string
    {
        $timestamp = $this->dateTime->gmtDate('Ymd\THis\Z');

        $data = $timestamp . random_bytes(16);

        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        $uuid = vsprintf(
            '%s%s-%s-%s-%s-%s%s%s',
            str_split(bin2hex($data), 4)
        );

        return $uuid;
    }

    /**
     * Store the key in the context so queued retries reuse it.
     *
     * @param array<string, mixed> $context
     * @param string               $key
     *
     * @return array<string, mixed>
     */
    public function attach(array $context, string $key): array
    {
        $context[self::CONTEXT_KEY] = $key;

        return $context;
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
