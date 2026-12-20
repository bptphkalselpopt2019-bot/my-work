<?php

namespace App\Policies;

use App\Models\Distribution;
use App\Models\User;
use App\Support\Authorization\AuthorizationService;

class DistributionPolicy
{
    public function view(User $user, Distribution $distribution): bool
    {
        if (! $this->can($user, 'distributions.record.view')) {
            return false;
        }

        if ($user->isAdmin() || $this->can($user, 'requests.pesticide_request.view_all')) {
            return true;
        }

        $request = $distribution->request;
        if (! $request) {
            return false;
        }

        if ($this->can($user, 'requests.pesticide_request.view_scope')) {
            return app(\App\Support\Authorization\ScopeService::class)->canAccessPesticideRequest($user, $request);
        }

        return $request->user_id === $user->id;
    }

    private function can(User $user, string $permission): bool
    {
        /** @var AuthorizationService $auth */
        $auth = app(AuthorizationService::class);

        return $auth->can($user, $permission);
    }
}
