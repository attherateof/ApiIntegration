<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Retry\Queue;

class RetryMessageValidator
{
    /**
     * Validates the decoded retry message.
     *
     * @param array<string, mixed> $retryData
     */
    public function isValid(array $retryData): bool
    {
        return $this->isValidId($retryData['entity_id'] ?? null)
            && $this->isNonEmptyString($retryData['api_code'] ?? null)
            && $this->isNonEmptyString($retryData['website_code'] ?? null)
            && $this->isNonEmptyString($retryData['endpoint_code'] ?? null)
            && $this->isValidAttempt($retryData['attempt'] ?? null)
            && $this->isEncryptedValue($retryData['headers'] ?? null)
            && $this->isEncryptedValue($retryData['body'] ?? null)
            && $this->isEncryptedValue($retryData['query'] ?? null)
            && $this->isEncryptedValue($retryData['uri_params'] ?? null)
            && $this->isValidBoolean($retryData['apply_auth'] ?? null);
    }

    private function isValidId(mixed $value): bool
    {
        return is_numeric($value) && (int) $value > 0;
    }

    private function isValidAttempt(mixed $value): bool
    {
        return is_numeric($value) && (int) $value >= 1;
    }

    private function isNonEmptyString(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }

    private function isEncryptedValue(mixed $value): bool
    {
        return is_string($value) && $value !== '';
    }

    private function isValidBoolean(mixed $value): bool
    {
        return in_array($value, [true, false, 0, 1, '0', '1'], true);
    }
}
