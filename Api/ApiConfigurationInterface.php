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

use MageStack\ApiIntegration\Api\Api\Pool\AuthControllerInterface;

interface ApiConfigurationInterface
{
    public function isEnabled(string $apiCode, string $websiteCode): bool;

    public function getEnvironment(string $apiCode, string $websiteCode): string;

    public function getBaseUrl(string $apiCode, string $websiteCode): ?string;

    public function getAuthType(string $apiCode, string $websiteCode): ?string;

    /**
     * @return array<string, string|null>
     */
    public function getAuthValues(string $apiCode, string $websiteCode): array;

    public function getAuthController(string $apiCode, string $websiteCode): ?AuthControllerInterface;

    public function getAuthLocation(string $apiCode, string $websiteCode): ?string;

    public function getAuthKey(string $apiCode, string $websiteCode): ?string;

    public function getAuthPrefix(string $apiCode, string $websiteCode): ?string;
}
