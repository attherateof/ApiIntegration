<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Api\Api\Pool;

interface AuthControllerInterface
{
    /**
     * Build the request payload and URL parameters from configuration.
     *
     * @param array $context
     * @param string $apiCode
     * @param string $websiteCode
     *
     * @return string
     */
    public function execute(array $context, string $apiCode, string $websiteCode): string;
}
