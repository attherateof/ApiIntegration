<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Api\Api\Pool;

interface RequestBuilderInterface
{
    /**
     * Build the request payload and URL parameters from configuration.
     *
     * @param array $context
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $endpointCode
     *
     * @return array {
     *  body: array<int|string, mixed>,
     *  header: array<int|string, mixed>,
     *  urlParams: array<int|string, mixed>
     * }
     */
    public function build(array $context, string $apiCode, string $websiteCode, string $endpointCode): array;
}
