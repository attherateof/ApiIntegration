<?php
/**
 * Copyright (c) MageStack
 *
 * @category  MageStack
 * @package   MageStack_ApiIntegration
 * @author    Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license   MIT
 * @link      https://github.com/yourusername/SampleModule
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Config\Endpoint;

use MageStack\ApiIntegration\Model\Cache\EndpointConfigurationCache;
use UnexpectedValueException;

/**
 * Reads endpoint configuration values from the cache with strict type checks;
 *
 * Class EndpointValueReader
 *
 * @namespace MageStack\ApiIntegration\Model\Config\Endpoint
 */
class EndpointValueReader
{
    public function __construct(private readonly EndpointConfigurationCache $endpointConfigurationCache)
    {
    }

    public function getString(string $apiCode, string $websiteCode, string $endpointCode, string $path): string
    {
        $value = $this->read($apiCode, $websiteCode, $endpointCode, $path);

        if (!is_string($value)) {
            throw $this->typeMismatch($path, 'string', $value);
        }

        return $value;
    }

    public function getNullableString(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $path
    ): ?string {
        $value = $this->read($apiCode, $websiteCode, $endpointCode, $path);

        if ($value !== null && !is_string($value)) {
            throw $this->typeMismatch($path, '?string', $value);
        }

        return $value;
    }

    public function getBool(string $apiCode, string $websiteCode, string $endpointCode, string $path): bool
    {
        $value = $this->read($apiCode, $websiteCode, $endpointCode, $path);

        if (!is_bool($value)) {
            throw $this->typeMismatch($path, 'bool', $value);
        }

        return $value;
    }

    public function getInt(string $apiCode, string $websiteCode, string $endpointCode, string $path): int
    {
        $value = $this->read($apiCode, $websiteCode, $endpointCode, $path);

        if (!is_int($value)) {
            throw $this->typeMismatch($path, 'int', $value);
        }

        return $value;
    }

    public function getFloat(string $apiCode, string $websiteCode, string $endpointCode, string $path): float
    {
        $value = $this->read($apiCode, $websiteCode, $endpointCode, $path);

        if (!is_int($value) && !is_float($value)) {
            throw $this->typeMismatch($path, 'float', $value);
        }

        return (float) $value;
    }

    /**
     * @return array<int, int>
     */
    public function getIntList(string $apiCode, string $websiteCode, string $endpointCode, string $path): array
    {
        $value = $this->read($apiCode, $websiteCode, $endpointCode, $path);

        if (!is_array($value) || !array_is_list($value) || array_filter($value, 'is_int') !== $value) {
            throw $this->typeMismatch($path, 'list<int>', $value);
        }

        return $value;
    }

    private function read(string $apiCode, string $websiteCode, string $endpointCode, string $path): mixed
    {
        return $this->endpointConfigurationCache->get($apiCode, $websiteCode, $endpointCode, $path);
    }

    private function typeMismatch(string $path, string $expected, mixed $value): UnexpectedValueException
    {
        return new UnexpectedValueException(
            sprintf(
                'Endpoint configuration "%s" must be of type %s, %s given.',
                $path,
                $expected,
                get_debug_type($value)
            )
        );
    }
}
