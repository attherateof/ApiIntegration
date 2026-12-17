<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Api;

interface ApiRequestInterface
{
    public function setApiCode(string $apiCode): self;

    public function setWebsiteCode(string $websiteCode): self;

    public function setEndpointCode(string $endpointCode): self;

    public function setHeaders(array $headers = []): self;

    public function setBody(array $body = []): self;

    public function setQuery(array $query = []): self;

    public function setUriParams(array $uriParams = []): self;

    public function setRetryId(int $retryId): self;

    public function setAttempt(int $attempt): self;

    public function setApplyAuth(bool $applyAuth): self;

    public function getApiCode(): string;

    public function getWebsiteCode(): string;

    public function getEndpointCode(): string;

    public function getHeaders(): array;

    public function getBody(): array;

    public function getQuery(): array;

    public function getUriParams(): array;

    public function getContextHeaders(): array;

    public function getContextBody(): array;

    public function getContextQuery(): array;

    public function getContextUriParams(): array;

    public function getRetryId(): ?int;

    public function getAttempt(): int;

    public function shouldApplyAuth(): bool;

    public function getContext(): array;
}
