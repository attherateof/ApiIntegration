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
use MageStack\ApiIntegration\Api\ApiRequestInterface;

/**
 * Boilerplate for running an HTTP operation with a retry policy;
 *
 * Class RetryExecutor
 *
 * @namespace MageStack\ApiIntegration\Model\Http
 */
class RetryExecutor
{
    public function __construct(
        private readonly ApiConfigService $endpointConfiguration
    ) {}

    public function execute(
        ApiRequestInterface $apiRequest,
        int $attempt
    ): void {
        if ($this->endpointConfiguration->isEndpointRetryEnabled(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        )) {
            // log
            return;
        }

        $maxAttempt = $this->endpointConfiguration->getEndpointRetryMaxAttempts(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        );
        if ($maxAttempt <= $attempt) {
            // log
            return;
        }

        $eligibleRetryHttpCodes = $this->endpointConfiguration->getEndpointRetryHttpCodes(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        );

        if (!in_array($responseStatusCode, $eligibleRetryHttpCodes, true)) {

            return;
        }

        $backOffMultiplier = $this->endpointConfiguration->getEndpointRetryBackoffMultiplier(
            $apiRequest->getApiCode(),
            $apiRequest->getWebsiteCode(),
            $apiRequest->getEndpointCode()
        );

        // serialize context array to json string

        // TODO create a table called retry_apis and store all these information

    }
}
