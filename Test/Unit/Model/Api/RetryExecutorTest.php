<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package MageStack_ApiIntegration
 * @author Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license MIT
 * @link https://github.com/attherateof/MagentoDocker
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Test\Unit\Model\Api;

use MageStack\ApiIntegration\Api\ApiRequestInterface;
use MageStack\ApiIntegration\Api\ApiRetryRepositoryInterface;
use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;
use MageStack\ApiIntegration\Model\Api\RetryExecutor;
use MageStack\ApiIntegration\Model\ApiConfigService;
use MageStack\ApiIntegration\Model\ApiRetryFactory;
use MageStack\ApiIntegration\Model\Retry\RetryTimeCalculator;
use Magento\Framework\Serialize\SerializerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Verifies retry scheduling and terminal response handling;
 *
 * Class RetryExecutorTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\Api
 */
class RetryExecutorTest extends TestCase
{
    /** @var ApiConfigService */
    private ApiConfigService $endpointConfiguration;

    /** @var ApiRetryFactory */
    private ApiRetryFactory $apiRetryFactory;

    /** @var ApiRetryRepositoryInterface */
    private ApiRetryRepositoryInterface $apiRetryRepository;

    /** @var RetryTimeCalculator */
    private RetryTimeCalculator $retryTimeCalculator;

