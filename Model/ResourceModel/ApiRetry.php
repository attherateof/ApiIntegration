<?php

/**
 * Copyright (c) MageStack
 *
 * @category  MageStack
 * @package   MageStack_ApiIntegration
 * @author    Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license   MIT
 * @link      <your-repo-url>
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\ResourceModel;

use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Resource model for the API retry table;
 * Class ApiRetry
 *
 * @namespace MageStack\ApiIntegration\Model\ResourceModel
 */
class ApiRetry extends AbstractDb
{
    public const MAIN_TABLE = 'magestack_api_retry';

    /**
     * @var string
     */
    protected $_eventPrefix = 'magestack_api_retry_resource';

    /**
     * @inheritDoc
     */
    protected function _construct(): void
    {
        $this->_init(self::MAIN_TABLE, ApiRetryInterface::ENTITY_ID);
    }


    /**
     * Atomically claim a retry record for queue dispatch.
     */
    public function claimForQueue(int $retryId, string $currentTime): bool
    {
        $connection = $this->getConnection();

        $affectedRows = $connection->update(
            $this->getMainTable(),
            ['is_in_queue' => 1],
            [
                'entity_id = ?' => $retryId,
                'is_in_queue = ?' => 0,
                'is_max_attempt_exceeded = ?' => 0,
                'next_retry_at <= ?' => $currentTime,
            ]
        );

        return $affectedRows === 1;
    }

    /**
     * Atomically mark a retry record as consumed.
     */
    public function markConsumed(int $retryId, int $expectedAttempt): bool
    {
        $affectedRows = $this->getConnection()->update(
            $this->getMainTable(),
            ['is_in_queue' => 0],
            [
                'entity_id = ?' => $retryId,
                'is_in_queue = ?' => 1,
                'attempt = ?' => $expectedAttempt,
            ]
        );

        return $affectedRows === 1;
    }

    /**
     * Atomically mark a retry record as terminal.
     */
    public function markMaxAttemptExceeded(int $retryId, int $expectedAttempt): bool
    {
        $affectedRows = $this->getConnection()->update(
            $this->getMainTable(),
            [
                'next_retry_at' => null,
                'is_in_queue' => 0,
                'is_max_attempt_exceeded' => 1,
            ],
            [
                'entity_id = ?' => $retryId,
                'attempt = ?' => $expectedAttempt,
                'is_max_attempt_exceeded = ?' => 0,
            ]
        );

        return $affectedRows === 1;
    }

    public function atomicUpdate(
        array $data,
        int $retryId,
        int $expectedAttempt
    ): bool {
        $affectedRows = $this->getConnection()->update(
            $this->getMainTable(),
            $data,
            [
                'entity_id = ?' => $retryId,
                'attempt = ?' => $expectedAttempt,
                'is_max_attempt_exceeded = ?' => 0,
            ]
        );

        return $affectedRows === 1;
    }
}
