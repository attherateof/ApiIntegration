<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use Magento\Framework\Exception\LocalizedException;

/**
 * Provides named lookup for configured API components.
 *
 * @template T of object
 */
class Pool
{
    /**
     * @param T[] $items
     * @param class-string<T> $itemInterface
     * @param string $itemType
     */
    public function __construct(
        private readonly array $items,
        private readonly string $itemInterface,
        private readonly string $itemType
    ) {
    }

    /**
     * Get the configured item for a code.
     *
     * @param string $code
     * @return T
     */
    public function get(string $code): object
    {
        if (!isset($this->items[$code])) {
            throw new LocalizedException(
                __('%1 "%2" is not configured.', $this->itemType, $code)
            );
        }

        $item = $this->items[$code];

        if (!is_object($item) || !is_a($item, $this->itemInterface)) {
            throw new LocalizedException(
                __('%1 "%2" must implement %3.', $this->itemType, $code, $this->itemInterface)
            );
        }

        return $item;
    }
}
