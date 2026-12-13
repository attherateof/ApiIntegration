<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Api\Api\Pool;

use MageStack\ApiIntegration\Api\ApiRequestInterface;

interface AuthControllerInterface
{
    /**
     * Build the request payload and URL parameters from configuration.
     *
     * @param array $authCredentials
     * @param string $apiCode
     * @param string $websiteCode
     *
     * @return string
     */
    public function execute(array $authCredentials, string $apiCode, string $websiteCode): string;
}
