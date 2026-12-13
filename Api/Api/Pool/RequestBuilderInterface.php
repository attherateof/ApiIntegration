<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Api\Api\Pool;

use MageStack\ApiIntegration\Api\ApiRequestInterface;

interface RequestBuilderInterface
{
    /**
     * Build the request payload and URL parameters from configuration.
     */
    public function build(ApiRequestInterface $apiRequest): array;
}
