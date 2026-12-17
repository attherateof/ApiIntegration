# MageStack API Integration for Magento

> **Development status: in progress.** The module provides synchronous HTTP execution, dynamic admin configuration, response caching, basic idempotency/circuit-breaker/rate-limit controls, and queued retries. Queue delivery and recovery are not atomic, and the unit tests are focused rather than end-to-end. Review the limitations below before using it in production.

MageStack API Integration provides shared infrastructure for defining and calling external HTTP APIs from Magento and Mage-OS. API and endpoint definitions are loaded from `etc/api_integration.xml` files and validated against this module's `etc/api_integration.xsd`.

## What is implemented

- Merged XML API definitions, website-specific settings, environment base URLs, endpoint methods and paths.
- Generated **Stores > Configuration > MageStack > API Integration** fields for API status, environment, and authentication values.
- Default/website configuration scope and encrypted authentication fields.
- Cached API and endpoint configuration, invalidated when the API Integration admin section is saved.
- Synchronous HTTP requests with query, header, and body support; JSON serialization for array bodies.
- Optional idempotency keys, circuit breaking, and fixed-window rate limiting.
- Optional authentication controllers and endpoint request builders, request validators, response validators, and response handlers.
- Configurable response caching, request/response logging with best-effort sensitive-value redaction, and a CLI configuration diagnostic.

The module supplies the extension points and execution pipeline, but does not include concrete authentication or request/response processor implementations. Integrations provide those through dependency injection.

## Define an API

Add definitions to an `etc/api_integration.xml` file in a Magento module. Magento merges definitions from modules. Identifiers for APIs, environments, endpoints, and authentication fields must follow the schema's identifier format: start with a lowercase letter, then use lowercase letters, digits, or underscore-separated segments (up to 64 characters).

```xml
<?xml version="1.0" encoding="UTF-8"?>
<apis>
    <api id="example_crm">
        <websites>
            <website code="default">
                <title>Example CRM</title>
                <enabled>true</enabled>
                <environments>
                    <environment id="development">
                        <base_url>https://development.api.example.com</base_url>
                    </environment>
                    <environment id="production">
                        <base_url>https://api.example.com</base_url>
                    </environment>
                </environments>
                <authentication>
                    <type>bearer</type>
                    <controller>bearer_token</controller>
                    <location>header</location>
                    <key>Authorization</key>
                    <prefix>Bearer</prefix>
                    <configuration>
                        <field
                            name="token"
                            label="Bearer Token"
                            type="password"
                            encrypted="true"/>
                    </configuration>
                </authentication>
                <timeout>30</timeout>
                <idempotency enabled="true" header="Idempotency-Key" methods="POST PATCH"/>
                <circuit_breaker
                    enabled="true"
                    failure_threshold="5"
                    failure_window_seconds="60"
                    open_seconds="30"
                    failure_status_from="500"/>
                <rate_limit
                    enabled="true"
                    requests="60"
                    period_seconds="60"
                    honor_retry_after="true"
                    max_block_seconds="3600"/>
                <endpoints>
                    <endpoint
                        id="list_contacts"
                        method="GET"
                        path="/contacts"
                        enabled="true"
                        timeout="30">
                        <cache enabled="true" ttl="60"/>
                    </endpoint>
                </endpoints>
            </website>
        </websites>
    </api>
</apis>
```

