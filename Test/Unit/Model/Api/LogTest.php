<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license  MIT
 * @link     https://github.com/attherateof/MagentoDocker
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Test\Unit\Model\Api;

use MageStack\ApiIntegration\Model\Api\Log;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Verifies sensitive request and response data redaction;
 *
 * Class LogTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Api
 */
#[CoversClass(Log::class)]
class LogTest extends TestCase
{
    public function testLogsSafeDataAndRedactsSensitiveNestedFields(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())
            ->method('info')
            ->with(self::callback(static function (string $message): bool {
                $payload = json_decode($message, true);

                return $payload['type'] === 'API REQUEST'
                    && $payload['data']['url'] === 'https://example.test'
                    && $payload['data']['body']['password'] === '********'
                    && $payload['data']['body']['safe'] === 'visible';
            }));

        (new Log($logger))->logRequest('call-1', [
            'url' => 'https://example.test',
            'body' => ['password' => 'do-not-log', 'safe' => 'visible'],
        ]);
    }

    public function testRedactsSensitiveValuesInRawQueryStrings(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('info')
            ->with(self::callback(static function (string $message): bool {
                return str_contains($message, 'token=********')
                    && !str_contains($message, 'token=secret');
            }));

        (new Log($logger))->logResponse('call-2', ['body' => 'token=secret&state=ok']);
    }
}
