<?php

namespace OpenJourney\LaravelJourneyBuilder\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/** Dashboard authorization: Gate, host auth, local-only, or explicitly configured HTTP Basic. */
final class DashboardAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $mode = config('journey_builder.dashboard_access', 'gate');

        if ($mode === 'gate' && auth()->check() && Gate::allows(config('journey_builder.dashboard_gate', 'manage-journeys'))) {
            return $next($request);
        }

        if ($mode === 'auth' && auth()->check()) {
            return $next($request);
        }

        if ($mode === 'basic') {
            $expectedUser = config('journey_builder.basic_username');
            $expectedPassword = config('journey_builder.basic_password');

            // Missing credentials must never create an accessible dashboard.
            if (!is_string($expectedUser) || $expectedUser === '' ||
                !is_string($expectedPassword) || $expectedPassword === '') {
                abort(503, 'Journey Builder Basic authentication is not configured.');
            }

            $authorization = $request->header('Authorization', '');
            $username = $request->getUser();
            $password = $request->getPassword();

            // Some reverse proxies forward Authorization but do not populate PHP_AUTH_*.
            if (is_string($authorization) && preg_match('/^Basic\s+([A-Za-z0-9+\/=]+)$/iD', trim($authorization), $matches)) {
                $decoded = base64_decode($matches[1], true);
                if ($decoded !== false && str_contains($decoded, ':')) {
                    [$username, $password] = explode(':', $decoded, 2);
                }
            }

            if (is_string($username) && is_string($password) &&
                hash_equals($expectedUser, $username) && hash_equals($expectedPassword, $password)) {
                return $next($request);
            }

            return response('Authentication required.', 401, [
                'WWW-Authenticate' => 'Basic realm="Journey Builder", charset="UTF-8"',
                'Cache-Control' => 'no-store',
            ]);
        }

        // Local development ONLY. Reverse proxies MUST NOT expose local IP as loopback.
        if ($mode === 'local' && app()->environment('local') &&
            in_array($request->ip(), ['127.0.0.1', '::1'], true)) {
            return $next($request);
        }

        abort(403, 'Journey Builder dashboard requires host application authentication.');
    }
}
