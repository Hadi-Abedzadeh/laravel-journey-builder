<?php

namespace OpenJourney\LaravelJourneyBuilder\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allow direct dashboard access without an application login or HTTP Basic challenge.
 *
 * This intentionally ignores JOURNEY_BUILDER_DASHBOARD_ACCESS and the Basic
 * username/password, including values present in cached Laravel config.
 * Restrict access to the dashboard at the network/reverse-proxy layer.
 * This middleware only applies to the Journey Builder web routes.
 */
final class DashboardAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }
}
