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

namespace MageStack\ApiIntegration\Test\Unit\Model\ApiIntegrationConfig;

use DOMDocument;
use MageStack\ApiIntegration\Model\ApiIntegrationConfig\Converter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Converts resilience settings from API XML definitions;
 *
 * Class ConverterTest
 *
 * @namespace MageStack\ApiIntegration\Test\Unit\Model\ApiIntegrationConfig
 */
#[CoversClass(Converter::class)]
class ConverterTest extends TestCase
{
    public function testReturnsEmptyConfigurationForUnsupportedSource(): void
    {
        self::assertSame(['apis' => []], (new Converter())->convert('<apis />'));
        self::assertSame(['apis' => []], (new Converter())->convert(null));
    }

    /**
     * Verify false values and endpoint-level idempotency settings are preserved.
     */
    public function testConvertsResilienceSettingsWithoutDroppingFalseValues(): void
    {
        $document = new DOMDocument();
        $document->loadXML(
            '<apis>
                <api id="example">
                    <websites>
                        <website code="default">
                            <idempotency enabled="false" header="X-Request-Key" methods="POST PATCH"/>
                            <circuit_breaker
                                enabled="false"
                                failure_threshold="7"
                                failure_window_seconds="90"
                                open_seconds="45"
                                failure_status_from="502"/>
                            <rate_limit
                                enabled="false"
                                requests="12"
                                period_seconds="30"
                                honor_retry_after="false"
                                max_block_seconds="300"/>
                            <endpoints>
                                <endpoint id="submit" path="/submit">
                                    <idempotency enabled="true" header="X-Endpoint-Key" methods="POST DELETE"/>
                                </endpoint>
                            </endpoints>
                        </website>
                    </websites>
                </api>
            </apis>'
        );

        $result = (new Converter())->convert($document);
        $website = $result['apis']['example']['websites']['default'];

        self::assertSame(
            [
                'enabled' => false,
                'header' => 'X-Request-Key',
                'methods' => ['POST', 'PATCH'],
            ],
            $website['idempotency']
        );
        self::assertSame(
            [
                'enabled' => false,
                'failure_threshold' => 7,
                'failure_window_seconds' => 90,
                'open_seconds' => 45,
                'failure_status_from' => 502,
            ],
            $website['circuit_breaker']
        );
        self::assertSame(
            [
                'enabled' => false,
                'requests' => 12,
                'period_seconds' => 30,
                'honor_retry_after' => false,
                'max_block_seconds' => 300,
            ],
            $website['rate_limit']
        );
        self::assertSame(
            [
                'enabled' => true,
                'header' => 'X-Endpoint-Key',
                'methods' => ['POST', 'DELETE'],
            ],
            $website['endpoints']['submit']['idempotency']
        );
    }
}
