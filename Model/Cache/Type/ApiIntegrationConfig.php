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

namespace MageStack\ApiIntegration\Model\Cache\Type;

use Magento\Framework\App\Cache\Type\FrontendPool;
use Magento\Framework\Cache\Frontend\Decorator\TagScope;

/**
 * Provides the API Integration configuration cache type;
 *
 * Class ApiIntegrationConfig
 *
 * @namespace MageStack\ApiIntegration\Model\Cache\Type
 */
class ApiIntegrationConfig extends TagScope
{
    /**
     * Unique cache type code (must match name in cache.xml)
     */
    public const TYPE_IDENTIFIER = 'api_integration_config';

    /**
     * Cache tag used for cleaning this cache type
     */
    public const CACHE_TAG = 'MAGESTACK_API_INT_CONFIG';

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
