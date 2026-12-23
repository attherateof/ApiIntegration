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

namespace MageStack\ApiIntegration\Model\Cache\Endpoint;

use InvalidArgumentException;
use MageStack\ApiIntegration\Model\Cache\Key\IdentifierValidator;

/**
 * Validates endpoint identifiers and relative configuration paths;
 *
 * Class EndpointConfigurationInputValidator
 *
 * @namespace MageStack\ApiIntegration\Model\Cache\Endpoint
 */
class EndpointConfigurationInputValidator
{
    private const RELATIVE_PATH_PATTERN = '/^[a-zA-Z0-9_-]+(?:\\.[a-zA-Z0-9_-]+)*$/';

    public function __construct(private readonly IdentifierValidator $identifierValidator)
    {
    }

    /**
     * @throws InvalidArgumentException
     */
    public function validate(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $relativePath
    ): void {
        $this->identifierValidator->assertValid([
            'API code' => $apiCode,
            'Website code' => $websiteCode,
            'Endpoint code' => $endpointCode,
        ]);

        $this->validateRelativePath($relativePath);
    }

    private function validateRelativePath(string $relativePath): void
    {
        if ($relativePath === '' || !preg_match(self::RELATIVE_PATH_PATTERN, $relativePath)) {
            throw new InvalidArgumentException(
                sprintf('Invalid configuration relative path: %s', $relativePath)
            );
        }
    }
}
