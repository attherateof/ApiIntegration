<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Observer;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegrationAuth;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegrationConfig;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegrationResponse;

class FlushApiIntegrationCache implements ObserverInterface
{
    public function __construct(
        private readonly TypeListInterface $cacheTypeList
    ) {
    }

    public function execute(Observer $observer): void
    {
        foreach ([
            ApiIntegrationAuth::TYPE_IDENTIFIER,
            ApiIntegrationConfig::TYPE_IDENTIFIER,
            ApiIntegrationResponse::TYPE_IDENTIFIER,
        ] as $cacheType) {
            $this->cacheTypeList->cleanType($cacheType);
        }
    }
}
