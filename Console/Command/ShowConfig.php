<?php

declare(strict_types=1);

namespace MageStack\ApiIntegration\Console\Command;

use Magento\Framework\Console\Cli;
use MageStack\ApiIntegration\Api\ApiConfigurationInterface;
use MageStack\ApiIntegration\Api\EndpointConfigurationInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ShowConfig extends Command
{
    public function __construct(
        private readonly ApiConfigurationInterface $apiConfiguration,
        private readonly EndpointConfigurationInterface $endpointConfiguration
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
                'enabled' => $this->apiConfiguration->isEnabled($apiCode, $websiteCode) && $this->endpointConfiguration->isEndpointEnabled(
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
                    'key' => $this->endpointConfiguration->getEndpointCacheKeyPrefix(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                    'method' => $this->endpointConfiguration->getEndpointMethod(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                    'url' => $this->endpointConfiguration->getEndpointUrl(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                    'timeout' => $this->endpointConfiguration->getEndpointTimeout(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                    'cache' => [
                        'enabled' => $this->endpointConfiguration->isEndpointCacheEnabled(
                            $apiCode,
                            $websiteCode,
                            $endpointCode
                        ),
                        'ttl' => $this->endpointConfiguration->getEndpointCacheTtl(
                            $apiCode,
                            $websiteCode,
                            $endpointCode
                        )
                    ],
                    'retry' => [
                        'enabled' => $this->endpointConfiguration->isEndpointRetryEnabled(
                            $apiCode,
                            $websiteCode,
                            $endpointCode
                        ),
                        'max_attempts' => $this->endpointConfiguration->getEndpointRetryMaxAttempts(
                            $apiCode,
                            $websiteCode,
                            $endpointCode
                        ),
                        'backoff_multiplier' => $this->endpointConfiguration
                            ->getEndpointRetryBackoffMultiplier(
                                $apiCode,
                                $websiteCode,
                                $endpointCode
                            ),
                        'http_codes' => $this->endpointConfiguration->getEndpointRetryHttpCodes(
                            $apiCode,
                            $websiteCode,
                            $endpointCode
                        ),
                    ],
                    'request_builder' => $this->endpointConfiguration->getEndpointRequestBuilder(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                    'request_validator' => $this->endpointConfiguration->getEndpointRequestValidator(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                    'response_handler' => $this->endpointConfiguration->getEndpointResponseHandler(
                        $apiCode,
                        $websiteCode,
                        $endpointCode
                    ),
                    'response_validator' => $this->endpointConfiguration->getEndpointResponseValidator(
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
