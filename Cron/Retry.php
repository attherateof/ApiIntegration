<?php

/**
 * Copyright (c) MageStack
 *
 * @category  MageStack
 * @package   MageStack_ApiIntegration
 * @author    Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license   MIT
 * @link      <your-repo-url>
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Cron;

use MageStack\ApiIntegration\Model\Retry\DispatchPendingRetries;
use Psr\Log\LoggerInterface;
use Throwable;

class Retry
{
    public function __construct(
        private readonly DispatchPendingRetries $pendingRetryProcessor,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Cron entry point.
     */
    public function execute(): void
    {
        try {
            $this->pendingRetryProcessor->execute();
        } catch (Throwable $th) {
            $this->logger->critical(
                '[MageStack][ApiIntegration][Cron] An error occurred while processing pending API retries.',
                [
                    'message' => $th->getMessage(),
                    'stack_trace' => $th->getTraceAsString()
                ]
            );
        }
    }
}
