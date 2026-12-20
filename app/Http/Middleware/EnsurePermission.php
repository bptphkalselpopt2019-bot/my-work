<?php

namespace App\Http\Middleware;

use App\Support\Authorization\AuthorizationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function __construct(private AuthorizationService $authorization)
    {
    }

    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        // Phase 3B safety: if RBAC is not enabled/enforced, do not block legacy routes.
        if (! $this->authorization->rbacEnabled() || ! $this->authorization->rbacEnforce()) {
            return $next($request);
        }

        foreach ($permissions as $permission) {
            if ($this->authorization->can($user, $permission)) {
                return $next($request);
            }
        }

        abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
    }
}
