<?php

namespace App\Policies;

use App\Models\PesticideRequest;
use App\Models\User;
use App\Support\Authorization\AuthorizationService;

class PesticideRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->can($user, 'requests.pesticide_request.view_own')
            || $this->can($user, 'requests.pesticide_request.view_scope')
            || $this->can($user, 'requests.pesticide_request.view_all');
    }

    public function view(User $user, PesticideRequest $request): bool
    {
        if ($this->can($user, 'requests.pesticide_request.view_all')) {
            return true;
        }

        if ($this->can($user, 'requests.pesticide_request.view_scope')) {
            return app(\App\Support\Authorization\ScopeService::class)->canAccessPesticideRequest($user, $request);
        }

        if ($request->user_id === $user->id && $this->can($user, 'requests.pesticide_request.view_own')) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $this->can($user, 'requests.pesticide_request.create');
    }

    public function update(User $user, PesticideRequest $request): bool
    {
        if (! $this->can($user, 'requests.pesticide_request.update')) {
            return false;
        }

        if ($this->can($user, 'requests.pesticide_request.view_all')) {
            return in_array($request->status, [PesticideRequest::STATUS_DRAFT, PesticideRequest::STATUS_REVISION], true);
        }

        return $request->user_id === $user->id && $request->canBeEditedBy($user);
    }

    public function delete(User $user, PesticideRequest $request): bool
    {
        return $request->user_id === $user->id
            && $this->can($user, 'requests.pesticide_request.cancel')
            && in_array($request->status, [PesticideRequest::STATUS_DRAFT, PesticideRequest::STATUS_REVISION], true);
    }

    private function can(User $user, string $permission): bool
    {
        /** @var AuthorizationService $auth */
        $auth = app(AuthorizationService::class);

        // Legacy-compatible: AuthorizationService falls back to legacy checks unless RBAC enforce disables it.
        return $auth->can($user, $permission);
    }
}
