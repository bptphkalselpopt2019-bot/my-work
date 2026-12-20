<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Akun default wajib mengganti password di lingkungan produksi.
        if ($user && app()->isProduction() && $user->must_change_password) {
            $allowed = $request->routeIs('security.edit', 'user-password.update', 'logout', 'profile.edit');

            if (! $allowed) {
                return redirect()
                    ->route('security.edit')
                    ->with('status', 'Demi keamanan, silakan ganti password akun default Anda terlebih dahulu.');
            }
        }

        return $next($request);
    }
}
