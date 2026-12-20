<?php

namespace App\Http\Middleware;

use App\Models\IsoPersonnel;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIsoPersonnelPosition
{
    public function handle(Request $request, Closure $next, string ...$positions): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        if ($user->isAdmin()) {
            return $next($request);
        }

        abort_unless($user->canAccessModule('iso'), 403, 'Akun Anda tidak memiliki akses ISO.');

        $personnel = IsoPersonnel::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->first();

        if (! $personnel || ($positions && ! in_array($personnel->position, $positions, true))) {
            abort(403, 'Akun Anda belum memiliki jabatan ISO yang berwenang untuk tindakan ini.');
        }

        return $next($request);
    }
}
