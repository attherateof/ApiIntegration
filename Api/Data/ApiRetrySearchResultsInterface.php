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

namespace MageStack\ApiIntegration\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * Search results contract for API retry requests;
 * Interface ApiRetrySearchResultsInterface
 *
 * @namespace MageStack\ApiIntegration\Api\Data
 */
interface ApiRetrySearchResultsInterface extends SearchResultsInterface
{
    /**
     * @return ApiRetryInterface[]
     */
    public function getItems();

    /**
     * @param ApiRetryInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
