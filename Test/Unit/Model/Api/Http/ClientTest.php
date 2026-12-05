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

namespace MageStack\ApiIntegration\Test\Unit\Model\Api\Http;

use Laminas\Http\Client as LaminasClient;
use Laminas\Http\Response as LaminasResponse;
use Magento\Framework\HTTP\LaminasClientFactory;
use Magento\Framework\Serialize\SerializerInterface;
use MageStack\ApiIntegration\Model\Api\CallIdGenerator;
use MageStack\ApiIntegration\Model\Api\Log;
use MageStack\ApiIntegration\Model\Api\Http\Client;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Sends HTTP requests and maps responses or transport failures;
 *
 * Class ClientTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Api\Http
 */
#[CoversClass(Client::class)]
class ClientTest extends TestCase
{
    public function testSendsRequestAndDecodesResponse(): void
    {
        $response = new LaminasResponse();
        $response->setStatusCode(202);
        $response->setContent('{"accepted":true}');

        $httpClient = $this->createMock(LaminasClient::class);
        $httpClient->expects(self::once())->method('setUri')->with('https://api.example/orders');
        $httpClient->expects(self::once())->method('setMethod')->with('POST');
        $httpClient->expects(self::once())->method('setRawBody')->with('{"order_id":7}');
        $httpClient->expects(self::once())->method('setHeaders')
            ->with(['Content-Type' => 'application/json']);
        $httpClient->method('send')->willReturn($response);

        $factory = $this->createMock(LaminasClientFactory::class);
        $factory->expects(self::once())->method('create')->willReturn($httpClient);
        $serializer = $this->createMock(SerializerInterface::class);
        $serializer->expects(self::once())->method('serialize')
            ->with(['order_id' => 7])
            ->willReturn('{"order_id":7}');
        $serializer->expects(self::once())->method('unserialize')
            ->with('{"accepted":true}')
            ->willReturn(['accepted' => true]);
        $logger = $this->createMock(Log::class);
        $logger->expects(self::once())->method('logRequest');
        $logger->expects(self::once())->method('logResponse');
        $callIdGenerator = $this->createStub(CallIdGenerator::class);
        $callIdGenerator->method('generate')->willReturn('call-123');

        $result = (new Client($factory, $serializer, $logger, $callIdGenerator))->send(
            'POST',
            'https://api.example/orders',
            5,
            [],
            ['order_id' => 7]
        );

        self::assertSame('call-123', $result['api_call_id']);
        self::assertSame(202, $result['status_code']);
        self::assertSame(['accepted' => true], $result['data']);
    }

    public function testLogsAndRethrowsTransportFailure(): void
    {
        $httpClient = $this->createMock(LaminasClient::class);
        $httpClient->expects(self::once())->method('send')
            ->willThrowException(new RuntimeException('Connection failed.'));
        $factory = $this->createStub(LaminasClientFactory::class);
        $factory->method('create')->willReturn($httpClient);
        $logger = $this->createMock(Log::class);
        $logger->expects(self::once())->method('logRequest');
        $logger->expects(self::once())->method('logResponse');
        $callIdGenerator = $this->createStub(CallIdGenerator::class);
        $callIdGenerator->method('generate')->willReturn('call-123');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Connection failed.');

        (new Client(
            $factory,
            $this->createStub(SerializerInterface::class),
            $logger,
            $callIdGenerator
        ))->send('GET', 'https://api.example/orders', 5);
    }
}
