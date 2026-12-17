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
}
