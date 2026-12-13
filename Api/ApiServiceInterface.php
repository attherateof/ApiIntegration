<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Api;

interface ApiServiceInterface
{
    public function execute(ApiRequestInterface $apiRequest): mixed;
}
