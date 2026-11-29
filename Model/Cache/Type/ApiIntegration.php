<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Cache\Type;

use Magento\Framework\App\Cache\Type\FrontendPool;
use Magento\Framework\Cache\Frontend\Decorator\TagScope;

/**
 * System → Cache Management → "API Integration Cache"
 */
class ApiIntegration extends TagScope
{
    /**
     * Unique cache type code (must match name in cache.xml)
     */
    public const TYPE_IDENTIFIER = 'api_integration';

    /**
     * Cache tag used for cleaning this cache type
     */
    public const CACHE_TAG = 'MAGESTACK_API_INT';

    public function __construct(FrontendPool $cacheFrontendPool)
    {
        parent::__construct(
            $cacheFrontendPool->get(self::TYPE_IDENTIFIER),
            self::CACHE_TAG
        );
    }
}
