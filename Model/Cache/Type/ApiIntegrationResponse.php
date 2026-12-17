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
 * Provides the API Integration response cache type;
 *
 * Class ApiIntegrationResponse
 *
 * @namespace MageStack\ApiIntegration\Model\Cache\Type
 */
class ApiIntegrationResponse extends TagScope
{
    public const TYPE_IDENTIFIER = 'api_integration_response';

    public const CACHE_TAG = 'MAGESTACK_API_INT_RESPONSE';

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
