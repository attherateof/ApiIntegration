<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\AdminConfig\Dynamic\Source;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\InvalidArgumentException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Provides environment options for an API configuration.
 *
 * THis code will work in admin area only.
 *
 * Website-specific environments override default environments
 * with the same environment code.
 */
class Environments
{
    public const DEFAULT_WEBSITE_CODE = 'default';

    public function __construct(
        private readonly RequestInterface $request,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * Return available environment options for the current scope.
     *
     * @param string $apiCode
     * @param array $websitesConfig
     * @return array<int, array{value: string, label: string}>
     * @throws InvalidArgumentException
     */
    public function toOptionArray(
        string $apiCode,
        array $websitesConfig = []
    ): array {
        if ($websitesConfig === []) {
            throw new InvalidArgumentException(
                __('No website configuration provided for API "%1".', $apiCode)
            );
        }

        $websiteCode = $this->getCurrentWebsiteCode();

        $defaultEnvironments = $this->getEnvironments(
            $websitesConfig,
            self::DEFAULT_WEBSITE_CODE
        );

        $websiteEnvironments = $websiteCode === self::DEFAULT_WEBSITE_CODE
            ? []
            : $this->getEnvironments($websitesConfig, $websiteCode);

        // Website-specific values override matching default environments.
        $environments = array_replace(
            $defaultEnvironments,
            $websiteEnvironments
        );

        return $this->buildOptions($environments);
    }

    /**
     * Retrieve environments for a website.
     */
    private function getEnvironments(
        array $websitesConfig,
        string $websiteCode
    ): array {
        $environments = $websitesConfig[$websiteCode]['environments'] ?? [];

        return is_array($environments) ? $environments : [];
    }

    /**
     * Build environment options.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function buildOptions(array $environments): array
    {
        $options = [];

        foreach ($environments as $code => $environment) {
            if (!is_array($environment)) {
                continue;
            }

            $code = (string) $code;
            $baseUrl = (string) ($environment['base_url'] ?? '');

            $options[] = [
                'value' => $code,
                'label' => $this->formatLabel($code, $baseUrl),
            ];
        }

        return $options;
    }

    /**
     * Resolve website code from the current admin configuration scope.
     */
    private function getCurrentWebsiteCode(): string
    {
        try {
            $storeCode = (string)$this->request->getParam('store');

            if ($storeCode !== '') {
                return (string) $this->storeManager
                    ->getStore($storeCode)
                    ->getWebsite()
                    ->getCode();
            }

            $websiteCode = (string)$this->request->getParam('website');

            if ($websiteCode !== '') {
                return (string) $this->storeManager
                    ->getWebsite($websiteCode)
                    ->getCode();
            }
        } catch (NoSuchEntityException) {
            // Invalid scope: use default environments.
        }

        return self::DEFAULT_WEBSITE_CODE;
    }

    /**
     * Format environment label.
     */
    private function formatLabel(
        string $code,
        string $baseUrl
    ): string {
        $label = strlen($code) <= 3
            ? strtoupper($code)
            : ucfirst($code);

        return $baseUrl !== ''
            ? sprintf('%s (%s)', $label, $baseUrl)
            : $label;
    }
}
