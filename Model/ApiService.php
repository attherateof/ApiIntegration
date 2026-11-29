<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   Amit Biswas
 * @license  MIT
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model;

use MageStack\ApiIntegration\Model\Api\AuthHeaderApplier;
use MageStack\ApiIntegration\Model\Api\EndpointExecutor;

/**
 * Executes authenticated API endpoint requests.
 */
class ApiService
{
    public function __construct(
        private readonly EndpointExecutor $endpointExecutor,
        private readonly AuthHeaderApplier $authHeaderApplier
    ) {}

    /**
     * Execute an authenticated API endpoint.
     *
     * @param array<string, mixed> $context
     *
     * @return array
     *
     * @throws \Throwable
     */
    public function execute(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        array $context = [],
        int $attempt = 0
    ): array {
        $this->endpointExecutor->assertEnabled(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $auth =  $this->authHeaderApplier->apply(
            $apiCode,
            $websiteCode
        );

        $context['headers'] = array_merge(
            $context['headers'] ?? [],
            $auth
        );

        return $this->endpointExecutor->execute(
            $apiCode,
            $websiteCode,
            $endpointCode,
            $context,
            $attempt
        );
    }
}
