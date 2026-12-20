<?php

namespace App\Support\Authorization;

use App\Models\Region;
use Illuminate\Support\Facades\Schema;

final class RegionScopeResolver
{
    /**
     * Resolve a region and optionally its descendants to region IDs.
     *
     * @return array<int, int>
     */
    public static function resolveRegionIds(int $regionId, bool $includeDescendants = true): array
    {
        if (! Schema::hasTable('regions')) {
            return [$regionId];
        }

        $ids = [$regionId];
        if (! $includeDescendants) {
            return $ids;
        }

        $queue = [$regionId];
        $guard = 0;
        while ($queue !== [] && $guard < 25) {
            $children = Region::query()->whereIn('parent_id', $queue)->pluck('id')->all();
            $children = array_values(array_diff(array_map('intval', $children), $ids));
            if ($children === []) {
                break;
            }
            $ids = array_merge($ids, $children);
            $queue = $children;
            $guard++;
        }

        return array_values(array_unique($ids));
    }
}
