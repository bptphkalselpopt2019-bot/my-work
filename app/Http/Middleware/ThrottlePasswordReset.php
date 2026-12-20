<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fortify does not expose a limiter configuration for its password-reset
 * routes. Apply the shared `forgot-password` limiter to those two routes only.
 */
class ThrottlePasswordReset
{
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->route()?->getName();

        if (! in_array($routeName, ['password.email', 'password.update'], true)) {
            return $next($request);
        }

        return app(ThrottleRequests::class)->handle($request, $next, 'forgot-password');
    }
}
