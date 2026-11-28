<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Api\Api\Pool;

interface RequestValidatorInterface
{
    /**
     * Validate the request arguments.
     *
     * @param array $request
     * 
     */
    public function validate(array $request): array;
}
