<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Console\Command;

use Magento\Framework\Console\Cli;
use MageStack\ApiIntegration\Model\ApiConfigService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ShowConfig extends Command
{
    public function __construct(
        private readonly ApiConfigService $apiConfiguration

    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('magestack:api-integration:config')
            ->setDescription('Print API integration configuration as JSON')
            ->addArgument('api-code', InputArgument::REQUIRED, 'API configuration code')
            ->addArgument('website-code', InputArgument::REQUIRED, 'Website configuration code')
            ->addArgument('endpoint-code', InputArgument::REQUIRED, 'Endpoint configuration code');

        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $apiCode = (string)$input->getArgument('api-code');
            $websiteCode = (string)$input->getArgument('website-code');
            $endpointCode = (string)$input->getArgument('endpoint-code');
            $environment = $this->apiConfiguration->getEnvironment($apiCode, $websiteCode);
            $authValues = $this->apiConfiguration->getAuthValues($apiCode, $websiteCode);

            $configuration = [
                'enabled' => $this->apiConfiguration->isEnabled($apiCode, $websiteCode) && $this->apiConfiguration->isEndpointEnabled(
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                ),
                'environment' => $environment,
                'authentication' => [
                    'type' => $this->apiConfiguration->getAuthType(
                        $apiCode,
                        $websiteCode
                    ),
                    'config' => array_map(
                        static fn(?string $value): ?string => $value === null ? null : '[REDACTED]',
                        $authValues
                    ),
                ],
                'endpoint' => [
                    'key' => $this->apiConfiguration->getEndpointCacheKeyPrefix(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                    'method' => $this->apiConfiguration->getEndpointMethod(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                    'url' => $this->apiConfiguration->getEndpointUrl(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                    'timeout' => $this->apiConfiguration->getEndpointTimeout(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                    'cache' => [
                        'enabled' => $this->apiConfiguration->isEndpointCacheEnabled(
                            $apiCode,
                            $websiteCode,
                            $endpointCode
                        ),
                        'ttl' => $this->apiConfiguration->getEndpointCacheTtl(
                            $apiCode,
                            $websiteCode,
                            $endpointCode
                        )
                    ],
                    'retry' => [
                        'enabled' => $this->apiConfiguration->isEndpointRetryEnabled(
                            $apiCode,
                            $websiteCode,
                            $endpointCode
                        ),
                        'max_attempts' => $this->apiConfiguration->getEndpointRetryMaxAttempts(
                            $apiCode,
                            $websiteCode,
                            $endpointCode
                        ),
                        'backoff_multiplier' => $this->apiConfiguration
                            ->getEndpointRetryBackoffMultiplier(
                                $apiCode,
                                $websiteCode,
                                $endpointCode
                            ),
                        'http_codes' => $this->apiConfiguration->getEndpointRetryHttpCodes(
                            $apiCode,
                            $websiteCode,
                            $endpointCode
                        ),
                    ],
                    'request_builder' => $this->apiConfiguration->getEndpointRequestBuilder(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                    'request_validator' => $this->apiConfiguration->getEndpointRequestValidator(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                    'response_handler' => $this->apiConfiguration->getEndpointResponseHandler(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                    'response_validator' => $this->apiConfiguration->getEndpointResponseValidator(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                ],
            ];

            $output->writeln(
                json_encode(
                    $configuration,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                ),
                OutputInterface::OUTPUT_RAW
            );

            return Cli::RETURN_SUCCESS;
        } catch (\Throwable $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return Cli::RETURN_FAILURE;
        }
    }
}
