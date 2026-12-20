<?php

namespace App\Policies;

use App\Models\BastDocument;
use App\Models\User;
use App\Support\Authorization\AuthorizationService;

class BastDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->can($user, 'bast.document.view');
    }

    public function view(User $user, BastDocument $bast): bool
    {
        if (! $this->can($user, 'bast.document.view')) {
            return false;
        }

        if ($user->isAdmin() || $this->can($user, 'requests.pesticide_request.view_all')) {
            return true;
        }

        $request = $bast->request;
        if (! $request) {
            return false;
        }

        if ($this->can($user, 'requests.pesticide_request.view_scope')) {
            return app(\App\Support\Authorization\ScopeService::class)->canAccessPesticideRequest($user, $request);
        }

        return $request->user_id === $user->id;
    }

    public function upload(User $user, BastDocument $bast): bool
    {
        return $bast->request?->user_id === $user->id
            && $this->can($user, 'bast.document.upload')
            && in_array($bast->status, [
                BastDocument::STATUS_PENDING_UPLOAD,
                BastDocument::STATUS_REVISION,
            ], true);
    }

    public function verify(User $user, BastDocument $bast): bool
    {
        return $this->can($user, 'bast.document.verify');
    }

    private function can(User $user, string $permission): bool
    {
        /** @var AuthorizationService $auth */
        $auth = app(AuthorizationService::class);

        return $auth->can($user, $permission);
    }
}