    /** @var SerializerInterface */
    private SerializerInterface $serializer;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    protected function setUp(): void
    {
        $this->endpointConfiguration = $this->createMock(ApiConfigService::class);
        $this->apiRetryFactory = $this->createStub(ApiRetryFactory::class);
        $this->apiRetryRepository = $this->createMock(ApiRetryRepositoryInterface::class);
        $this->retryTimeCalculator = $this->createStub(RetryTimeCalculator::class);
        $this->serializer = $this->createStub(SerializerInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
    }

    public function testSchedulesRetryWithIncrementedAttemptAndRequestContext(): void
    {
        $apiRequest = $this->createApiRequest();
        $apiRetry = $this->createMock(ApiRetryInterface::class);

        $this->apiRetryFactory = $this->createMock(ApiRetryFactory::class);
        $this->retryTimeCalculator = $this->createMock(RetryTimeCalculator::class);
        $this->serializer = $this->createMock(SerializerInterface::class);
        $this->configureRetryEnabled();
        $apiRetry->expects(self::once())->method('setApiCode')->with('example')->willReturnSelf();
        $apiRetry->expects(self::once())->method('setWebsiteCode')->with('base')->willReturnSelf();
        $apiRetry->expects(self::once())->method('setEndpointCode')->with('fetch')->willReturnSelf();
        $apiRetry->expects(self::once())->method('setHeaders')->with('serialized')->willReturnSelf();
        $apiRetry->expects(self::once())->method('setBody')->with('serialized')->willReturnSelf();
        $apiRetry->expects(self::once())->method('setQuery')->with('serialized')->willReturnSelf();
        $apiRetry->expects(self::once())->method('setUriParams')->with('serialized')->willReturnSelf();
        $apiRetry->expects(self::once())->method('setAttempt')->with(1)->willReturnSelf();
        $apiRetry->expects(self::once())->method('setApplyAuth')->with(true)->willReturnSelf();
        $apiRetry->expects(self::once())->method('setNextRetryAt')->with('2026-12-17 10:00:00')->willReturnSelf();
        $apiRetry->expects(self::once())->method('setIsMaxAttemptExceeded')->with(false)->willReturnSelf();
        $apiRetry->expects(self::once())->method('setIsInQueue')->with(false)->willReturnSelf();
        $apiRetry->expects(self::once())->method('getEntityId')->willReturn(42);

        $this->apiRetryFactory->expects(self::once())->method('create')->willReturn($apiRetry);
        $this->retryTimeCalculator->expects(self::once())
            ->method('calculate')
            ->with(30, 2.0, 1)
            ->willReturn('2026-12-17 10:00:00');
        $this->serializer->expects(self::exactly(4))->method('serialize')->willReturn('serialized');
        $this->apiRetryRepository->expects(self::once())->method('save')->with($apiRetry);
        $this->logger->expects(self::once())->method('info');

        $this->createExecutor()->execute($apiRequest, ['status_code' => 503]);
    }

    public function testSuccessfulResponseDeletesExistingRetry(): void
    {
        $apiRequest = $this->createApiRequest(42);

        $this->apiRetryRepository->expects(self::once())->method('deleteById')->with(42);
        $this->endpointConfiguration->expects(self::never())->method('isEndpointRetryEnabled');
        $this->logger->expects(self::never())->method('info');

        $this->createExecutor()->execute($apiRequest, ['status_code' => 204]);
    }

    public function testNonRetryableResponseDeletesExistingRetry(): void
    {
        $apiRequest = $this->createApiRequest(42);
        $this->configureRetryEnabled(false, false);

        $this->apiRetryRepository->expects(self::once())->method('deleteById')->with(42);
        $this->logger->expects(self::once())->method('info');

        $this->createExecutor()->execute($apiRequest, ['status_code' => 400]);
    }

    public function testMarksExistingRetryWhenMaximumAttemptIsReached(): void
    {
        $apiRequest = $this->createApiRequest(42, 3);
        $apiRetry = $this->createMock(ApiRetryInterface::class);
        $this->configureRetryEnabled(true, false);

        $apiRetry->expects(self::once())->method('setNextRetryAt')->with(null)->willReturnSelf();
        $apiRetry->expects(self::once())->method('setIsInQueue')->with(false)->willReturnSelf();
        $apiRetry->expects(self::once())->method('setIsMaxAttemptExceeded')->with(true)->willReturnSelf();
        $this->apiRetryRepository->expects(self::once())->method('getById')->with(42)->willReturn($apiRetry);
        $this->apiRetryRepository->expects(self::once())->method('save')->with($apiRetry);
        $this->logger->expects(self::once())->method('warning');

        $this->createExecutor()->execute($apiRequest, ['status_code' => 503]);
    }

    /**
     * Configure retry policy values for a retryable response.
     *
     * @param bool $includeAttemptSettings
     * @param bool $includeScheduleSettings
     * @return void
     */
    private function configureRetryEnabled(
        bool $includeAttemptSettings = true,
        bool $includeScheduleSettings = true
    ): void {
        $this->endpointConfiguration->expects(self::once())
            ->method('isEndpointRetryEnabled')
            ->willReturn(true);
        $this->endpointConfiguration->expects(self::once())
            ->method('getEndpointRetryHttpCodes')
            ->willReturn([503]);

        if ($includeAttemptSettings) {
            $this->endpointConfiguration->expects(self::once())
                ->method('getEndpointRetryMaxAttempts')
                ->willReturn(3);
        }

        if ($includeScheduleSettings) {
            $this->endpointConfiguration->expects(self::once())
                ->method('getEndpointRetryBackoffMultiplier')
                ->willReturn(2.0);
            $this->endpointConfiguration->expects(self::once())
                ->method('getEndpointRetryInitialDelay')
                ->willReturn(30.0);
        }
    }

    /**
     * @param int|null $retryId
     * @param int $attempt
     * @return ApiRequestInterface
     */
    private function createApiRequest(?int $retryId = null, int $attempt = 0): ApiRequestInterface
    {
        $apiRequest = $this->createStub(ApiRequestInterface::class);
        $apiRequest->method('getApiCode')->willReturn('example');
        $apiRequest->method('getWebsiteCode')->willReturn('base');
        $apiRequest->method('getEndpointCode')->willReturn('fetch');
        $apiRequest->method('getRetryId')->willReturn($retryId);
        $apiRequest->method('getAttempt')->willReturn($attempt);
        $apiRequest->method('getContextHeaders')->willReturn(['X-Test' => 'value']);
        $apiRequest->method('getContextBody')->willReturn(['key' => 'value']);
        $apiRequest->method('getContextQuery')->willReturn(['page' => 1]);
        $apiRequest->method('getContextUriParams')->willReturn(['id' => 1]);
        $apiRequest->method('shouldApplyAuth')->willReturn(true);

        return $apiRequest;
    }

    /**
     * @return RetryExecutor
     */
    private function createExecutor(): RetryExecutor
    {
        return new RetryExecutor(
            $this->endpointConfiguration,
            $this->apiRetryFactory,
            $this->apiRetryRepository,
            $this->retryTimeCalculator,
            $this->serializer,
            $this->logger
        );
    }
}
