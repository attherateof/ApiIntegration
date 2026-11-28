<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Api\Api\Pool;

interface RequestBuilderInterface
{
    /**
     * Build the request payload and URL parameters from configuration.
     *
     * @param array $request
     * 
     * @return array {
     *  body: array<int|string, mixed>,
     *  header: array<int|string, mixed>,
     *  urlParams: array<int|string, mixed>
     * }
     */
    public function build(array $request): array;
}
