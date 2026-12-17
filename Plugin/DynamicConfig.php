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

namespace MageStack\ApiIntegration\Plugin;

use Magento\Config\Model\Config\Structure\Data;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\ConfigProvider;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\PathBuilder;
use MageStack\ApiIntegration\Model\AdminConfig\Dynamic\StructureGenerator;
use Psr\Log\LoggerInterface;

/**
 * Injects the config-driven groups and fields into the system configuration structure before it is merged;
 *
 * Class DynamicConfig
 * @namespace MageStack\ApiIntegration\Plugin
 */
class DynamicConfig
{
    /**
     * @param ConfigProvider $configProvider
     * @param StructureGenerator $structureGenerator
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ConfigProvider $configProvider,
        private readonly StructureGenerator $structureGenerator,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Adds the generated groups to this module's section before Magento merges the structure.
     *
     * @param Data $subject
     * @param array $config
     * @return array<int, array<string, mixed>>
     */
    public function beforeMerge(Data $subject, array $config): array
    {
        $sectionId = PathBuilder::SECTION_ID;

        if (isset($config['config']['system']['sections'][$sectionId])) {
            $section = &$config['config']['system']['sections'][$sectionId];
        } elseif (isset($config['sections'][$sectionId])) {
            $section = &$config['sections'][$sectionId];
        } else {
            return [$config];
        }

        try {
            $apiConfig = $this->configProvider->resolve();
            $groups = $this->structureGenerator->generate($apiConfig);
            $section['children'] = array_replace($section['children'] ?? [], $groups);
        } catch (\Throwable $e) {
            // A broken definition must never take the whole System Configuration area down.
            $this->logger->error(
                '[MageStack][ApiIntegration][Structure] Failed to build the dynamic API configuration structure.',
                [
                    'error_message' => $e->getMessage(),
                    'stack_trace' => $e->getTraceAsString(),
                ]
            );
        }

        return [$config];
    }
}
