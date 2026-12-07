<?php

namespace OpenJourney\LaravelJourneyBuilder\Tests;

use Illuminate\Http\Request;
use OpenJourney\LaravelJourneyBuilder\Http\Middleware\DashboardAccess;
use Orchestra\Testbench\TestCase;
use Symfony\Component\HttpFoundation\Response;

class DashboardAccessTest extends TestCase
{
    public function test_dashboard_is_accessible_without_credentials_even_with_cached_basic_mode(): void
    {
        config()->set('journey_builder.dashboard_access', 'basic');
        config()->set('journey_builder.basic_username', 'journeyadmin');
        config()->set('journey_builder.basic_password', 'strong-test-password');

        $request = Request::create('/journeys', 'GET');
        $response = (new DashboardAccess())->handle($request, fn () => new Response('allowed', 200));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('allowed', $response->getContent());
        $this->assertFalse($response->headers->has('WWW-Authenticate'));
    }

    public function test_dashboard_is_accessible_without_credentials_even_with_gate_mode(): void
    {
        config()->set('journey_builder.dashboard_access', 'gate');

        $request = Request::create('/journeys', 'GET');
        $response = (new DashboardAccess())->handle($request, fn () => new Response('allowed', 200));

        $this->assertSame(200, $response->getStatusCode());
    }
}
