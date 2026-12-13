<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Api\Api\Pool;

use MageStack\ApiIntegration\Api\ApiRequestInterface;

interface ResponseHandlerInterface
{
    /**
     * Handle the response payload and return normalized data.
     *
     * @param array<int|string, mixed> $response
     * @return array<int|string, mixed>
     */
    public function handle(
        ApiRequestInterface $apiRequest,
        array $response
    ): array;
}
