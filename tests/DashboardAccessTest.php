<?php

namespace OpenJourney\LaravelJourneyBuilder\Tests;

use Illuminate\Http\Request;
use OpenJourney\LaravelJourneyBuilder\Http\Middleware\DashboardAccess;
use Orchestra\Testbench\TestCase;
use Symfony\Component\HttpFoundation\Response;

class DashboardAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('journey_builder.dashboard_access', 'basic');
        config()->set('journey_builder.basic_username', 'journeyadmin');
        config()->set('journey_builder.basic_password', 'strong-test-password');
    }

    private function check(?string $header): Response
    {
        $server = [];
        if ($header !== null) {
            $server['HTTP_AUTHORIZATION'] = $header;
        }
        $request = Request::create('/journeys', 'GET', [], [], [], $server);

        return (new DashboardAccess())->handle($request, fn () => new Response('allowed', 200));
    }

    public function test_valid_basic_credentials_are_accepted(): void
    {
        $response = $this->check('Basic '.base64_encode('journeyadmin:strong-test-password'));
        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_missing_basic_credentials_receive_challenge(): void
    {
        $response = $this->check(null);
        $this->assertSame(401, $response->getStatusCode());
        $this->assertStringContainsString('Basic realm=', $response->headers->get('WWW-Authenticate'));
    }

    public function test_wrong_credentials_are_rejected(): void
    {
        $this->assertSame(401, $this->check('Basic '.base64_encode('journeyadmin:wrong'))->getStatusCode());
    }

    public function test_unconfigured_password_fails_closed(): void
    {
        config()->set('journey_builder.basic_password', '');
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->check('Basic '.base64_encode('journeyadmin:'));
    }
}
