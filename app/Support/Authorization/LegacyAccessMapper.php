<?php

namespace App\Support\Authorization;

use App\Models\User;

final class LegacyAccessMapper
{
    /** @return array<int, string> */
    public static function roleSlugsFor(User $user): array
    {
        if ($user->role === User::ROLE_ADMIN) {
            return [RoleCatalog::SUPER_ADMIN];
        }

        $slugs = [User::ROLE_PETUGAS];

        $modules = is_array($user->access_modules) ? $user->access_modules : [];
        if (in_array('brigade', $modules, true)) {
            $slugs[] = RoleCatalog::PETUGAS_BRIGADE;
        }
        if ($user->can_verify_reports) {
            $slugs[] = RoleCatalog::VERIFIKATOR;
        }

        // Intentionally conservative: do NOT auto-guess POPT/Penyuluh/Analis.
        return array_values(array_unique($slugs));
    }
}
