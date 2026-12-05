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

use MageStack\ApiIntegration\Api\EndpointConfigurationInterface;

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
        private readonly EndpointConfigurationInterface $endpointConfiguration
    ) {}

    public function execute(
        array $context,
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        int $responseStatusCode,
        int $attempt
    ): void {
        if ($this->endpointConfiguration->isEndpointRetryEnabled($apiCode, $websiteCode, $endpointCode)) {
            // log
            return;
        }

        $maxAttempt = $this->endpointConfiguration->getEndpointRetryMaxAttempts($apiCode, $websiteCode, $endpointCode);
        if ($maxAttempt <= $attempt) {
            // log
            return;
        }

        $eligibleRetryHttpCodes = $this->endpointConfiguration->getEndpointRetryHttpCodes($apiCode, $websiteCode, $endpointCode);

        if (!in_array($responseStatusCode, $eligibleRetryHttpCodes, true)) {

            return;
        }

        $backOffMultiplier = $this->endpointConfiguration->getEndpointRetryBackoffMultiplier($apiCode, $websiteCode, $endpointCode);

        // serialize context array to json string

        // TODO create a table called retry_apis and store all these information

    }
}
