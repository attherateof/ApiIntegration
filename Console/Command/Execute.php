<?php

declare(strict_types=1);

/**
 * MageStack
 *
 * @category MageStack
 * @package MageStack_ApiIntegration
 * @license MIT
 */

namespace MageStack\ApiIntegration\Console\Command;

use InvalidArgumentException;
use JsonException;
use MageStack\ApiIntegration\Api\ApiRequestInterfaceFactory;
use MageStack\ApiIntegration\Api\ApiServiceInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

class Execute extends Command
{
    private const OPTION_WEBSITE = 'website';
    private const OPTION_HEADERS = 'headers';
    private const OPTION_BODY = 'body';
    private const OPTION_URI_PARAMS = 'uriParams';
    private const OPTION_QUERY = 'query';

    public function __construct(
        private readonly ApiServiceInterface $apiService,
        private readonly ApiRequestInterfaceFactory $apiRequestFactory
    ) {
        parent::__construct();
    }

    public function configure(): void
    {
        $this->setName('magestack:api:execute')
            ->setDescription('Execute a configured API endpoint')
            ->addArgument(
                'api_code',
                InputArgument::REQUIRED,
                'API configuration code'
            )
            ->addArgument(
                'endpoint_code',
                InputArgument::REQUIRED,
                'Endpoint configuration code'
            )
            ->addOption(
                self::OPTION_WEBSITE,
                null,
                InputOption::VALUE_REQUIRED,
                'Magento website code',
                'default'
            )
            ->addOption(
                self::OPTION_HEADERS,
                null,
                InputOption::VALUE_REQUIRED,
                'Request headers as JSON'
            )
            ->addOption(
                self::OPTION_BODY,
                null,
                InputOption::VALUE_REQUIRED,
                'Request body as JSON'
            )
            ->addOption(
                self::OPTION_URI_PARAMS,
                null,
                InputOption::VALUE_REQUIRED,
                'URI parameters as JSON'
            )
            ->addOption(
                self::OPTION_QUERY,
                null,
                InputOption::VALUE_REQUIRED,
                'Query parameters as JSON'
            );

        parent::configure();
    }

    public function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        try {
            $apiRequest = $this->apiRequestFactory
                ->create()
                ->setApiCode((string)$input->getArgument('api_code'))
                ->setWebsiteCode((string)$input->getOption(self::OPTION_WEBSITE))
                ->setEndpointCode((string)$input->getArgument('endpoint_code'))
                ->setHeaders($this->decodeArrayOption($input, self::OPTION_HEADERS))
                ->setBody($this->decodeArrayOption($input, self::OPTION_BODY))
                ->setUriParams($this->decodeArrayOption($input, self::OPTION_URI_PARAMS))
                ->setQuery($this->decodeArrayOption($input, self::OPTION_QUERY))
                ->setAttempt(0)
                ->setApplyAuth(true);

            $response = $this->apiService->execute($apiRequest);

            $this->writeResponse($output, $response);

            return Command::SUCCESS;
        } catch (Throwable $exception) {
            $output->writeln(
                sprintf('<error>%s</error>', $exception->getMessage())
            );

            return Command::FAILURE;
        }
    }

    /**
     * @return array<string|int, mixed>
     */
    private function decodeArrayOption(
        InputInterface $input,
        string $option
    ): array {
        $value = $input->getOption($option);

        if ($value === null || $value === '') {
            return [];
        }

        try {
            $decoded = json_decode(
                (string)$value,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new InvalidArgumentException(
                sprintf('Option "--%s" must contain valid JSON.', $option),
                0,
                $exception
            );
        }

        if (!is_array($decoded)) {
            throw new InvalidArgumentException(
                sprintf('Option "--%s" must contain a JSON array or object.', $option)
            );
        }

        return $decoded;
    }

    private function writeResponse(
        OutputInterface $output,
        mixed $response
    ): void {
        try {
            $json = json_encode(
                $response,
                JSON_PRETTY_PRINT
                    | JSON_UNESCAPED_SLASHES
                    | JSON_UNESCAPED_UNICODE
                    | JSON_THROW_ON_ERROR
            );
        } catch (JsonException) {
            $output->writeln(var_export($response, true));

            return;
        }

        $output->writeln($json);
    }
}
