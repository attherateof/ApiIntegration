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

namespace MageStack\ApiIntegration\Model\ResourceModel\ApiRetry;

use MageStack\ApiIntegration\Api\Data\ApiRetryInterface;
use MageStack\ApiIntegration\Model\ApiRetry as ApiRetryModel;
use MageStack\ApiIntegration\Model\ResourceModel\ApiRetry as ApiRetryResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Collection of stored API retry requests;
 * Class Collection
 *
 * @namespace MageStack\ApiIntegration\Model\ResourceModel\ApiRetry
 */
class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = ApiRetryInterface::ENTITY_ID;

    /**
     * @var string
     */
    protected $_eventPrefix = 'magestack_api_retry_collection';

    /**
     * @var string
     */
    protected $_eventObject = 'api_retry_collection';

    /**
     * @inheritDoc
     */
    protected function _construct(): void
    {
        $this->_init(ApiRetryModel::class, ApiRetryResource::class);
    }
}
