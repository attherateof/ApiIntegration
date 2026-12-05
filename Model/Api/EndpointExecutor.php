<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   Amit Biswas
 * @license  MIT
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Model\Api;

use Magento\Framework\Exception\LocalizedException;
use MageStack\ApiIntegration\Api\ApiConfigurationInterface;
use MageStack\ApiIntegration\Api\ApiResilienceConfigInterface;
use MageStack\ApiIntegration\Api\EndpointConfigurationInterface;
use MageStack\ApiIntegration\Model\Api\Http\Client as HttpClient;
use MageStack\ApiIntegration\Model\Api\Resilience\CircuitBreaker;
use MageStack\ApiIntegration\Model\Api\Resilience\IdempotencyKeyResolver;
use MageStack\ApiIntegration\Model\Api\Resilience\RateLimiter;
use MageStack\ApiIntegration\Model\Cache\ApiResponseCache;
use Psr\Log\LoggerInterface;

/**
 * Executes configured API endpoints;
 *
 * Class EndpointExecutor
 *
 * Pipeline order: idempotency key, request build, response cache, circuit
 * breaker, rate limiter, auth injection, transport, retry scheduling.
 *
 * @phpstan-type ResilienceSettings array{
 *     idempotency_enabled: bool,
 *     idempotency_header: string,
 *     idempotency_methods: list<string>,
 *     circuit_breaker_enabled: bool,
 *     circuit_breaker_failure_threshold: int,
 *     circuit_breaker_failure_window_seconds: int,
 *     circuit_breaker_open_seconds: int,
 *     circuit_breaker_failure_status_from: int,
 *     rate_limit_enabled: bool,
 *     rate_limit_requests: int,
 *     rate_limit_period_seconds: int,
 *     rate_limit_honor_retry_after: bool,
 *     rate_limit_max_block_seconds: int
 * }
 * @phpstan-type ApiResponse array{
 *     status_code: int,
 *     headers: array<string, mixed>,
 *     body: string,
 *     data: mixed
 * }
 *
 * @namespace MageStack\ApiIntegration\Model\Api
 */
