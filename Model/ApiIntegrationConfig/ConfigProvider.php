<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\ApiIntegrationConfig;

use Magento\Framework\Config\ReaderInterface;

class ConfigProvider
{
    private array $config;

    public function __construct(
        private readonly ReaderInterface $reader
    ) {
    }

    public function resolve(): array
    {
        if (!isset($this->config)) {
            $this->config = $this->reader->read();
        }

        return $this->config;
    }
}
