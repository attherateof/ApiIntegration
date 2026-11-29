<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use Psr\Log\LoggerInterface;

class Log
{
    private const SENSITIVE_FIELDS = [
        'authorization',
        'proxy-authorization',
        'x-api-key',
        'api_key',
        'apikey',
        'access_token',
        'refresh_token',
        'client_secret',
        'client_password',
        'password',
        'secret',
        'token',
        'cookie',
        'set-cookie',
        'email',
        'image',
        'name',
        'first_name',
        'last_name'
    ];

    public function __construct(
        private readonly LoggerInterface $logger
    ) {}

    public function logRequest(string $apiCallId, array $request): void
    {
        $this->write('API REQUEST', $apiCallId, $request);
    }

    public function logResponse(string $apiCallId, array $response): void
    {
        $this->write('API RESPONSE', $apiCallId, $response);
    }

    private function write(
        string $type,
        string $apiCallId,
        array $data
    ): void {
        $payload = [
            'api_call_id' => $apiCallId,
            'type' => $type,
            'timestamp' => date('c'),
            'data' => $this->sanitize($data),
        ];

        $this->logger->info(
            json_encode(
                $payload,
                JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR
            ) ?: 'Unable to encode API log.'
        );
    }

    private function sanitize(mixed $data, ?string $key = null): mixed
    {
        if ($key !== null && $this->isSensitive($key)) {
            return '********';
        }

        if (is_array($data)) {
            $sanitized = [];

            foreach ($data as $field => $value) {
                $sanitized[$field] = $this->sanitize(
                    $value,
                    (string)$field
                );
            }

            return $sanitized;
        }

        if (is_string($data)) {
            return $this->sanitizeString($data);
        }

        return $data;
    }

    private function isSensitive(string $key): bool
    {
        $normalizedKey = strtolower(
            str_replace(['-', ' '], '_', $key)
        );

        foreach (self::SENSITIVE_FIELDS as $field) {
            if (
                $normalizedKey === $field
                || str_contains($normalizedKey, $field)
            ) {
                return true;
            }
        }

        return false;
    }

    private function sanitizeString(string $value): string
    {
        // Sanitize JSON string bodies recursively.
        $decoded = json_decode($value, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return json_encode(
                $this->sanitize($decoded),
                JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR
            ) ?: $value;
        }

        // Sanitize common sensitive key=value patterns in raw strings.
        return preg_replace(
            '/((?:access_token|refresh_token|client_secret|api_key|apikey|password|secret|token|authorization)=)[^&\s]*/i',
            '$1********',
            $value
        ) ?? $value;
    }
}