class EndpointExecutor
{
    /**
     * Create an endpoint executor with configuration, transport, and resilience collaborators.
     *
     * @param ApiConfigurationInterface $apiConfiguration
     * @param EndpointConfigurationInterface $endpointConfiguration
     * @param ApiResilienceConfigInterface $resilienceConfiguration
     * @param HttpClient $httpClient
     * @param RetryExecutor $retryExecutor
     * @param ApiResponseCache $responseCache
     * @param AuthApplier $authApplier
     * @param IdempotencyKeyResolver $idempotencyKeyResolver
     * @param CircuitBreaker $circuitBreaker
     * @param RateLimiter $rateLimiter
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ApiConfigurationInterface $apiConfiguration,
        private readonly EndpointConfigurationInterface $endpointConfiguration,
        private readonly ApiResilienceConfigInterface $resilienceConfiguration,
        private readonly HttpClient $httpClient,
        private readonly RetryExecutor $retryExecutor,
        private readonly ApiResponseCache $responseCache,
        private readonly AuthApplier $authApplier,
        private readonly IdempotencyKeyResolver $idempotencyKeyResolver,
        private readonly CircuitBreaker $circuitBreaker,
        private readonly RateLimiter $rateLimiter,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Ensure the API and endpoint are enabled.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $endpointCode
     *
     * @throws LocalizedException
     */
    public function assertEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): void {
        if (!$this->apiConfiguration->isEnabled($apiCode, $websiteCode)) {
            throw new LocalizedException(
                __('API "%1" is disabled for website "%2".', $apiCode, $websiteCode)
            );
        }

        if (!$this->endpointConfiguration->isEndpointEnabled(
            $apiCode,
            $websiteCode,
            $endpointCode
        )) {
            throw new LocalizedException(
                __(
                    'Endpoint "%1" of API "%2" is disabled for website "%3".',
                    $endpointCode,
                    $apiCode,
                    $websiteCode
                )
            );
        }
    }

    /**
     * Execute a prepared endpoint request.
     *
     * The context must not contain credentials: authentication is injected into the
     * request just before sending, so queued retries always use fresh credentials.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $endpointCode
     * @param array $context
     * @param int $attempt
     * @param bool $applyAuth
     *
     * @return mixed
     *
     * @throws \Throwable
     * @phpstan-param array<string, mixed> $context
     */
    public function execute(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        array $context = [],
        int $attempt = 0,
        bool $applyAuth = true
    ): mixed {

        $method = strtoupper(
            $this->endpointConfiguration->getEndpointMethod(
                $apiCode,
                $websiteCode,
                $endpointCode
            )
        );
        $resilienceSettings = $this->resolveResilienceSettings(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        // 1. Idempotency key: created once and stored in the context, so every
        //    queued retry of this request sends the same key.
        if (
            $resilienceSettings['idempotency_enabled']
            && in_array(
                strtoupper(trim($method)),
                $resilienceSettings['idempotency_methods'],
                true
            )
        ) {
            $context = $this->idempotencyKeyResolver->attach(
                $context,
                $this->idempotencyKeyResolver->resolve($context)
            );
        }

        $request = $this->buildRequest(
            $apiCode,
            $websiteCode,
            $endpointCode,
            $this->idempotencyKeyResolver->detach($context)
        );

        // 2. Response cache. Not used when processing a queued retry.
        $cacheKey = $attempt === 0
            ? $this->responseCache->resolveKey(
                $apiCode,
                $websiteCode,
                $endpointCode,
                $method,
                $request
            )
            : null;

        $response = $cacheKey !== null
            ? $this->responseCache->load($cacheKey)
            : null;

        if ($response !== null) {
            $this->logger->info(
                '[MageStack][ApiIntegration][Cache] Serving API response from cache',
                [
                    'api_code'      => $apiCode,
                    'website_code'  => $websiteCode,
                    'endpoint_code' => $endpointCode
                ]
            );
        } else {
            $response = $this->dispatch(
                $apiCode,
                $websiteCode,
                $endpointCode,
                $method,
                $request,
                $context,
                $attempt,
                $applyAuth,
                $resilienceSettings
            );

            $this->endpointConfiguration
                ->getEndpointResponseValidator(
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                )
                ?->validate($response);

            if ($cacheKey !== null && $this->isCacheable($response)) {
                $this->responseCache->save(
                    $cacheKey,
                    $response,
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                );
            }
        }

        $handler = $this->endpointConfiguration->getEndpointResponseHandler(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        return $handler !== null
            ? $handler->handle(
                $response,
                $apiCode,
                $websiteCode,
                $endpointCode
            )
            : $response;
    }

    /**
     * Build and validate an endpoint request.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $endpointCode
     * @param array $context
     *
     * @return array
     * @phpstan-param array<string, mixed> $context
     * @phpstan-return array<string, mixed>
     */
    private function buildRequest(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        array $context = []
    ): array {
        // rename to endpoint context validator
        $this->endpointConfiguration
            ->getEndpointRequestValidator($apiCode, $websiteCode, $endpointCode)
            ?->validate($context);

        $builder = $this->endpointConfiguration->getEndpointRequestBuilder(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $request = $builder !== null
            ? $builder->build($context, $apiCode, $websiteCode, $endpointCode)
            : $context;

        return $request;
    }

    /**
     * Send an HTTP request through the resilience guards and schedule asynchronous retry if required.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $endpointCode
     * @param string $method
     * @param array $request
     * @param array $context
     * @param int $attempt
     * @param bool $applyAuth
     * @param array $resilienceSettings
     *
     * @return array
     *
     * @throws \Throwable
     * @phpstan-param array<string, mixed> $request
     * @phpstan-param array<string, mixed> $context
     * @phpstan-param ResilienceSettings $resilienceSettings
     * @phpstan-return ApiResponse
     */
    private function dispatch(
        string $apiCode,
        string $websiteCode,
        string $endpointCode,
        string $method,
        array $request,
        array $context,
        int $attempt,
        bool $applyAuth,
        array $resilienceSettings
    ): array {
        // 3. Circuit breaker, then 4. rate limiter. Both throw before anything is sent.
        $this->circuitBreaker->assertCallPermitted(
            $apiCode,
            $websiteCode,
            $resilienceSettings['circuit_breaker_enabled'],
            $resilienceSettings['circuit_breaker_open_seconds'],
            $resilienceSettings['circuit_breaker_failure_window_seconds']
        );
        $this->rateLimiter->acquire(
            $apiCode,
            $websiteCode,
            $resilienceSettings['rate_limit_enabled'],
            $resilienceSettings['rate_limit_requests'],
            $resilienceSettings['rate_limit_period_seconds']
        );

        // 5. Auth injection (and the idempotency header) on the request only, never on the stored context.
        $request = $this->injectIdempotencyHeader(
            $request,
            $context,
            $resilienceSettings['idempotency_enabled'],
            $resilienceSettings['idempotency_header']
        );



        if ($applyAuth) {
            $request = $this->authApplier->apply($apiCode, $websiteCode, $request);
        }

        $url = $this->endpointConfiguration->getEndpointUrl(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $timeout = $this->endpointConfiguration->getEndpointTimeout(
            $apiCode,
            $websiteCode,
            $endpointCode
        );

        $header = (array)($request['header'] ?? []);
        $query = (array)($request['query'] ?? []);
        $body = (array)($request['body'] ?? []);

        if (empty($header) && empty($body) && empty($query)) {
            throw new LocalizedException(
                __(
                    'At least one of the request Headers, Body, or Query Parameters must be provided for API "%1", '
                        . 'website "%2", endpoint "%3".',
                    $apiCode,
                    $websiteCode,
                    $endpointCode
                )
            );
        }

        // 6. Transport.
        try {
            $response = $this->httpClient->send(
                $method,
                $url,
                $timeout,
                $header,
                $body,
                $query
            );
        } catch (\Throwable $th) {
            // Class name only: transport messages can echo URLs that carry query credentials.
            $this->circuitBreaker->recordFailure(
                $apiCode,
                $websiteCode,
                $resilienceSettings['circuit_breaker_enabled'],
                $resilienceSettings['circuit_breaker_failure_threshold'],
                $resilienceSettings['circuit_breaker_failure_window_seconds'],
                $resilienceSettings['circuit_breaker_open_seconds'],
                $th::class
            );

            throw $th;
        }

        $this->recordOutcome($apiCode, $websiteCode, $resilienceSettings, $response);

        // Schedules a queue retry only when the response status matches the retry policy.
        $this->retryExecutor->execute(
            $context,
            $apiCode,
            $websiteCode,
            $endpointCode,
            $response['status_code'],
            $attempt
        );

        return $response;
    }

    /**
     * Add the idempotency header unless the request already defines one.
     *
     * @param array $request
     * @param array $context
     * @param bool $idempotencyEnabled
     * @param string $idempotencyHeader
     *
     * @return array
     * @phpstan-param array<string, mixed> $request
     * @phpstan-param array<string, mixed> $context
     * @phpstan-return array<string, mixed>
     */
    private function injectIdempotencyHeader(
        array $request,
        array $context,
        bool $idempotencyEnabled,
        string $idempotencyHeader
    ): array {
        $key = $context[IdempotencyKeyResolver::CONTEXT_KEY] ?? null;

        if (!$idempotencyEnabled || !is_string($key) || $key === '') {
            return $request;
        }

        $headers = (array)($request['header'] ?? []);

        if (array_key_exists(
            strtolower($idempotencyHeader),
            array_change_key_case($headers)
        )) {
            return $request;
        }

        $headers[$idempotencyHeader] = $key;
        $request['header'] = $headers;

        return $request;
    }

    /**
     * Feed the response to the circuit breaker and honour Retry-After on HTTP 429.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param array $resilienceSettings
     * @param array $response
     *
     * @phpstan-param ResilienceSettings $resilienceSettings
     * @phpstan-param ApiResponse $response
     */
    private function recordOutcome(
        string $apiCode,
        string $websiteCode,
        array $resilienceSettings,
        array $response
    ): void {
        $status = (int)$response['status_code'];

        if (
            $resilienceSettings['circuit_breaker_enabled']
            && $status >= $resilienceSettings['circuit_breaker_failure_status_from']
            && $status <= 599
        ) {
            $this->circuitBreaker->recordFailure(
                $apiCode,
                $websiteCode,
                true,
                $resilienceSettings['circuit_breaker_failure_threshold'],
                $resilienceSettings['circuit_breaker_failure_window_seconds'],
                $resilienceSettings['circuit_breaker_open_seconds'],
                sprintf('HTTP %d', $status)
            );
        } else {
            $this->circuitBreaker->recordSuccess(
                $apiCode,
                $websiteCode,
                $resilienceSettings['circuit_breaker_enabled']
            );
        }

        if ($status !== 429 || !$resilienceSettings['rate_limit_honor_retry_after']) {
            return;
        }

        $retryAfter = $this->extractRetryAfter((array)($response['headers'] ?? []));

        if ($retryAfter !== null) {
            $this->rateLimiter->blockFor(
                $apiCode,
                $websiteCode,
                $retryAfter,
                $resilienceSettings['rate_limit_enabled'],
                $resilienceSettings['rate_limit_max_block_seconds']
            );
        }
    }

    /**
     * Resolve nullable cached settings to the defaults used by the resilience guards.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $endpointCode
     *
     * @return array
     * @phpstan-return ResilienceSettings
     */
    private function resolveResilienceSettings(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): array {
        return [
            'idempotency_enabled' => $this->resilienceConfiguration->getIdempotencyEnabled(
                $apiCode,
                $websiteCode,
                $endpointCode
            ) ?? false,
            'idempotency_header' => $this->resilienceConfiguration->getIdempotencyHeader(
                $apiCode,
                $websiteCode,
                $endpointCode
            ) ?? 'Idempotency-Key',
            'idempotency_methods' => $this->resilienceConfiguration->getIdempotencyMethods(
                $apiCode,
                $websiteCode,
                $endpointCode
            ) ?? ['POST', 'PATCH'],
            'circuit_breaker_enabled' => $this->resilienceConfiguration->getCircuitBreakerEnabled(
                $apiCode,
                $websiteCode
            ) ?? false,
            'circuit_breaker_failure_threshold' => $this->resilienceConfiguration
                ->getCircuitBreakerFailureThreshold($apiCode, $websiteCode) ?? 5,
            'circuit_breaker_failure_window_seconds' => $this->resilienceConfiguration
                ->getCircuitBreakerFailureWindowSeconds($apiCode, $websiteCode) ?? 60,
            'circuit_breaker_open_seconds' => $this->resilienceConfiguration
                ->getCircuitBreakerOpenSeconds($apiCode, $websiteCode) ?? 30,
            'circuit_breaker_failure_status_from' => $this->resilienceConfiguration
                ->getCircuitBreakerFailureStatusFrom($apiCode, $websiteCode) ?? 500,
            'rate_limit_enabled' => $this->resilienceConfiguration->getRateLimitEnabled(
                $apiCode,
                $websiteCode
            ) ?? false,
            'rate_limit_requests' => $this->resilienceConfiguration
                ->getRateLimitRequests($apiCode, $websiteCode) ?? 60,
            'rate_limit_period_seconds' => $this->resilienceConfiguration
                ->getRateLimitPeriodSeconds($apiCode, $websiteCode) ?? 60,
            'rate_limit_honor_retry_after' => $this->resilienceConfiguration
                ->getRateLimitHonorRetryAfter($apiCode, $websiteCode) ?? true,
            'rate_limit_max_block_seconds' => $this->resilienceConfiguration
                ->getRateLimitMaxBlockSeconds($apiCode, $websiteCode) ?? 3600,
        ];
    }

    /**
     * Read Retry-After in seconds; the HTTP-date form is ignored.
     *
     * @param array $headers
     * @return int|null
     * @phpstan-param array<string, mixed> $headers
     */
    private function extractRetryAfter(array $headers): ?int
    {
        foreach ($headers as $name => $value) {
            if (strtolower((string)$name) !== 'retry-after') {
                continue;
            }

            $value = is_array($value) ? reset($value) : $value;

            return is_numeric($value) ? max(0, (int)$value) : null;
        }

        return null;
    }

    /**
     * Only successful responses are cached.
     *
     * @param array $response
     * @return bool
     * @phpstan-param array<string, mixed> $response
     */
    private function isCacheable(array $response): bool
    {
        $status = (int)($response['status_code'] ?? 0);

        return $status >= 200 && $status < 300;
    }
}
