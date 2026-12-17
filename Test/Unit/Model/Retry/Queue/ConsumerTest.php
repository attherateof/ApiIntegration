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

namespace MageStack\ApiIntegration\Test\Unit\Model\Retry\Queue;

use MageStack\ApiIntegration\Api\ApiRequestInterface;
use MageStack\ApiIntegration\Api\ApiRequestInterfaceFactory;
use MageStack\ApiIntegration\Api\ApiServiceInterface;
use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;
use MageStack\ApiIntegration\Model\Retry\Queue\Consumer;
use MageStack\ApiIntegration\Model\Retry\RecordManager;
use Magento\Framework\Serialize\SerializerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Tests retry queue consumer state updates;
 *
 * Class ConsumerTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Retry\Queue
 */
class ConsumerTest extends TestCase
{
    /**
     * Mark the retry record consumed when API execution fails;
     *
     * @return void
     */
    public function testMarksRetryConsumedWhenApiExecutionFails(): void
    {
        $apiService = $this->createMock(ApiServiceInterface::class);
        $apiRequestFactory = $this->createMock(ApiRequestInterfaceFactory::class);
        $serializer = $this->createMock(SerializerInterface::class);
        $retryRecordManager = $this->createMock(RecordManager::class);
        $logger = $this->createMock(LoggerInterface::class);
        $retry = $this->createStub(ApiRetryInterface::class);
        $apiRequest = $this->createStub(ApiRequestInterface::class);

        $retry->method('getEntityId')->willReturn(42);
        $retry->method('getApiCode')->willReturn('catalog');
        $retry->method('getWebsiteCode')->willReturn('main');
        $retry->method('getEndpointCode')->willReturn('item');
        $retry->method('getAttempt')->willReturn(1);
        $retry->method('getHeaders')->willReturn('{}');
        $retry->method('getBody')->willReturn('{}');
        $retry->method('getQuery')->willReturn('{}');
        $retry->method('getUriParams')->willReturn('{}');
        $retry->method('getApplyAuth')->willReturn(true);

        $serializer->expects(self::exactly(4))
            ->method('unserialize')
            ->willReturnOnConsecutiveCalls([], [], [], []);

        $apiRequest->method('setApiCode')->willReturnSelf();
        $apiRequest->method('setWebsiteCode')->willReturnSelf();
        $apiRequest->method('setEndpointCode')->willReturnSelf();
        $apiRequest->method('setHeaders')->willReturnSelf();
        $apiRequest->method('setBody')->willReturnSelf();
        $apiRequest->method('setQuery')->willReturnSelf();
        $apiRequest->method('setUriParams')->willReturnSelf();
        $apiRequest->method('setRetryId')->willReturnSelf();
        $apiRequest->method('setAttempt')->willReturnSelf();
        $apiRequest->method('setApplyAuth')->willReturnSelf();

        $apiRequestFactory->expects(self::once())
            ->method('create')
            ->willReturn($apiRequest);
        $apiService->expects(self::once())
            ->method('execute')
            ->with($apiRequest)
            ->willThrowException(new RuntimeException('Request failed.'));
        $logger->expects(self::once())->method('critical');
        $retryRecordManager->expects(self::once())
            ->method('consumedById')
            ->with(42, 1);

        $consumer = new Consumer(
            $apiService,
            $apiRequestFactory,
            $serializer,
            $retryRecordManager,
            $logger
        );

        $consumer->process($retry);
    }
}
