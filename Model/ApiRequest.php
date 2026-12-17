<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model;

use MageStack\ApiIntegration\Api\ApiRequestInterface;

class ApiRequest implements ApiRequestInterface
{
    private string $apiCode = '';
    private string $websiteCode = '';
    private string $endpointCode = '';

    private array $headers = [];
    private array $body = [];
    private array $query = [];
    private array $uriParams = [];

    private array $contextHeaders = [];
    private array $contextBody = [];
    private array $contextQuery = [];
    private array $contextUriParams = [];

    private ?int $retryId = null;
    private int $attempt = 0;

    private bool $applyAuth = true;

    public function setApiCode(string $apiCode): self
    {
        $this->apiCode = $apiCode;
        return $this;
    }

    public function setWebsiteCode(string $websiteCode): self
    {
        $this->websiteCode = $websiteCode;
        return $this;
    }

    public function setEndpointCode(string $endpointCode): self
    {
        $this->endpointCode = $endpointCode;
        return $this;
    }

    public function setHeaders(array $headers = []): self
    {
        $this->headers = $headers;

        if (empty($this->contextHeaders)) {
            $this->contextHeaders = $headers;
        }

        return $this;
    }

    public function setBody(array $body = []): self
    {
        $this->body = $body;

        if (empty($this->contextBody)) {
            $this->contextBody = $body;
        }

        return $this;
    }

    public function setQuery(array $query = []): self
    {
        $this->query = $query;

        if (empty($this->contextQuery)) {
            $this->contextQuery = $query;
        }

        return $this;
    }

    public function setUriParams(array $uriParams = []): self
    {
        $this->uriParams = $uriParams;

        if (empty($this->contextUriParams)) {
            $this->contextUriParams = $uriParams;
        }

        return $this;
    }

    public function setRetryId(int $retryId): self
    {
        $this->retryId = $retryId;

        return $this;
    }

    public function setAttempt(int $attempt): self
    {
        if ($attempt < 0) {
            throw new \InvalidArgumentException(
                'Attempt cannot be negative.'
            );
        }

        $this->attempt = $attempt;
        return $this;
    }

    public function setApplyAuth(bool $applyAuth): self
    {
        $this->applyAuth = $applyAuth;
        return $this;
    }

    public function getApiCode(): string
    {
        return $this->apiCode;
    }

    public function getWebsiteCode(): string
    {
        return $this->websiteCode;
    }

    public function getEndpointCode(): string
    {
        return $this->endpointCode;
    }

    public function getContextHeaders(): array
    {
        return $this->contextHeaders;
    }

    public function getContextBody(): array
    {
        return $this->contextBody;
    }

    public function getContextQuery(): array
    {
        return $this->contextQuery;
    }

    public function getContextUriParams(): array
    {
        return $this->contextUriParams;
    }

    public function getRetryId(): ?int
    {
        return $this->retryId;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getBody(): array
    {
        return $this->body;
    }

    public function getQuery(): array
    {
        return $this->query;
    }

    public function getUriParams(): array
    {
        return $this->uriParams;
    }

    public function getAttempt(): int
    {
        return $this->attempt;
    }

    public function shouldApplyAuth(): bool
    {
        return $this->applyAuth;
    }

    public function getContext(): array
    {
        return [
            'headers' => $this->headers,
            'body' => $this->body,
            'query' => $this->query,
            'uri_params' => $this->uriParams,
        ];
    }
}
