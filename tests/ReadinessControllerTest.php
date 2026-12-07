<?php

namespace OpenJourney\LaravelJourneyBuilder\Tests;

use Illuminate\Http\Request;
use OpenJourney\LaravelJourneyBuilder\Http\Controllers\ReadinessController;
use Orchestra\Testbench\TestCase;

final class ReadinessControllerTest extends TestCase
{
    public function test_html_readiness_does_not_return_500_when_connections_are_unavailable(): void
    {
        config()->set('journey_builder.connection', 'missing_connection');
        config()->set('journey_builder.onsite.mongo.uri', '');

        $response = app(ReadinessController::class)->index(Request::create('/journeys/readiness'));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('SQL Server', $response->getContent());
    }

    public function test_json_readiness_reports_failure_without_500(): void
    {
        config()->set('journey_builder.connection', 'missing_connection');
        config()->set('journey_builder.onsite.mongo.uri', '');

        $response = app(ReadinessController::class)->index(Request::create('/journeys/readiness?json=1'));
        $this->assertSame(503, $response->getStatusCode());
        $this->assertFalse($response->getData(true)['ready']);
        $this->assertSame('error', $response->getData(true)['checks']['sqlsrv']['status']);
    }
}
