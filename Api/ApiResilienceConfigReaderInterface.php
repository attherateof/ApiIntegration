<?php

/**
 * MageStack
 *
 * @category MageStack
 * @package  MageStack_ApiIntegration
 * @author   Amit Biswas <amit.biswas.webdeveloper@gmail.com>
 * @license  MIT
 * @link     https://github.com/attherateof/MagentoDocker
 */

declare(strict_types=1);

namespace MageStack\ApiIntegration\Api;

/**
 * Reads scoped API resilience settings while leaving policy defaults to the policy layer;
 *
 * Interface ApiResilienceConfigReaderInterface
 *
 * @namespace MageStack\ApiIntegration\Api
 */
interface ApiResilienceConfigReaderInterface
{
    /**
     * Read the endpoint/website setting, or return null when it is unset.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $endpointCode
     * @return bool|null
     */
    public function getIdempotencyEnabled(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?bool;

    /**
     * Read the endpoint/website setting, or return null when it is unset.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $endpointCode
     * @return string|null
     */
    public function getIdempotencyHeader(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?string;

    /**
     * Read the endpoint/website method list, or return null when it is unset.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @param string $endpointCode
     * @return list<string>|null
     */
    public function getIdempotencyMethods(
        string $apiCode,
        string $websiteCode,
        string $endpointCode
    ): ?array;

    /**
     * Read the website setting, or return null when it is unset.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return bool|null
     */
    public function getCircuitBreakerEnabled(string $apiCode, string $websiteCode): ?bool;

    /**
     * Read the website setting, or return null when it is unset.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getCircuitBreakerFailureThreshold(string $apiCode, string $websiteCode): ?int;

    /**
     * Read the website setting, or return null when it is unset.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getCircuitBreakerFailureWindowSeconds(string $apiCode, string $websiteCode): ?int;

    /**
     * Read the website setting, or return null when it is unset.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getCircuitBreakerOpenSeconds(string $apiCode, string $websiteCode): ?int;

    /**
     * Read the website setting, or return null when it is unset.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getCircuitBreakerFailureStatusFrom(string $apiCode, string $websiteCode): ?int;

    /**
     * Read the website setting, or return null when it is unset.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return bool|null
     */
    public function getRateLimitEnabled(string $apiCode, string $websiteCode): ?bool;

    /**
     * Read the website setting, or return null when it is unset.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getRateLimitRequests(string $apiCode, string $websiteCode): ?int;

    /**
     * Read the website setting, or return null when it is unset.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getRateLimitPeriodSeconds(string $apiCode, string $websiteCode): ?int;

    /**
     * Read the website setting, or return null when it is unset.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return bool|null
     */
    public function getRateLimitHonorRetryAfter(string $apiCode, string $websiteCode): ?bool;

    /**
     * Read the website setting, or return null when it is unset.
     *
     * @param string $apiCode
     * @param string $websiteCode
     * @return int|null
     */
    public function getRateLimitMaxBlockSeconds(string $apiCode, string $websiteCode): ?int;
}
