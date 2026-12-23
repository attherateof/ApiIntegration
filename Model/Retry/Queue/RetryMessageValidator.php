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

namespace MageStack\ApiIntegration\Model\Retry\Queue;

use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;

/**
 * Checks that a queued retry message carries everything needed to replay the request;
 *
 * Class RetryMessageValidator
 *
 * @namespace MageStack\ApiIntegration\Model\Retry\Queue
 */
class RetryMessageValidator
{
    public function isValid(ApiRetryInterface $retry): bool
    {
        $retryId = $retry->getEntityId();

        return $retryId !== null
            && $retryId > 0
            && $this->isNonEmpty($retry->getApiCode())
            && $this->isNonEmpty($retry->getWebsiteCode())
            && $this->isNonEmpty($retry->getEndpointCode())
            && $retry->getAttempt() >= 1
            && $retry->getHeaders() !== null
            && $retry->getBody() !== null
            && $retry->getQuery() !== null
            && $retry->getUriParams() !== null;
    }

    private function isNonEmpty(?string $value): bool
    {
        return $value !== null && $value !== '';
    }
}
