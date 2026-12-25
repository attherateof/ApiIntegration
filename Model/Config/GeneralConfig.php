<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Config;

use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\PathBuilder;
use MageStack\ApiIntegration\Model\Cache\ApiConfigCache;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\ApiConfigResolver;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class GeneralConfig
{
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly PathBuilder $pathBuilder,
        private readonly ApiConfigResolver $configResolver,
        private readonly ApiConfigCache $configCache
    ) {
    }

    public function isEnabled(string $apiCode, string $websiteCode): bool
    {
        $value = $this->getValue(
            $this->pathBuilder->enabled($apiCode),
            $websiteCode
        );

        if ($value !== null) {
            return (bool)(int)$value;
        }

        return $this->configCache->get(
            $apiCode,
            $websiteCode,
            'enabled',
            fn(): bool => (bool)(
                $this->getWebsiteConfig($apiCode, $websiteCode)['enabled'] ?? false
            )
        );
    }

    public function getEnvironment(string $apiCode, string $websiteCode): string
    {
        $value = $this->getValue(
            $this->pathBuilder->environment($apiCode),
            $websiteCode
        );

        if ($value !== null && $value !== '') {
            return (string)$value;
        }

        return $this->configCache->get(
            $apiCode,
            $websiteCode,
            'environment',
            fn(): string => (string)(
                array_key_first(
                    $this->getWebsiteConfig($apiCode, $websiteCode)['environments'] ?? []
                ) ?? ''
            )
        );
    }

    public function getBaseUrl(string $apiCode, string $websiteCode): ?string
    {
        $environment = $this->getEnvironment($apiCode, $websiteCode);

        return $this->configCache->get(
            $apiCode,
            $websiteCode,
            'base_url_' . $environment,
            function () use ($apiCode, $websiteCode, $environment): ?string {
                $value = $this->getWebsiteConfig(
                    $apiCode,
                    $websiteCode
                )['environments'][$environment]['base_url'] ?? null;

                return $value !== null ? (string)$value : null;
            }
        );
    }

    private function getValue(string $path, string $websiteCode): mixed
    {
        $websiteCode = $websiteCode !== 'default' ? $websiteCode : null;

        $scope = $websiteCode
            ? ScopeInterface::SCOPE_WEBSITE
            : ScopeConfigInterface::SCOPE_TYPE_DEFAULT;

        return $this->scopeConfig->getValue($path, $scope, $websiteCode);
    }

    /**
     * @return array<string, mixed>
     */
    private function getWebsiteConfig(string $apiCode, string $websiteCode): array
    {
        return $this->configCache->get(
            $apiCode,
            $websiteCode,
            'website_config',
            fn(): array => $this->configResolver->getWebsiteConfig($apiCode, $websiteCode)
        );
    }
}
