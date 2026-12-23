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

namespace MageStack\ApiIntegration\Model\Api\Log;

/**
 * Masks sensitive values before they are logged;
 *
 * Class Sanitizer
 *
 * @namespace MageStack\ApiIntegration\Model\Api\Log
 */
class Sanitizer
{
    private const MASK = '********';

    private readonly array $sensitiveFields;

    public function __construct(array $sensitiveFields = [])
    {
        $this->sensitiveFields = array_unique(array_filter(
            array_map(fn($field): string => $this->normalize((string)$field), $sensitiveFields),
            static fn(string $field): bool => $field !== ''
        ));
    }

    public function sanitize(array $data): array
    {
        $sanitized = [];

        foreach ($data as $field => $value) {
            $sanitized[$field] = $this->sanitizeValue($value, (string)$field);
        }

        return $sanitized;
    }

    private function sanitizeValue(mixed $value, string $key): mixed
    {
        if ($this->isSensitive($key)) {
            return self::MASK;
        }

        if (is_array($value)) {
            return $this->sanitize($value);
        }

        return is_string($value) ? $this->sanitizeString($value) : $value;
    }

    private function isSensitive(string $key): bool
    {
        $key = $this->normalize($key);

        foreach ($this->sensitiveFields as $field) {
            if (str_contains($key, $field)) {
                return true;
            }
        }

        return false;
    }

    private function normalize(string $key): string
    {
        return strtolower(str_replace(['-', ' '], '_', $key));
    }

    private function sanitizeString(string $value): string
    {
        $decoded = json_decode($value, true);

        if (is_array($decoded)) {
            return json_encode(
                $this->sanitize($decoded),
                JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR
            ) ?: self::MASK;
        }

        return preg_replace(
            '/((?:access_token|refresh_token|client_secret|api_key|apikey|password|secret|token|authorization)=)[^&\s]*/i',
            '$1' . self::MASK,
            $value
        ) ?? self::MASK;
    }
}
