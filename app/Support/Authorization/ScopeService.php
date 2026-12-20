<?php

namespace App\Support\Authorization;

use App\Models\User;
use App\Models\UserScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

final class ScopeService
{
    public function sbacEnabled(): bool
    {
        return (bool) config('authorization.sbac_enabled', false);
    }

    public function sbacEnforce(): bool
    {
        return (bool) config('authorization.sbac_enforce', false);
    }

    /**
     * @return array<int, int>
     */
    public function effectiveRegionIds(User $user): array
    {
        if (! Schema::hasTable('user_scopes')) {
            return [];
        }

        $scopes = UserScope::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->get();

        $ids = [];
        foreach ($scopes as $scope) {
            if ($scope->scope_type === 'national') {
                return ['*']; // sentinel for all regions
            }
            if ($scope->region_id) {
                $ids = array_merge($ids, RegionScopeResolver::resolveRegionIds((int) $scope->region_id, (bool) $scope->include_descendants));
            }
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * Apply regional scope to a query when SBAC is enabled/enforced.
     * Caller must pass the column name that holds region id.
     */
    public function applyRegionScope(Builder $query, User $user, string $regionColumn): Builder
    {
        if (! $this->sbacEnabled() || ! $this->sbacEnforce()) {
            return $query;
        }

        $ids = $this->effectiveRegionIds($user);
        if ($ids === ['*']) {
            return $query;
        }
        if ($ids === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($regionColumn, $ids);
    }

    /**
     * Conservative SBAC for records that store kabupaten/kecamatan/desa region IDs.
     * Access is granted when any of the record's region IDs falls within the user's effective scope.
     */
    public function canAccessRegionIds(User $user, ?int $kabupatenId, ?int $kecamatanId = null, ?int $desaId = null): bool
    {
        if (! $this->sbacEnabled() || ! $this->sbacEnforce()) {
            return true;
        }

        $ids = $this->effectiveRegionIds($user);
        if ($ids === ['*']) {
            return true;
        }
        if ($ids === []) {
            return false;
        }

        $recordIds = array_values(array_filter([
            $desaId !== null ? (int) $desaId : null,
            $kecamatanId !== null ? (int) $kecamatanId : null,
            $kabupatenId !== null ? (int) $kabupatenId : null,
        ], static fn ($id) => $id > 0));

        if ($recordIds === []) {
            return false;
        }

        return array_intersect($recordIds, $ids) !== [];
    }

    /**
     * Apply conservative SBAC scope for records with kabupaten/kecamatan/desa ID columns.
     */
    public function applyRegionIdScope(Builder $query, User $user, string $kabupatenColumn = 'kabupaten_id', string $kecamatanColumn = 'kecamatan_id', string $desaColumn = 'desa_id'): Builder
    {
        if (! $this->sbacEnabled() || ! $this->sbacEnforce()) {
            return $query;
        }

        $ids = $this->effectiveRegionIds($user);
        if ($ids === ['*']) {
            return $query;
        }
        if ($ids === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $builder) use ($ids, $kabupatenColumn, $kecamatanColumn, $desaColumn): void {
            $builder->whereIn($desaColumn, $ids)
                ->orWhereIn($kecamatanColumn, $ids)
                ->orWhereIn($kabupatenColumn, $ids);
        });
    }

    /**
     * Resolve the most specific active region ID for a pesticide request's text location.
     * Returns null when the location cannot be mapped unambiguously.
     */
    public function resolvePesticideRequestRegionId(\App\Models\PesticideRequest $request): ?int
    {
        if (! Schema::hasTable('regions')) {
            return null;
        }

        $kab = $this->normalizeRegionName($request->kabupaten);
        $kec = $this->normalizeRegionName($request->kecamatan);
        $desa = $this->normalizeRegionName($request->desa);
        if ($kab === null || $kec === null) {
            return null;
        }

        $kabupaten = \App\Models\Region::query()
            ->active()
            ->where('level', \App\Models\Region::LEVEL_KABUPATEN)
            ->whereRaw('LOWER(TRIM(name)) = ?', [$kab])
            ->first();
        if (! $kabupaten) {
            return null;
        }

        $kecamatan = \App\Models\Region::query()
            ->active()
            ->where('level', \App\Models\Region::LEVEL_KECAMATAN)
            ->where('parent_id', $kabupaten->id)
            ->whereRaw('LOWER(TRIM(name)) = ?', [$kec])
            ->first();
        if (! $kecamatan) {
            return null;
        }

        if ($desa !== null) {
            $desaRegion = \App\Models\Region::query()
                ->active()
                ->where('level', \App\Models\Region::LEVEL_DESA)
                ->where('parent_id', $kecamatan->id)
                ->whereRaw('LOWER(TRIM(name)) = ?', [$desa])
                ->first();
            if ($desaRegion) {
                return (int) $desaRegion->id;
            }
            // If desa is present but cannot be mapped, fail closed at kecamatan? No: be conservative.
            return null;
        }

        return (int) $kecamatan->id;
    }

    /**
     * Conservative scope check for PesticideRequest.
     * Requests store kabupaten/kecamatan/desa as text, not region IDs.
     * When SBAC is enforced, access is granted only when the request location can be
     * unambiguously mapped to an allowed region/scope.
     */
    public function canAccessPesticideRequest(User $user, \App\Models\PesticideRequest $request): bool
    {
        if (! $this->sbacEnabled() || ! $this->sbacEnforce()) {
            return true;
        }

        $ids = $this->effectiveRegionIds($user);
        if ($ids === ['*']) {
            return true;
        }
        if ($ids === []) {
            return false;
        }

        $regionId = $this->resolvePesticideRequestRegionId($request);
        if ($regionId === null) {
            return false;
        }

        return in_array($regionId, $ids, true);
    }

    public function applyPesticideRequestScope(Builder $query, User $user): Builder
    {
        if (! $this->sbacEnabled() || ! $this->sbacEnforce()) {
            return $query;
        }

        $ids = $this->effectiveRegionIds($user);
        if ($ids === ['*']) {
            return $query;
        }
        if ($ids === []) {
            return $query->whereRaw('1 = 0');
        }

        $regions = \App\Models\Region::query()
            ->active()
            ->whereIn('id', $ids)
            ->get(['id', 'parent_id', 'level', 'name']);

        if ($regions->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        $byId = $regions->keyBy('id');
        // Include parent names for hierarchy matching; fetch needed parents.
        $parentIds = $regions->pluck('parent_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();
        $parents = $parentIds->isEmpty()
            ? collect()
            : \App\Models\Region::query()->whereIn('id', $parentIds)->get(['id', 'parent_id', 'level', 'name'])->keyBy('id');
        $grandParentIds = $parents->pluck('parent_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();
        $grandParents = $grandParentIds->isEmpty()
            ? collect()
            : \App\Models\Region::query()->whereIn('id', $grandParentIds)->get(['id', 'parent_id', 'level', 'name'])->keyBy('id');

        $all = $byId->union($parents)->union($grandParents);

        $query->where(function (Builder $outer) use ($regions, $all): void {
            foreach ($regions as $region) {
                $outer->orWhere(function (Builder $q) use ($region, $all): void {
                    $this->applyRegionTextMatch($q, $region, $all);
                });
            }
        });

        return $query;
    }

    /**
     * @param \Illuminate\Support\Collection<int, \App\Models\Region> $all
     */
    private function applyRegionTextMatch(Builder $q, \App\Models\Region $region, $all): void
    {
        $name = $this->normalizeRegionName($region->name);
        if ($name === null) {
            $q->whereRaw('1 = 0');
            return;
        }

        if ($region->level === \App\Models\Region::LEVEL_DESA) {
            $kec = $all->get($region->parent_id);
            $kab = $kec ? $all->get($kec->parent_id) : null;
            if (! $kec || ! $kab) {
                $q->whereRaw('1 = 0');
                return;
            }
            $q->whereRaw('LOWER(TRIM(kabupaten)) = ?', [$this->normalizeRegionName($kab->name)])
                ->whereRaw('LOWER(TRIM(kecamatan)) = ?', [$this->normalizeRegionName($kec->name)])
                ->whereRaw('LOWER(TRIM(desa)) = ?', [$name]);
            return;
        }

        if ($region->level === \App\Models\Region::LEVEL_KECAMATAN) {
            $kab = $all->get($region->parent_id);
            if (! $kab) {
                $q->whereRaw('1 = 0');
                return;
            }
            $q->whereRaw('LOWER(TRIM(kabupaten)) = ?', [$this->normalizeRegionName($kab->name)])
                ->whereRaw('LOWER(TRIM(kecamatan)) = ?', [$name]);
            return;
        }

        if ($region->level === \App\Models\Region::LEVEL_KABUPATEN) {
            $q->whereRaw('LOWER(TRIM(kabupaten)) = ?', [$name]);
            return;
        }

        if ($region->level === \App\Models\Region::LEVEL_PROVINSI) {
            // No provinsi text column on pesticide_requests; fail closed for province-only scope.
            $q->whereRaw('1 = 0');
            return;
        }

        $q->whereRaw('1 = 0');
    }

    private function normalizeRegionName(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $normalized = mb_strtolower(trim($value));
        return $normalized === '' ? null : $normalized;
    }
}
