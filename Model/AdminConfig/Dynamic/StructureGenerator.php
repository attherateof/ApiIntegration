<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_Integration
 * @author   Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license  MIT
 * @link     <module link>
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\AdminConfig\Dynamic;

use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\Source\Environments;

/**
 * Generates one system configuration group per API from the merged API configuration;
 *
 * Class StructureGenerator
 * @namespace MageStack\ApiIntegration\Model\AdminConfig\Dynamic
 */
class StructureGenerator
{
    private const CODE_PATTERN = '/^[a-z0-9_]+$/i';

    /**
     * @param FieldBuilder $fieldBuilder
     */
    public function __construct(
        private readonly FieldBuilder $fieldBuilder
    ) {
    }

    /**
     * @param array $config Merged configuration (root key "apis")
     * @return array<string, array<string, mixed>> Group arrays keyed by group id (the API code)
     * @throws LocalizedException
     */
    public function generate(array $config): array
    {
        $groups = [];
        $sortOrder = 10;
        foreach ($config['apis'] ?? [] as $apiCode => $api) {
            $apiCode = $this->assertCode((string)$apiCode);
            $groups[$apiCode] = $this->buildGroup($apiCode, (array)($api['websites'] ?? []), $sortOrder);
            $sortOrder += 10;
        }

        return $groups;
    }

    /**
     * The structure is cached once for every scope, so it covers the union of what any website defines;
     * which environments are offered in a given scope is decided later by Source\Environment.
     *
     * @param string $apiCode
     * @param array $websites Merged website configs keyed by website code
     * @param int $sortOrder
     * @return array<string, mixed>
     * @throws LocalizedException
     */
    private function buildGroup(string $apiCode, array $websitesConfig, int $sortOrder): array
    {
        $default = (array)($websitesConfig[Environments::DEFAULT_WEBSITE_CODE] ?? (reset($websitesConfig) ?: []));

        $authFields = [];
        foreach ($websitesConfig as $websiteConfig) {
            $authFields += (array)($websiteConfig['authentication']['configuration'] ?? []);
        }

        $position = 10;
        $fields = [
            'enabled' => $this->fieldBuilder->buildEnabled($apiCode, $default, $position),
            'environment' => $this->fieldBuilder->buildEnvironment($apiCode, $websitesConfig, $position += 10),
        ];

        foreach ($authFields as $fieldCode => $fieldConfig) {
            $field = $this->fieldBuilder->buildAuthentication(
                $apiCode,
                $this->assertCode((string)$fieldCode),
                (array)$fieldConfig,
                $position += 10
            );
            $fields[$field['id']] = $field;
        }

        return [
            'id' => $apiCode,
            'translate' => 'label',
            'type' => 'text',
            'sortOrder' => (string)$sortOrder,
            'showInDefault' => '1',
            'showInWebsite' => '1',
            'showInStore' => '1',
            'label' => (string)($default['title'] ?? $apiCode),
            'comment' => sprintf('Authentication type: %s', $default['authentication']['type'] ?? 'none'),
            'path' => PathBuilder::SECTION_ID,
            '_elementType' => 'group',
            'children' => $fields,
        ];
    }

    /**
     * Codes end up in config paths and HTML ids, so they are restricted to a safe alphabet.
     *
     * @throws LocalizedException
     */
    private function assertCode(string $code): string
    {
        if (preg_match(self::CODE_PATTERN, $code) !== 1) {
            throw new LocalizedException(
                __('Invalid code "%1": only letters, digits and underscores are allowed.', $code)
            );
        }

        return $code;
    }
}
