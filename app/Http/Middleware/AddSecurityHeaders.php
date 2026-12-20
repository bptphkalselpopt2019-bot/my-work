<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddSecurityHeaders
{
    /**
     * Apply baseline security headers to every web response.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('security.headers.enabled', true)) {
            return $response;
        }

        $isLocal = app()->environment('local');

        $frameOptions = (string) config('security.headers.frame_options', 'DENY');
        $csp = config('security.headers.content_security_policy');

        if ($isLocal) {
            $frameOptions = 'SAMEORIGIN';
            if (is_string($csp) && $csp !== '') {
                $csp = preg_replace("/frame-ancestors\\s+[^;]+/", "frame-ancestors 'self'", $csp) ?? $csp;
            }
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', $frameOptions);
        $response->headers->set('Referrer-Policy', (string) config('security.headers.referrer_policy', 'strict-origin-when-cross-origin'));
        $response->headers->set('Permissions-Policy', (string) config('security.headers.permissions_policy', ''));

        if (is_string($csp) && $csp !== '') {
            $response->headers->set('Content-Security-Policy', $csp);
        }

        if ($request->secure() && config('security.headers.hsts.enabled', false)) {
            $value = 'max-age='.(int) config('security.headers.hsts.max_age', 31536000);

            if (config('security.headers.hsts.include_subdomains', true)) {
                $value .= '; includeSubDomains';
            }

            if (config('security.headers.hsts.preload', false)) {
                $value .= '; preload';
            }

            $response->headers->set('Strict-Transport-Security', $value);
        }

        return $response;
    }
}
