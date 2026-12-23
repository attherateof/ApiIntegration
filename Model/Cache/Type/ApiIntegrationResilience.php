<?php
/**
 * Copyright (c) MageStack
 *
 * @category  MageStack
 * @package   MageStack_ApiIntegration
 * @author    Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license   MIT
 * @link      https://github.com/yourusername/SampleModule
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Cache\Type;

use Magento\Framework\App\Cache\Type\FrontendPool;
use Magento\Framework\Cache\Frontend\Decorator\TagScope;

/**
 * Provides the API Integration resilience state cache type;
 *
 * Class ApiIntegrationResilience
 *
 * @namespace MageStack\ApiIntegration\Model\Cache\Type
 */
class ApiIntegrationResilience extends TagScope
{
    /**
     * Unique cache type code (must match name in cache.xml)
     */
    public const TYPE_IDENTIFIER = 'api_integration_resilience';

    /**
     * Cache tag used for cleaning this cache type
     */
    public const CACHE_TAG = 'MAGESTACK_API_INT_RESILIENCE';

    /**
     * Bind the registered frontend to this cache type's isolation tag;
     *
     * @param FrontendPool $cacheFrontendPool
     * @return void
     */
    public function __construct(FrontendPool $cacheFrontendPool)
    {
        parent::__construct(
            $cacheFrontendPool->get(self::TYPE_IDENTIFIER),
            self::CACHE_TAG
        );
    }
}
