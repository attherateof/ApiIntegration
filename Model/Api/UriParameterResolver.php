<?php
/**
 * MageStack
 *
 * @category  MageStack
 * @package   MageStack_ApiIntegration
 * @author    Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license   MIT
 * @link      https://github.com/attherateof/MagentoDocker
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use Magento\Framework\Exception\LocalizedException;
use RuntimeException;

/**
 * Resolves named URI parameters in endpoint URLs;
 *
 * Class UriParameterResolver
 *
 * @namespace MageStack\ApiIntegration\Model\Api
 */
class UriParameterResolver
{
    /**
     * Replace URL placeholders with URL-encoded request URI parameters;
     *
     * @param string $url
     * @param array<string, mixed> $uriParams
     * @return string
     * @throws LocalizedException If a placeholder has no scalar replacement value.
     * @throws RuntimeException If placeholder substitution fails.
     */
    public function resolve(string $url, array $uriParams): string
    {
        $resolvedUrl = preg_replace_callback(
            '/\{([^{}]+)\}/',
            static function (array $matches) use ($uriParams): string {
                $parameterName = $matches[1];
                $parameterValue = $uriParams[$parameterName] ?? null;

                if (!array_key_exists($parameterName, $uriParams) || !is_scalar($parameterValue)) {
                    throw new LocalizedException(__(
                        'URI parameter "%1" is missing or invalid for the endpoint URL.',
                        $parameterName
                    ));
                }

                return rawurlencode((string) $parameterValue);
            },
            $url
        );

        if ($resolvedUrl === null) {
            throw new RuntimeException('Unable to resolve URI parameters in endpoint URL.');
        }

        return $resolvedUrl;
    }
}
