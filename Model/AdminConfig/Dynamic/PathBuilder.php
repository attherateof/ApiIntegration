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

/**
 * Builds the core_config_data paths; the scope (default, website, store) is stored in the table's scope columns, not in the path;
 *
 * Class PathBuilder
 * @namespace MageStack\ApiIntegration\Model\AdminConfig\Dynamic
 */
class PathBuilder
{
    public const SECTION_ID = 'api_integration';
    public const ROOT_PATH = 'api_integration';

    public function enabled(string $apiCode): string
    {
        return $this->join($apiCode, 'enabled');
    }

    public function environment(string $apiCode): string
    {
        return $this->join($apiCode, 'environment');
    }

    public function authentication(string $apiCode, string $fieldCode): string
    {
        return $this->join($apiCode, $fieldCode);
    }

    private function join(string ...$segments): string
    {
        return self::ROOT_PATH . '/' . implode('/', $segments);
    }
}
