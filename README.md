# MageStack API Integration for Magento

> **Development status: In progress. This module is not complete and is not ready for production use.**

MageStack API Integration is an early-stage Magento module for defining external APIs and their endpoints in a consistent, Magento-friendly way.

## Goal

The long-term goal is to give Magento developers a standard foundation for integrating web APIs, so they can focus on implementing business features instead of rebuilding common integration infrastructure for every project.

The planned foundation may provide reusable handling for authentication, request and response processing, security, caching, retries, timeouts, logging, and error handling. These are goals, not a claim that all of these capabilities are implemented today. See [Current implementation](#current-implementation) and [Planned work](#planned-work).

## Current implementation

The module currently provides configuration and metadata infrastructure:

- Reads API definitions from `etc/api_integration.xml` and validates them against `etc/api_integration.xsd`.
- Supports API definitions with website-specific settings, environments and base URLs, authentication field definitions, timeouts, and endpoints.
- Adds API groups and fields to **Stores > Configuration > MageStack > API Integration**. Magento manages the saved configuration values and their scope inheritance.
- Creates authentication fields once per API, shared across environments. Fields marked encrypted use Magento's encrypted configuration backend.
- Resolves endpoint metadata, including the selected environment's base URL, HTTP method and URL, timeout, cache and retry settings, and request/response extension class names.
- Caches resolved API and endpoint **configuration** in a dedicated Magento cache type. Saving the API Integration configuration section flushes this cache.
- Provides the `magestack:api-integration:config` CLI command to inspect resolved endpoint configuration. Authentication values are redacted in its output.

Website endpoint settings take precedence over website-level settings, then default-website endpoint settings, default-website-level settings, and finally application defaults where applicable.

### Configuration example

Add API definitions to the module's `etc/api_integration.xml`:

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
                    <configuration>
                        <field name="token"
                               label="Bearer Token"
                               type="password"
                               encrypted="true"/>
                    </configuration>
                </authentication>
                <timeout>30</timeout>
                <endpoints>
                    <endpoint id="list_contacts"
                              method="GET"
                              path="/contacts">
                        <cache enabled="true" ttl="60"/>
                        <retry enabled="true" max_attempts="3">
                            <http_code>429</http_code>
                            <http_code>503</http_code>
                        </retry>
                    </endpoint>
                </endpoints>
            </website>
        </websites>
    </api>
</apis>
```

After defining an API, its settings are generated in Magento Admin. The API enablement, selected environment, and authentication fields are stored as Magento configuration values, with website scope inheriting from default scope unless overridden.

Inspect resolved configuration with:

```bash
bin/magento magestack:api-integration:config example_crm default list_contacts
```

The command is diagnostic; it does not make an API request.

## Important limitations

This module currently manages API definitions, admin configuration, and resolved configuration metadata. **It does not yet execute outbound HTTP requests.** In particular:

- Retry and endpoint-cache settings can be defined and resolved, but retry orchestration and HTTP response caching are not implemented.
- Authentication field values can be stored encrypted and read by the configuration service, but authentication strategies and request headers are not applied to outbound calls.
- Request builders, request validators, response handlers, and response validators are resolved as endpoint metadata, but are not executed.
- The current logging is limited to errors while generating the dynamic admin configuration structure; there is not yet a complete outbound-request logging or observability pipeline.

Do not treat the current configuration features as a complete or production-ready API client.

## Planned work

The end goal is to build a reusable integration pipeline that can take care of cross-cutting concerns, including:

- A consistent outbound HTTP client and request lifecycle.
- Authentication strategies and secure handling of credentials.
- Request construction and validation, plus response validation and transformation.
- Safe, configurable retries with backoff and clear rules for retryable failures.
- Optional response caching with appropriate cache keys and invalidation.
- Timeouts, connection error handling, and useful exception mapping.
- Structured logging and observability that avoid exposing secrets or sensitive payloads.
- Security controls such as URL and redirect validation, TLS verification, and protection against credential leakage.
- Optional rate limiting, idempotency support, and circuit breaking where integrations require them.
- Extension points that let module developers customize API-specific behavior without replacing the common infrastructure.

These items are a roadmap, not a commitment that each feature is already available or scheduled for a particular release. Feature design and implementation are still in progress.


FAQ
- How to add a auth params to a request?