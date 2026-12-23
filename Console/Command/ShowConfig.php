<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Console\Command;

use Magento\Framework\Console\Cli;
use MageStack\ApiIntegration\Model\ApiConfigService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\TableFactory;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ShowConfig extends Command
{
    public function __construct(
        private readonly ApiConfigService $apiConfiguration,
        private readonly TableFactory $tableFactory
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('magestack:api-integration:config')
            ->setDescription('Print API integration configuration')
            ->addArgument('api-code', InputArgument::REQUIRED, 'API configuration code')
            ->addArgument('website-code', InputArgument::REQUIRED, 'Website configuration code')
            ->addArgument('endpoint-code', InputArgument::REQUIRED, 'Endpoint configuration code');

        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $apiCode = (string) $input->getArgument('api-code');
            $websiteCode = (string) $input->getArgument('website-code');
            $endpointCode = (string) $input->getArgument('endpoint-code');

            $this->renderGeneralConfiguration(
                $output,
                $apiCode,
                $websiteCode,
                $endpointCode
            );

            $this->renderAuthenticationConfiguration(
                $output,
                $apiCode,
                $websiteCode
            );

            $this->renderEndpointConfiguration(
                $output,
                $apiCode,
                $websiteCode,
                $endpointCode
            );

            return Cli::RETURN_SUCCESS;
        } catch (\Throwable $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return Cli::RETURN_FAILURE;
        }
    }

    private function renderGeneralConfiguration(
        OutputInterface $output,
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): void {
        $this->renderTable($output, 'General Configuration', [
            ['API Code', $apiCode],
            ['Website Code', $websiteCode],
            [
                'Enabled',
                $this->apiConfiguration->isEnabled($apiCode, $websiteCode)
                    && $this->apiConfiguration->isEndpointEnabled(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
            ],
            ['Environment', $this->apiConfiguration->getEnvironment($apiCode, $websiteCode)],
        ]);
    }

    private function renderAuthenticationConfiguration(
        OutputInterface $output,
        string $apiCode,
        string $websiteCode
    ): void {
        $rows = [
            ['Type', $this->apiConfiguration->getAuthType($apiCode, $websiteCode)],
        ];

        foreach ($this->apiConfiguration->getAuthValues($apiCode, $websiteCode) as $key => $value) {
            $rows[] = [$key, $value === null ? null : '[REDACTED]'];
        }

        $this->renderTable($output, 'Authentication Configuration', $rows);
    }

    private function renderEndpointConfiguration(
        OutputInterface $output,
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): void {
        $this->renderTable($output, 'Endpoint Configuration', [
            ['Endpoint Code', $endpointCode],
            [
                'Cache Key Prefix',
                $this->apiConfiguration->getEndpointCacheKeyPrefix(
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                ),
            ],
            [
                'Method',
                $this->apiConfiguration->getEndpointMethod(
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                ),
            ],
            [
                'URL',
                $this->apiConfiguration->getEndpointUrl(
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                ),
            ],
            [
                'Timeout',
                $this->apiConfiguration->getEndpointTimeout(
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                ),
            ],
        ]);

        $this->renderTable($output, 'Cache Configuration', [
            [
                'Enabled',
                $this->apiConfiguration->isEndpointCacheEnabled(
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                ),
            ],
            [
                'TTL',
                $this->apiConfiguration->getEndpointCacheTtl(
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                ),
            ],
        ]);

        $this->renderTable($output, 'Retry Configuration', [
            [
                'Enabled',
                $this->apiConfiguration->isEndpointRetryEnabled(
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                ),
            ],
            [
                'Max Attempts',
                $this->apiConfiguration->getEndpointRetryMaxAttempts(
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                ),
            ],
            [
                'Backoff Multiplier',
                $this->apiConfiguration->getEndpointRetryBackoffMultiplier(
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                ),
            ],
            [
                'Initial delay',
                $this->apiConfiguration->getEndpointRetryInitialDelay(
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                ),
            ],
            [
                'HTTP Codes',
                $this->apiConfiguration->getEndpointRetryHttpCodes(
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                ),
            ],
        ]);

        $requestBuilder = $this->apiConfiguration->getEndpointRequestBuilder(
            $apiCode,
            $websiteCode,
            $endpointCode
        );
        $requestValidator = $this->apiConfiguration->getEndpointRequestValidator(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $responseHandler = $this->apiConfiguration->getEndpointResponseHandler(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $responseValidator =  $this->apiConfiguration->getEndpointResponseValidator(
            $apiCode,
            $websiteCode,
            $endpointCode
        );
        $this->renderTable($output, 'Endpoint Handlers', [
            [
                'Request Builder',
                ($requestBuilder instanceof \MageStack\ApiIntegration\Api\Api\Pool\RequestBuilderInterface) ? $requestBuilder::class : null,
            ],
            [
                'Request Validator',
                ($requestValidator instanceof \MageStack\ApiIntegration\Api\Api\Pool\RequestValidatorInterface) ? $requestValidator::class : null,
            ],
            [
                'Response Handler',
                ($responseHandler instanceof \MageStack\ApiIntegration\Api\Api\Pool\ResponseHandlerInterface) ? $responseHandler::class : null,
            ],
            [
                'Response Validator',
                ($responseValidator instanceof \MageStack\ApiIntegration\Api\Api\Pool\ResponseValidatorInterface) ? $responseValidator::class : null,
            ],
        ]);
    }

    private function renderTable(
        OutputInterface $output,
        string $title,
        array $rows
    ): void {
        $output->writeln('');
        $output->writeln(sprintf('<info>%s</info>', $title));

        $table = $this->tableFactory->create([
            'output' => $output,
        ]);

        $table->setHeaders(['Configuration', 'Value']);
        $table->setRows(array_map(
            fn(array $row): array => [
                $row[0],
                $this->formatValue($row[1]),
            ],
            $rows
        ));

        $table->render();
    }

    private function formatValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '<info>Yes</info>' : '<comment>No</comment>';
        }

        if ($value === null || $value === '') {
            return '<comment>Not configured</comment>';
        }

        if (is_array($value)) {
            return implode(', ', array_map(
                static fn(mixed $item): string => (string) $item,
                $value
            ));
        }

        return (string) $value;
    }
}
