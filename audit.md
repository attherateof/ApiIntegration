# MageStack ApiIntegration Module Audit

**Reviewed:** 2026-12-18

**Scope:** Static review of the module's `ApiServiceInterface::execute()` flow and its configuration, HTTP, cache, resilience, logging, and retry paths. This is a source review, not a penetration test or a production-runtime assessment.

## Executive summary

The module has a clear request-object entry point and useful Magento extension seams, but the current tree is not ready for production use. A PHP parse error prevents the retry repository from loading. After that is corrected, retry publishing still calls a method that does not exist. Independently, retry state handling can strand or omit due records, and request-context snapshots can persist credentials or fail to preserve an idempotency key. HTTP logging also records complete request and response data despite best-effort redaction.

## Findings

### P1 - Retry poller can permanently miss due records

[`Model/Retry/DispatchPendingRetries.php`](./Model/Retry/DispatchPendingRetries.php#L28) fetches at most 100 records and filters `next_retry_at` to the rolling interval from `now - 60 seconds` through `now` ([lines 86-111](./Model/Retry/DispatchPendingRetries.php#L86)). There is no pagination loop. If more than 100 retries become due in that interval, later records fall outside the interval on the next cron run. A delayed cron can similarly skip records older than 60 seconds.

**Recommendation:** Select all eligible records with `next_retry_at <= now`, paginate until drained, and atomically claim each record. Add recovery for records claimed before a failed broker publish.

### P1 - HTTP logs can expose secrets and personal data

[`Model/Api/Http/Client.php`](./Model/Api/Http/Client.php#L61) logs the request URL, query, headers, and body; it also logs full response headers and body/data ([lines 108-132](./Model/Api/Http/Client.php#L108)). [`Model/Api/Log.php`](./Model/Api/Log.php#L111) redacts selected JSON keys and a small set of raw `key=value` patterns, but does not reliably sanitize arbitrary text, unrecognized secret field names, URL userinfo, or secrets embedded in exception messages. Payload size is also unbounded.

**Recommendation:** Default to identifiers, status, duration, and allowlisted metadata. Make payload logging opt-in, size-limited, and structurally redacted before serialization; omit exception messages when they may contain request URLs or credentials.


### P2 - An empty retry status list overrides the configured defaults

[`Converter::parseRetry()`](./Model/ApiIntegrationConfig/Converter.php#L208) always emits `http_codes`, including an empty array when no `<http_code>` elements are present. [`EndpointConfigurationResolver`](./Model/ApiIntegrationConfig/EndpointConfigurationResolver.php#L241) treats that non-null array as an explicit value, so the default statuses (`429`, `500`, `502`, `503`, `504`) are not applied. With `<retry enabled="true"/>`, HTTP failures are consequently not retry-eligible.

**Recommendation:** Omit `http_codes` when none are configured, or have the resolver treat an empty list as the default list. Add a conversion/resolution test for an enabled retry block with no status children.

### P2 - Configuration diagnostic can fail on registered components

[`ApiConfigService::getEndpointRequestBuilder()`](./Model/ApiConfigService.php#L366) returns a component object, which [`ShowConfig`](./Console/Command/ShowConfig.php#L215) passes to `formatValue()`. That method casts non-array values to string ([line 289](./Console/Command/ShowConfig.php#L289)); the component interfaces do not require `__toString()`, so configured implementations can cause an object-to-string error and make the diagnostic command fail. The command also prints the endpoint URL without masking URL userinfo or sensitive query parameters ([line 133](./Console/Command/ShowConfig.php#L133)).

**Recommendation:** Print configured component codes rather than resolved objects, and redact or reject credential-bearing URLs in diagnostic output.

### P2 - In-memory website configuration cache keys are ambiguous

[`ApiConfigReader::getWebsiteConfig()`](./Model/ApiIntegrationConfig/ApiConfigReader.php#L450) keys its local cache with `$apiCode . '_' . $websiteCode`. Since underscores are allowed in API identifiers and website codes, pairs such as `('api', 'foo_bar')` and `('api_foo', 'bar')` collide. If both pairs are read in one service lifetime, one can receive the other's merged configuration.

**Recommendation:** Encode the tuple unambiguously (for example, serialize a two-element array or hash a serialized tuple) and test colliding identifier pairs.

### P2 - Response caching does not partition on generated authentication

[`ApiService`](./Model/ApiService.php#L50) resolves and reads the response cache before dispatch. Authentication is added later by [`HttpRequestSender`](./Model/Api/HttpRequestSender.php#L36), while the cache key in [`ApiResponseCache`](./Model/Cache/ApiResponseCache.php#L34) uses the prepared request values and method but not the generated authentication result. For an authentication controller that produces caller- or tenant-specific credentials not otherwise represented in the request, cached responses can be reused across identities.

**Recommendation:** Disable response caching for identity-specific endpoints or include a non-secret identity partition in the key. Never put raw credentials into cache keys. The current service only stores successful `GET`/`HEAD` responses and the key does include the method; the contrary statements in the README should be corrected.

## Documentation and contract drift

- The README example calls `execute()` with four positional arguments, but [`ApiServiceInterface`](./Api/ApiServiceInterface.php#L9) accepts one `ApiRequestInterface`.
- The README says the response cache can store any method and excludes method from its key; current code only saves successful `GET`/`HEAD` results and includes method in the key.
- The README describes resilience counters and half-open transitions as non-atomic. Current [`StateStorage`](./Model/Cache/Resilience/StateStorage.php#L70) synchronizes increments using `LockManagerInterface`, and circuit-breaker transitions also use that lock. Verify the configured lock backend's multi-node guarantees, but update the blanket non-atomic claim.
- The XSD accepts authentication field attributes such as `required`, `class`, `value`, and `options` ([`etc/api_integration.xsd`](./etc/api_integration.xsd#L120)); conversion and field generation do not implement all of them. In particular, `required` and `options` are not consumed, and `class`/`value` do not affect the generated admin field.
- The README's `_idempotency_key` instruction does not match the resolver, which looks for the configured header name in request headers ([`IdempotencyKeyResolver`](./Model/Api/Resilience/IdempotencyKeyResolver.php#L49)).

## Positive implementation patterns

- `ApiService::execute(ApiRequestInterface)` keeps API execution behind a request-object contract and separates request preparation, dispatch, response validation, caching, and handling.
- The HTTP client enables TLS peer/host verification and disables redirects.
- Authentication configuration fields can use Magento's encrypted backend, and auth values are encrypted before being stored in the dedicated auth cache.
- Retry repository methods include conditional database updates for queue claims, consumption, terminal state, and attempt updates; the primary issue is currently the parse error and incorrect publisher wiring.
- The retry consumer logs identifiers and exception class rather than dumping the retry payload.
- XML configuration is merged and validated against a module XSD, and extension components are resolved through DI pools.

## Recommended remediation order

1. Correct the PHP parse error and require linting before merge/deploy.
2. Fix publisher-to-record-manager wiring and cover claim, publish, and publish-failure recovery.
3. Separate retry-safe request context from credentials and preserve one idempotency key across attempts.
4. Make retry selection paginated and tolerant of delayed cron execution; handle guard rejections and malformed messages without stranding state.
5. Harden HTTP logging and response-cache identity boundaries.
6. Correct retry default resolution, diagnostic CLI formatting, ambiguous cache keys, and documentation drift.

## Validation performed

- Ran PHP lint in the configured Docker PHP service. It confirmed the parse error in `Model/ApiRetryRepository.php` at line 185. A module-wide lint attempt stopped at that same error.
- The PHP-FPM Compose service was not running; lint was run in a one-off Compose container. PHPUnit and Magento DI compilation were not run because the source parse error must be fixed first.
