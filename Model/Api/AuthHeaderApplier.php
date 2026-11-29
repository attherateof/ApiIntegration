<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license  MIT
 * @link     https://example.com/replace-with-module-link
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use MageStack\ApiIntegration\Model\ApiConfigService;
use Magento\Framework\Exception\LocalizedException;

/**
 * Adds authentication headers to a request based on the configured auth type;
 *
 * Class AuthHeaderApplier
 *
 * @namespace MageStack\ApiIntegration\Model\Http
 */
class AuthHeaderApplier
{
    public function __construct(
        private readonly ApiConfigService $apiConfigService,
        private readonly EndpointExecutor $endpointExecutor
    ) {}

    /**
     * @param array<string, mixed> $headers
     *
     * @return array<string, mixed>
     *
     * @throws LocalizedException
     */
    public function apply(string $apiCode, string $websiteCode): array
    {
        $authType = $this->apiConfigService->getAuthType($apiCode, $websiteCode);
        if ('no_auth' === $authType || null === $authType) {
            return [];
        }

        $context = $this->apiConfigService->getAuthValues($apiCode, $websiteCode);

        if ($endpointCode = $this->apiConfigService->getAuthEndPointCode($apiCode, $websiteCode)) {
            $this->endpointExecutor->assertEnabled(
                $apiCode,
                $websiteCode,
                $endpointCode
            );
            // auth endpoint code must be retry disabled
            return $this->endpointExecutor->execute(
                $apiCode,
                $websiteCode,
                $endpointCode,
                $context
            );
        }
        // need to think how to return desired structure per API 
        return $context;
    }
}
