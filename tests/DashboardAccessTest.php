<?php

namespace OpenJourney\LaravelJourneyBuilder\Tests;

use Illuminate\Http\Request;
use OpenJourney\LaravelJourneyBuilder\Http\Middleware\DashboardAccess;
use Orchestra\Testbench\TestCase;
use Symfony\Component\HttpFoundation\Response;

class DashboardAccessTest extends TestCase
{
    public function test_basic_mode_challenges_without_credentials(): void
    {
        config()->set('journey_builder.dashboard_access', 'basic');
        config()->set('journey_builder.basic_username', 'journeyadmin');
        config()->set('journey_builder.basic_password', 'test-strong-password');
        $response = (new DashboardAccess())->handle(Request::create('/journeys'), fn() => new Response('allowed'));
        $this->assertSame(401, $response->getStatusCode());
        $this->assertStringContainsString('Basic', $response->headers->get('WWW-Authenticate'));
    }

    public function test_basic_mode_accepts_credentials_from_authorization_header(): void
    {
        config()->set('journey_builder.dashboard_access', 'basic');
        config()->set('journey_builder.basic_username', 'journeyadmin');
        config()->set('journey_builder.basic_password', 'test-strong-password');
        $request = Request::create('/journeys', 'GET', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Basic '.base64_encode('journeyadmin:test-strong-password'),
        ]);
        $response = (new DashboardAccess())->handle($request, fn() => new Response('allowed', 200));
        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_basic_mode_rejects_invalid_password(): void
    {
        config()->set('journey_builder.dashboard_access', 'basic');
        config()->set('journey_builder.basic_username', 'journeyadmin');
        config()->set('journey_builder.basic_password', 'test-strong-password');
        $request = Request::create('/journeys', 'GET', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Basic '.base64_encode('journeyadmin:wrong'),
        ]);
        $response = (new DashboardAccess())->handle($request, fn() => new Response('allowed'));
        $this->assertSame(401, $response->getStatusCode());
    }

    public function test_basic_mode_without_configured_password_fails_closed(): void
    {
        config()->set('journey_builder.dashboard_access', 'basic');
        config()->set('journey_builder.basic_username', 'journeyadmin');
        config()->set('journey_builder.basic_password', '');
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        (new DashboardAccess())->handle(Request::create('/journeys'), fn() => new Response('allowed'));
    }
}
