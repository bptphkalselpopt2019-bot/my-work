<?php

namespace App\Support\MasterData;

use Illuminate\Http\Request;

/**
 * Prop standar untuk modul yang memakai master data generik. Modul tetap
 * memakai query/API existing; helper ini hanya menautkan ke sumber master dan
 * auditnya serta menentukan hak kelola.
 */
final class MasterIntegration
{
    /**
     * @param  array<int, string>  $resources
     * @return array<string, mixed>
     */
    public static function props(Request $request, array $resources): array
    {
        return [
            'masterLinks' => MasterLinks::for($resources),
            'canManageMaster' => $request->user()?->isAdmin() === true,
        ];
    }
}
