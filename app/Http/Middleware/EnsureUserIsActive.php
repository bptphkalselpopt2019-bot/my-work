<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Revoke the session of a user who has been deactivated while logged in.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->is_active) {
            return $next($request);
        }

        Auth::guard()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'message' => 'Akun ini sudah dinonaktifkan. Silakan hubungi administrator.',
            ], 403);
        }

        Inertia::flash('toast', [
            'type' => 'warning',
            'message' => 'Akun ini sudah dinonaktifkan. Silakan hubungi administrator.',
        ]);

        return redirect()->guest(route('login'));
    }
}
