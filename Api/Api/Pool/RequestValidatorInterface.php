<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Api\Api\Pool;

use MageStack\ApiIntegration\Api\ApiRequestInterface;

interface RequestValidatorInterface
{
    /**
     * Validate the request arguments.
     */
    public function validate(ApiRequestInterface $apiRequest): array;
}