The `bearer_token` value in this example is a component code, not a built-in controller. It must be registered in the authentication controller pool as shown under [Register extension components](#register-extension-components). Use `no_auth` as the authentication type when no authentication is required.

The schema accepts website-level and endpoint-level `cache`, `retry`, and `idempotency` settings. Endpoint-level settings take precedence over website-level settings. Circuit-breaker and rate-limit settings are website-level only. Methods allowed by the schema are `GET`, `POST`, `PUT`, `PATCH`, `DELETE`, `HEAD`, and `OPTIONS`.

## Admin configuration and scope

The module generates an API group with an enabled selector, an environment selector, and fields declared under authentication configuration. Fields marked `encrypted="true"` use Magento's encrypted configuration backend. Generated values are available at default and website scope; store scope is not enabled.

Magento's default/website config inheritance applies to saved values. If no environment is selected, the first environment defined for the resolved website configuration is used. Website-specific environment entries replace matching default entries in the admin selector. The selected environment determines the base URL; authentication values are shared across environments.

Website endpoint settings override matching default-website endpoint settings. Timeout resolution is endpoint, website, default endpoint, default website, then 30 seconds. Cache and retry values resolve in the same endpoint/website/default order before their implementation defaults. Idempotency resolves from website endpoint, website, default endpoint, then default website; circuit-breaker and rate-limit settings resolve from website, then default website.

## Execute an endpoint

Inject `MageStack\ApiIntegration\Model\ApiService` into application code and call `execute()`. The website code should be the Magento website code (or `default` for the default configuration).

```php
use MageStack\ApiIntegration\Model\ApiService;

class ContactClient
{
    public function __construct(
        private readonly ApiService $apiService
    ) {
    }

    public function listContacts(): array
    {
        return $this->apiService->execute(
            'example_crm',
            'base',
            'list_contacts',
            [
                'query' => ['limit' => 25],
            ]
        );
    }
}
```

The request context (and any request builder output) uses `header`, `body`, and `query` keys. At least one of these must contain a non-empty value or execution fails. Array request bodies are JSON-serialized and receive a JSON content type unless one is already supplied.
For endpoint URLs containing placeholders such as `/orders/{orderId}`, provide matching scalar values with `setUriParams(['orderId' => 123])`. Values are URL-encoded, and an unresolved or invalid placeholder raises an exception before the HTTP request is sent.

Without a response handler, the result includes `api_call_id`, `status_code`, `headers`, `body`, and `data`. `data` contains the deserialized response body when it is valid JSON; otherwise it is `null`. HTTP status codes are returned to the caller and are not automatically treated as exceptions. Transport failures are thrown. A configured response validator can apply integration-specific validation. TLS peer and host verification are enabled, and redirects are not followed.

`ApiService` checks that the API and endpoint are enabled, applies authentication by default, then delegates to endpoint execution. Set its final `applyAuth` argument to `false` only when the caller intentionally supplies authentication itself.

## Register extension components

Endpoint definitions may specify `request_builder`, `request_validator`, `response_handler`, and `response_validator` component codes. The API definition may specify an authentication `controller` code. Register each code in the matching DI pool and implement its corresponding interface:

| Component | DI pool virtual type | Interface |
| --- | --- | --- |
| Authentication controller | `MageStack\ApiIntegration\Model\Api\Pool\AuthControllerPool` | `MageStack\ApiIntegration\Api\Api\Pool\AuthControllerInterface` |
| Request builder | `MageStack\ApiIntegration\Model\Api\Pool\RequestBuilderPool` | `MageStack\ApiIntegration\Api\Api\Pool\RequestBuilderInterface` |
| Request validator | `MageStack\ApiIntegration\Model\Api\Pool\RequestValidatorPool` | `MageStack\ApiIntegration\Api\Api\Pool\RequestValidatorInterface` |
| Response handler | `MageStack\ApiIntegration\Model\Api\Pool\ResponseHandlerPool` | `MageStack\ApiIntegration\Api\Api\Pool\ResponseHandlerInterface` |
| Response validator | `MageStack\ApiIntegration\Model\Api\Pool\ResponseValidatorPool` | `MageStack\ApiIntegration\Api\Api\Pool\ResponseValidatorInterface` |

For example, register an authentication controller in the integrating module's `etc/di.xml`:

```xml
<type name="MageStack\ApiIntegration\Model\Api\Pool\AuthControllerPool">
    <arguments>
        <argument name="items" xsi:type="array">
            <item name="bearer_token" xsi:type="object">Vendor\Module\Model\Api\BearerTokenController</item>
        </argument>
    </arguments>
</type>
```

The module's component pools are empty by default. A request builder must return the `header`, `body`, and/or `query` structure consumed by the HTTP executor. Validators and handlers run at their respective request/response stages; response handlers receive the raw response structure.

`ApiConfigService` is the configuration facade. It exposes API, endpoint, and cached resilience settings through one concrete service. `ApiService` is the endpoint execution entry point.

## Resilience controls

Idempotency is disabled by default. When enabled for an allowed HTTP method, the executor adds the configured header with a generated key. The defaults are `Idempotency-Key` and the `POST`/`PATCH` methods. To reuse a key across separate calls, pass a validated string in the request context as `_idempotency_key`; automatic retry scheduling is not available to carry it between attempts.

The circuit breaker is disabled by default. It is shared by all endpoints for an API and website, and counts transport failures plus HTTP responses at or above `failure_status_from` (default `500`). Defaults are a threshold of 5 failures in 60 seconds and a 30-second open period.

The rate limiter is also disabled by default and is shared by all endpoints for an API and website. Its defaults are 60 requests per 60 seconds. When enabled, it rejects excess calls rather than sleeping. If configured to honor `Retry-After`, it applies numeric `Retry-After` values from HTTP 429 responses up to `max_block_seconds` (default 3600).

Unspecified values fall back to the defaults above. Idempotency settings may be defined at website or endpoint level; circuit-breaker and rate-limit settings may be defined at website level only.

## Caching, logging, and diagnostics

- Authentication settings and encrypted credential values use the `api_integration_auth` cache type. Resolved API/endpoint configuration and resilience state use `api_integration_config`; endpoint responses use `api_integration_response`. Saving the API Integration admin section cleans all three cache types.
- Enable the cache types with `bin/magento cache:enable api_integration_auth api_integration_config api_integration_response`.
- Endpoint response caching is enabled with `<cache enabled="true" ttl="..."/>` and stores successful 2xx responses. Cache keys vary by API, website, endpoint, and the prepared request headers, body, and query values.
- **The response cache does not enforce the GET-only policy described in its implementation comment.** It can cache any method when enabled, and its key does not include the HTTP method or authentication added later in the request pipeline. Enable it only for safe operations whose result does not vary by those values.
- HTTP calls are logged with a generated call ID. The logger attempts to redact common sensitive keys and key/value patterns; this is best-effort and should not be treated as a guarantee that arbitrary payloads are secret-free.

Inspect resolved configuration with:

```bash
bin/magento magestack:api-integration:config example_crm base list_contacts
```

Authentication values are redacted in CLI output. This command displays configuration; it does not send an API request.

## Current limitations

- `ScheduleRetry` records eligible failures using the configured backoff. The retry dispatcher publishes an `ApiRetryInterface` message, and the queue consumer decodes its stored request context and executes it through `ApiService`. Publishing and updating retry state are not atomic, and failures can leave records marked as queued without recovery.
- The default resilience state storage uses the Magento cache and non-atomic counter updates. Concurrent requests may under-count rate-limit usage, and more than one circuit-breaker probe may pass while half-open. Replace the storage implementation through DI if strict atomic or distributed guarantees are required.
- Fixed-window rate limiting can admit up to roughly twice the configured limit around a window boundary. It rejects instead of delaying callers, and only numeric `Retry-After` values are interpreted.
- The schema accepts authentication field attributes such as `required`, `class`, `value`, and `options`; dynamic admin field generation currently uses only `label`, `type`, and `encrypted`.
- The module includes focused unit tests for configuration conversion/reading/caching, service delegation, endpoint execution, the circuit breaker, and the rate limiter, but no end-to-end integration suite.
- General asynchronous API dispatch and pagination are not implemented; queued execution is used for retries. The extension component pools are empty until an integrating module registers implementations.

Treat the module as an integration framework in development, not as a complete production API client. Validate endpoint configuration, authentication, logging behavior, caching safety, concurrency behavior, and failure handling for each integration.

## CLI command

`magestack:api-integration:config <api-code> <website-code> <endpoint-code>` prints the resolved enabled state, environment, authentication type, endpoint URL and method, timeout, cache/retry metadata, and configured component references. Authentication configuration values are redacted.

## Architecture

The module uses Magento dependency injection, merged XML configuration with XSD validation, scoped configuration, encrypted config fields, dedicated authentication, configuration, and response cache types, the HTTP client, admin configuration plugins, observers, and Symfony Console. Extension interfaces for API components are in `Api/Api/Pool/`; implementations and internal collaborators are in `Model/`. `ApiConfigService` composes the configuration caches and component resolver, while `EndpointExecutor` coordinates request processing, transport, response caching, and resilience controls.

## Contributing

The module is under active development. Contributions and feedback are welcome. Before implementing a substantial feature, discuss its design to keep the configuration schema and extension points consistent.
