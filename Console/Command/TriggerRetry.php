<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Console\Command;

use Magento\Framework\Console\Cli;
use MageStack\ApiIntegration\Model\Retry\DispatchPendingRetries;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class TriggerRetry extends Command
{
    public function __construct(
        private readonly DispatchPendingRetries $pendingRetryProcessor
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('magestack:api-integration:process-retries')
            ->setDescription('Process pending API retry requests.');

        parent::configure();
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        try {
            $this->pendingRetryProcessor->execute();

            $output->writeln(
                '<info>Pending API retry requests processed successfully.</info>'
            );

            return Cli::RETURN_SUCCESS;
        } catch (\Throwable $exception) {
            $output->writeln(
                sprintf(
                    '<error>Failed to process API retries: %s</error>',
                    $exception->getMessage()
                )
            );

            return Cli::RETURN_FAILURE;
        }
    }
}
