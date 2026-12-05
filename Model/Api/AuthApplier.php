<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Api\ApiConfigurationInterface;

/**
 * Applies authentication credentials to API request context.
 */
class AuthApplier
{
    private const AUTH_TYPE_NONE = 'no_auth';

    private const AUTH_LOCATION_HEADER = 'header';

    private const AUTH_LOCATION_QUERY = 'query';

    private const AUTH_LOCATION_BODY = 'body';

    public function __construct(
        private readonly ApiConfigurationInterface $apiConfiguration
    ) {}

    /**
     * Apply authentication credentials to request context.
     *
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     *
     * @throws LocalizedException
     */
    public function apply(
        string $apiCode,
        string $websiteCode,
        array $context = []
    ): array {
        $authType = $this->apiConfiguration->getAuthType(
            $apiCode,
            $websiteCode
        );

        if ($authType === null || $authType === self::AUTH_TYPE_NONE) {
            return $context;
        }

        // Validate authentication controller.
        $authController = $this->apiConfiguration->getAuthController(
            $apiCode,
            $websiteCode
        );

        if (!$authController) {
            throw new LocalizedException(
                __('No auth controller configured for API "%1" and website "%2".', $apiCode, $websiteCode)
            );
        }

        // Validate authentication key.
        $authKey = $this->apiConfiguration->getAuthKey(
            $apiCode,
            $websiteCode
        );

        if (!$authKey) {
            throw new LocalizedException(
                __('No auth key configured for API "%1" and website "%2".', $apiCode, $websiteCode)
            );
        }

        // Validate authentication location.
        $authLocation = $this->apiConfiguration->getAuthLocation(
            $apiCode,
            $websiteCode
        );

        if (!in_array($authLocation, [
            self::AUTH_LOCATION_HEADER,
            self::AUTH_LOCATION_QUERY,
            self::AUTH_LOCATION_BODY
        ], true)) {
            throw new LocalizedException(
                __(
                    'Invalid auth location "%1" configured for API "%2" and website "%3".',
                    $authLocation,
                    $apiCode,
                    $websiteCode
                )
            );
        }

        // Resolve authentication credentials.
        $authValues = $this->apiConfiguration->getAuthValues(
            $apiCode,
            $websiteCode
        );

        $authValue = $authController->execute(
            $authValues,
            $apiCode,
            $websiteCode
        );

        // Apply authentication prefix.
        $authPrefix = $this->apiConfiguration->getAuthPrefix(
            $apiCode,
            $websiteCode
        );

        if ($authPrefix !== null && $authPrefix !== '') {
            $authValue = $authPrefix . ' ' . $authValue;
        }

        $context[$authLocation] ??= [];
        $context[$authLocation][$authKey] = $authValue;

        return $context;
    }
}
