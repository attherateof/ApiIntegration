<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Api\ApiRequestInterface;
use MageStack\ApiIntegration\Model\ApiConfigService;

/**
 * Applies authentication credentials to API requests.
 */
class AuthApplier
{
    private const AUTH_TYPE_NONE = 'no_auth';

    private const AUTH_LOCATION_HEADER = 'header';
    private const AUTH_LOCATION_QUERY = 'query';
    private const AUTH_LOCATION_BODY = 'body';

    private const AUTH_LOCATIONS = [
        self::AUTH_LOCATION_HEADER,
        self::AUTH_LOCATION_QUERY,
        self::AUTH_LOCATION_BODY,
    ];

    public function __construct(
        private readonly ApiConfigService $apiConfiguration
    ) {
    }

    /**
     * Apply authentication credentials to the API request.
     *
     * @throws LocalizedException
     */
    public function apply(ApiRequestInterface $apiRequest): void
    {
        $apiCode = $apiRequest->getApiCode();
        $websiteCode = $apiRequest->getWebsiteCode();

        $authType = $this->apiConfiguration->getAuthType(
            $apiCode,
            $websiteCode
        );

        if ($authType === null || $authType === self::AUTH_TYPE_NONE) {
            return;
        }

        $authController = $this->apiConfiguration->getAuthController(
            $apiCode,
            $websiteCode
        );

        if (!$authController) {
            throw new LocalizedException(
                __(
                    'No auth controller configured for API "%1" and website "%2".',
                    $apiCode,
                    $websiteCode
                )
            );
        }

        $authKey = $this->apiConfiguration->getAuthKey(
            $apiCode,
            $websiteCode
        );

        if (!$authKey) {
            throw new LocalizedException(
                __(
                    'No auth key configured for API "%1" and website "%2".',
                    $apiCode,
                    $websiteCode
                )
            );
        }

        $authLocation = $this->apiConfiguration->getAuthLocation(
            $apiCode,
            $websiteCode
        );

        if (!in_array($authLocation, self::AUTH_LOCATIONS, true)) {
            throw new LocalizedException(
                __(
                    'Invalid auth location "%1" configured for API "%2" and website "%3".',
                    $authLocation,
                    $apiCode,
                    $websiteCode
                )
            );
        }

        $authCredentials = $this->apiConfiguration->getAuthValues(
            $apiCode,
            $websiteCode
        );

        $authValue = $authController->execute(
            $authCredentials,
            $apiCode,
            $websiteCode
        );

        $authPrefix = $this->apiConfiguration->getAuthPrefix(
            $apiCode,
            $websiteCode
        );

        if ($authPrefix !== null && $authPrefix !== '') {
            $authValue = $authPrefix . ' ' . $authValue;
        }

        $this->applyCredentials(
            $apiRequest,
            $authLocation,
            $authKey,
            $authValue
        );
    }

    /**
     * Apply credentials to the configured request location.
     */
    private function applyCredentials(
        ApiRequestInterface $apiRequest,
        string $location,
        string $key,
        string $value
    ): void {
        match ($location) {
            self::AUTH_LOCATION_HEADER => $apiRequest->setHeaders(
                array_merge($apiRequest->getHeaders(), [$key => $value])
            ),
            self::AUTH_LOCATION_QUERY => $apiRequest->setQuery(
                array_merge($apiRequest->getQuery(), [$key => $value])
            ),
            self::AUTH_LOCATION_BODY => $apiRequest->setBody(
                array_merge($apiRequest->getBody(), [$key => $value])
            ),
        };
    }
}
