<?php

namespace App\Http\Middleware;

use App\Models\AppNotification;
use App\Models\IsoPersonnel;
use App\Support\Authorization\AuthorizationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        $notifications = $user
            ? AppNotification::where('user_id', $user->id)->latest()->limit(8)->get()
            : collect();

        $authorization = app(AuthorizationService::class);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'csrf_token' => csrf_token(),
            'auth' => [
                'user' => $user,
                'iso_position' => $user && Schema::hasTable('iso_personnel')
                    ? IsoPersonnel::query()->where('user_id', $user->id)->where('is_active', true)->value('position')
                    : null,
                'modules' => $user?->isAdmin()
                    ? array_keys(\App\Models\User::ACCESS_MODULES)
                    : ($user?->access_modules ?? []),
                'role_slugs' => $user ? $authorization->effectiveRoleSlugs($user) : [],
                'is_super_admin' => $user ? $authorization->isSuperAdmin($user) : false,
                'authorization' => [
                    'rbac_enabled' => $authorization->rbacEnabled(),
                    'rbac_enforce' => $authorization->rbacEnforce(),
                    'sbac_enabled' => (bool) config('authorization.sbac_enabled', false),
                    'legacy_fallback' => $authorization->legacyFallback(),
                ],
            ],
            'notifications' => [
                'items' => $notifications,
                'unread' => $user ? AppNotification::where('user_id', $user->id)->where('is_read', false)->count() : 0,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
