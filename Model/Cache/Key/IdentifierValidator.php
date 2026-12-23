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

namespace MageStack\ApiIntegration\Model\Cache\Key;

use InvalidArgumentException;

/**
 * Validates api, website and endpoint identifiers before they are used in cache keys;
 *
 * Class IdentifierValidator
 *
 * @namespace MageStack\ApiIntegration\Model\Cache\Key
 */
class IdentifierValidator
{
    private const IDENTIFIER_PATTERN = '/^[a-zA-Z0-9_-]+$/';

    /**
     * @param array<string, string> $identifiers Label => value.
     * @throws InvalidArgumentException
     */
    public function assertValid(array $identifiers): void
    {
        foreach ($identifiers as $label => $value) {
            if ($value === '' || !preg_match(self::IDENTIFIER_PATTERN, $value)) {
                throw new InvalidArgumentException(sprintf('Invalid %s: %s', $label, $value));
            }
        }
    }
}
