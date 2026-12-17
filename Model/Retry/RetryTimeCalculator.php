<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Retry;

use InvalidArgumentException;
use Magento\Framework\Stdlib\DateTime\DateTime;

class RetryTimeCalculator
{
    public function __construct(
        private readonly DateTime $dateTime
    ) {
    }

    public function calculate(
        int $initialDelay,
        float $backoffMultiplier,
        int $attempt
    ): string {
        if ($initialDelay <= 0) {
            throw new InvalidArgumentException(
                'Initial delay must be greater than zero.'
            );
        }

        if ($backoffMultiplier < 1) {
            throw new InvalidArgumentException(
                'Backoff multiplier must be greater than or equal to one.'
            );
        }

        if ($attempt < 1) {
            throw new InvalidArgumentException(
                'Attempt must be greater than or equal to one.'
            );
        }

        $delay = (int) ceil(
            $initialDelay * ($backoffMultiplier ** ($attempt - 1))
        );

        $nextRetryTimestamp = $this->dateTime->gmtTimestamp() + $delay;

        return $this->dateTime->gmtDate(
            'Y-m-d H:i:s',
            $nextRetryTimestamp
        );
    }
}
