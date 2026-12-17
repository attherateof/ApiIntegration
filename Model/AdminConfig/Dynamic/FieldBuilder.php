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

use Magento\Config\Model\Config\Backend\Encrypted;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\Source\Environments;

/**
 * Builds the system configuration field arrays (enabled, environment, authentication) for one API;
 *
 * Class FieldBuilder
 * @namespace MageStack\ApiIntegration\Model\AdminConfig\Dynamic
 */
class FieldBuilder
{
    /**
     * @param PathBuilder $pathBuilder
     */
    public function __construct(
        private readonly PathBuilder $pathBuilder,
        private readonly Environments $environments
    ) {
    }

    /**
     * @param string $apiCode
     * @param array $config Default website config (supplies the initial state)
     * @param int $sortOrder
     * @return array<string, mixed>
     */
    public function buildEnabled(string $apiCode, array $config, int $sortOrder): array
    {
        $options = [
            ['value' => '1', 'label' => 'Enabled'],
            ['value' => '0', 'label' => 'Disabled'],
        ];
        if (!($config['enabled'] ?? false)) {
            // Unsaved selects display their first option, so lead with the configured default.
            $options = array_reverse($options);
        }

        return $this->base('enabled', $apiCode, 'select', 'Status', $sortOrder)
            + [
                'config_path' => $this->pathBuilder->enabled($apiCode),
                'options' => ['option' => $options],
            ];
    }

    /**
     * The options are resolved per scope when the page renders (see Source\Environment).
     *
     * @param string $apiCode
     * @param array $websitesConfig
     * @param int $sortOrder
     * @return array<string, mixed>
     */
    public function buildEnvironment(string $apiCode, array $websitesConfig, int $sortOrder): array
    {
        return $this->base('environment', $apiCode, 'select', 'Environment', $sortOrder)
            + [
                'config_path' => $this->pathBuilder->environment($apiCode),
                'options' => ['option' => $this->environments->toOptionArray($apiCode, $websitesConfig)],
            ];
    }

    /**
     * Builds one authentication input shared by all environments.
     *
     * @param string $apiCode
     * @param string $fieldCode
     * @param array $fieldConfig The field's definition (label, type, encrypted)
     * @param int $sortOrder
     * @return array<string, mixed>
     */
    public function buildAuthentication(
        string $apiCode,
        string $fieldCode,
        array $fieldConfig,
        int $sortOrder
    ): array {
        $encrypted = (bool)($fieldConfig['encrypted'] ?? false);
        $type = $encrypted ? 'obscure' : (string)($fieldConfig['type'] ?? 'text');

        $structure = $this->base(
            $fieldCode,
            $apiCode,
            $type,
            (string)($fieldConfig['label'] ?? $fieldCode),
            $sortOrder
        );
        $structure['config_path'] = $this->pathBuilder->authentication($apiCode, $fieldCode);
        if ($encrypted) {
            $structure['backend_model'] = Encrypted::class;
        }

        return $structure;
    }

    /**
     * Attributes shared by generated fields: visible in default, website and store scope, so Magento's
     * own scope switcher, "Use Default Value" checkboxes and value inheritance apply.
     *
     * @param string $id
     * @param string $apiCode
     * @param string $type
     * @param string $label
     * @param int $sortOrder
     * @return array<string, mixed>
     */
    private function base(string $id, string $apiCode, string $type, string $label, int $sortOrder): array
    {
        return [
            'id' => $id,
            'translate' => 'label',
            'type' => $type,
            'sortOrder' => (string)$sortOrder,
            'showInDefault' => '1',
            'showInWebsite' => '1',
            'showInStore' => '0',
            'label' => $label,
            'path' => PathBuilder::SECTION_ID . '/' . $apiCode,
            '_elementType' => 'field',
        ];
    }
}
