<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use Magento\Framework\Stdlib\DateTime\DateTime;

class CallIdGenerator
{
    public function __construct(
        private readonly DateTime $dateTime
    ) {}

    public function generate(): string
    {
        $timestamp = $this->dateTime->gmtDate('Ymd\THis\Z');

        $data = random_bytes(16);

        // UUID v4
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        $uuid = vsprintf(
            '%s%s-%s-%s-%s-%s%s%s',
            str_split(bin2hex($data), 4)
        );

        return sprintf('%s-%s', $timestamp, $uuid);
    }
}
