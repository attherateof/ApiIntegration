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

namespace MageStack\ApiIntegration\Test\Unit\Model\Retry;

use MageStack\ApiIntegration\Api\ApiRetryRepositoryInterface;
use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;
use MageStack\ApiIntegration\Model\ApiRetryFactory;
use MageStack\ApiIntegration\Model\Retry\RecordManager;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\SerializerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests retry record consumption;
 *
 * Class RecordManagerTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Retry
 */
class RecordManagerTest extends TestCase
{
    /**
     * Clear the queued flag on an existing record;
     *
     * @return void
     */
    public function testConsumedByIdClearsQueuedFlag(): void
    {
        $apiRetry = $this->createMock(ApiRetryInterface::class);
        $apiRetryFactory = $this->createStub(ApiRetryFactory::class);
        $apiRetryRepository = $this->createMock(ApiRetryRepositoryInterface::class);
        $serializer = $this->createStub(SerializerInterface::class);

        $apiRetry->expects(self::once())
            ->method('getIsInQueue')
            ->willReturn(true);
        $apiRetry->expects(self::once())
            ->method('getAttempt')
            ->willReturn(1);
        $apiRetry->expects(self::once())
            ->method('setIsInQueue')
            ->with(false)
            ->willReturnSelf();
        $apiRetryRepository->expects(self::once())
            ->method('getById')
            ->with(42)
            ->willReturn($apiRetry);
        $apiRetryRepository->expects(self::once())
            ->method('save')
            ->with($apiRetry)
            ->willReturn($apiRetry);

        $recordManager = new RecordManager(
            $apiRetryFactory,
            $apiRetryRepository,
            $serializer
        );

        $recordManager->consumedById(42, 1);
    }

    /**
     * Ignore an already deleted retry record;
     *
     * @return void
     */
    public function testConsumedByIdDoesNotFailWhenRecordWasAlreadyDeleted(): void
    {
        $apiRetryFactory = $this->createStub(ApiRetryFactory::class);
        $apiRetryRepository = $this->createMock(ApiRetryRepositoryInterface::class);
        $serializer = $this->createStub(SerializerInterface::class);

        $apiRetryRepository->expects(self::once())
            ->method('getById')
            ->with(42)
            ->willThrowException(new NoSuchEntityException(__('Retry not found.')));
        $apiRetryRepository->expects(self::never())->method('save');

        $recordManager = new RecordManager(
            $apiRetryFactory,
            $apiRetryRepository,
            $serializer
        );

        $recordManager->consumedById(42, 1);
    }

    /**
     * Do not release a newer retry attempt;
     *
     * @return void
     */
    public function testConsumedByIdDoesNotReleaseDifferentAttempt(): void
    {
        $apiRetry = $this->createMock(ApiRetryInterface::class);
        $apiRetryFactory = $this->createStub(ApiRetryFactory::class);
        $apiRetryRepository = $this->createMock(ApiRetryRepositoryInterface::class);
        $serializer = $this->createStub(SerializerInterface::class);

        $apiRetry->expects(self::once())
            ->method('getAttempt')
            ->willReturn(2);
        $apiRetry->expects(self::never())->method('getIsInQueue');
        $apiRetry->expects(self::never())->method('setIsInQueue');
        $apiRetryRepository->expects(self::once())
            ->method('getById')
            ->with(42)
            ->willReturn($apiRetry);
        $apiRetryRepository->expects(self::never())->method('save');

        $recordManager = new RecordManager(
            $apiRetryFactory,
            $apiRetryRepository,
            $serializer
        );

        $recordManager->consumedById(42, 1);
    }
}
