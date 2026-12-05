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

namespace MageStack\ApiIntegration\Test\Unit\Model;

use MageStack\ApiIntegration\Model\Api\AuthApplier;
use MageStack\ApiIntegration\Model\Api\EndpointExecutor;
use MageStack\ApiIntegration\Model\ApiService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Verifies endpoint service delegation and endpoint guard behavior;
 *
 * Class ApiServiceTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model
 */
#[CoversClass(ApiService::class)]
class ApiServiceTest extends TestCase
{
    public function testDelegatesSuccessfulExecutionAfterCheckingEndpoint(): void
    {
        $executor = $this->createMock(EndpointExecutor::class);
        $executor->expects(self::once())
            ->method('assertEnabled')
            ->with('orders', 'default', 'create');
        $executor->expects(self::once())
            ->method('execute')
            ->with('orders', 'default', 'create', ['id' => 1], 2, false)
            ->willReturn(['status_code' => 201]);

        $service = new ApiService($executor, $this->createStub(AuthApplier::class));

        self::assertSame(
            ['status_code' => 201],
            $service->execute('orders', 'default', 'create', ['id' => 1], 2, false)
        );
    }

    public function testDoesNotExecuteWhenEndpointCheckFails(): void
    {
        $executor = $this->createMock(EndpointExecutor::class);
        $executor->expects(self::once())
            ->method('assertEnabled')
            ->willThrowException(new RuntimeException('Endpoint is disabled.'));
        $executor->expects(self::never())->method('execute');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Endpoint is disabled.');

        (new ApiService($executor, $this->createStub(AuthApplier::class)))
            ->execute('orders', 'default', 'create');
    }
}
