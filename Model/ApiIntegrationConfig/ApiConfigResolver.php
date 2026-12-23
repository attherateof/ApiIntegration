<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig;

use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\Source\Environments;

class ApiConfigResolver
{
    public function __construct(
        private readonly ConfigProvider $configProvider
    ) {}

    /**
     * Resolve merged website configuration.
     *
     * @return array<string, mixed>
     */
    public function getWebsiteConfig(
        string $apiCode,
        string $websiteCode
    ): array {
        $websites = $this->configProvider->resolve()['apis'][$apiCode]['websites'] ?? [];

        if (!is_array($websites)) {
            return [];
        }

        $defaultConfig = $websites[Environments::DEFAULT_WEBSITE_CODE] ?? [];

        $websiteConfig = $websiteCode === Environments::DEFAULT_WEBSITE_CODE
            ? []
            : ($websites[$websiteCode] ?? []);

        if (!is_array($defaultConfig) || !is_array($websiteConfig)) {
            return [];
        }

        return [
            'enabled' => $websiteConfig['enabled']
                ?? $defaultConfig['enabled']
                ?? false,

            'environments' => array_replace_recursive(
                $defaultConfig['environments'] ?? [],
                $websiteConfig['environments'] ?? []
            ),

            'authentication' => array_replace_recursive(
                $defaultConfig['authentication'] ?? [],
                $websiteConfig['authentication'] ?? []
            ),
        ];
    }

    /**
     * Resolve an optional resilience configuration value.
     *
     * Resolution priority:
     * 1. Website endpoint configuration.
     * 2. Website configuration.
     * 3. Default website endpoint configuration.
     * 4. Default website configuration.
     */
    public function getResilienceValue(
        string $apiCode,
        string $websiteCode,
        string $section,
        string $key,
        ?string $endpointCode = null
    ): mixed {
        $websites = $this->configProvider->resolve()['apis'][$apiCode]['websites'] ?? [];

        if (!is_array($websites)) {
            return null;
        }

        $defaultWebsite = $websites[Environments::DEFAULT_WEBSITE_CODE] ?? [];

        $website = $websiteCode === Environments::DEFAULT_WEBSITE_CODE
            ? []
            : ($websites[$websiteCode] ?? []);

        if (!is_array($defaultWebsite) || !is_array($website)) {
            return null;
        }

        $sources = [];

        if ($endpointCode !== null) {
            $sources[] = $website['endpoints'][$endpointCode][$section] ?? [];
        }

        $sources[] = $website[$section] ?? [];

        if ($endpointCode !== null) {
            $sources[] = $defaultWebsite['endpoints'][$endpointCode][$section] ?? [];
        }

        $sources[] = $defaultWebsite[$section] ?? [];

        foreach ($sources as $configuration) {
            if (
                is_array($configuration)
                && array_key_exists($key, $configuration)
                && $configuration[$key] !== null
            ) {
                return $configuration[$key];
            }
        }

        return null;
    }
}
