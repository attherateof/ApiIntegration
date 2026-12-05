<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   MageStack
 * @license  MIT
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Api;

interface EndpointConfigurationResolverInterface
{
    /**
     * @param callable(): ?string $baseUrlResolver
     * @return array<string, mixed>
     */
    public function resolve(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        callable $baseUrlResolver
    ): array;
}
