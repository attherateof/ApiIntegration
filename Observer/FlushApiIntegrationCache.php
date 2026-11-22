<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Observer;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use MageStack\ApiIntegration\Model\Cache\Type\ApiIntegration;

class FlushApiIntegrationCache implements ObserverInterface
{
    public function __construct(
        private readonly TypeListInterface $cacheTypeList
    ) {
    }

    public function execute(Observer $observer): void
    {
        $this->cacheTypeList->cleanType(ApiIntegration::TYPE_IDENTIFIER);
    }
}
