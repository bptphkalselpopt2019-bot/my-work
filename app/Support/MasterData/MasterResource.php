<?php

namespace App\Support\MasterData;

use App\Models\ActiveIngredient;
use App\Models\AuditLog;
use App\Models\Commodity;
use App\Models\MeasurementUnit;
use App\Models\OptTarget;
use App\Models\Pesticide;
use App\Models\PesticideCategory;
use App\Models\PesticideRequestDetail;
use App\Models\Region;
use App\Models\StockTransactionDetail;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Single registry for master resources exposed through the additive JSON API.
 * It deliberately reuses existing tables, models, validation rules, and
 * AuditLogger; no duplicate endpoint or table is introduced.
 */
final class MasterResource
{
    public const PESTICIDE_CATEGORIES = 'pesticide-categories';

    public const ACTIVE_INGREDIENTS = 'active-ingredients';

    public const REGIONS = 'regions';

    public const USERS = 'users';

    public const COMMODITIES = 'commodities';

    public const OPT_TARGETS = 'opt-targets';

    public const PESTICIDES = 'pesticides';

    public const WORK_UNITS = 'work-units';

    public const MEASUREMENT_UNITS = 'measurement-units';

    /** @return array<int, string> */
    public static function keys(): array
    {
        return [
            self::PESTICIDE_CATEGORIES,
            self::ACTIVE_INGREDIENTS,
            self::REGIONS,
            self::USERS,
            self::COMMODITIES,
            self::OPT_TARGETS,
            self::PESTICIDES,
            self::WORK_UNITS,
            self::MEASUREMENT_UNITS,
        ];
    }

    public static function isKnown(?string $resource): bool
    {
        return in_array($resource, self::keys(), true);
    }

    /** @return class-string<Model> */
    public static function modelClass(string $resource): string
    {
        return match ($resource) {
            self::PESTICIDE_CATEGORIES => PesticideCategory::class,
            self::ACTIVE_INGREDIENTS => ActiveIngredient::class,
            self::REGIONS => Region::class,
            self::USERS => User::class,
            self::COMMODITIES => Commodity::class,
            self::OPT_TARGETS => OptTarget::class,
            self::PESTICIDES => Pesticide::class,
            self::WORK_UNITS => WorkUnit::class,
            self::MEASUREMENT_UNITS => MeasurementUnit::class,
            default => throw new \InvalidArgumentException("Unknown master resource: {$resource}"),
        };
    }

    public static function label(string $resource): string
    {
        return match ($resource) {
            self::PESTICIDE_CATEGORIES => 'Golongan pestisida',
            self::ACTIVE_INGREDIENTS => 'Bahan aktif',
            self::REGIONS => 'Wilayah',
            self::USERS => 'Pengguna dan petugas',
            self::COMMODITIES => 'Komoditas pertanian',
            self::OPT_TARGETS => 'OPT sasaran',
            self::PESTICIDES => 'Produk pestisida',
            self::WORK_UNITS => 'Unit kerja',
            self::MEASUREMENT_UNITS => 'Satuan pengukuran',
            default => throw new \InvalidArgumentException("Unknown master resource: {$resource}"),
        };
    }

    public static function collectionKey(string $resource): string
    {
        return match ($resource) {
            self::PESTICIDE_CATEGORIES => 'categories',
            self::ACTIVE_INGREDIENTS => 'ingredients',
            self::REGIONS => 'regions',
            self::USERS => 'users',
            self::COMMODITIES => 'commodities',
            self::OPT_TARGETS => 'targets',
            self::PESTICIDES => 'pesticides',
            self::WORK_UNITS => 'workUnits',
            self::MEASUREMENT_UNITS => 'measurementUnits',
            default => throw new \InvalidArgumentException("Unknown master resource: {$resource}"),
        };
    }

    public static function itemKey(string $resource): string
    {
        return match ($resource) {
            self::PESTICIDE_CATEGORIES => 'category',
            self::ACTIVE_INGREDIENTS => 'ingredient',
            self::REGIONS => 'region',
            self::USERS => 'user',
            self::COMMODITIES => 'commodity',
            self::OPT_TARGETS => 'target',
            self::PESTICIDES => 'pesticide',
            self::WORK_UNITS => 'workUnit',
            self::MEASUREMENT_UNITS => 'measurementUnit',
            default => throw new \InvalidArgumentException("Unknown master resource: {$resource}"),
        };
    }

    public static function orderColumn(string $resource): string
    {
        return match ($resource) {
            self::ACTIVE_INGREDIENTS, self::USERS, self::COMMODITIES, self::OPT_TARGETS => 'name',
            default => 'code',
        };
    }

    public static function auditAction(string $resource, string $verb): string
    {
        $singular = match ($resource) {
            self::PESTICIDE_CATEGORIES => 'pesticide_category',
            self::ACTIVE_INGREDIENTS => 'active_ingredient',
            self::REGIONS => 'region',
            self::USERS => 'user',
            self::COMMODITIES => 'commodity',
            self::OPT_TARGETS => 'opt_target',
            self::PESTICIDES => 'pesticide',
            self::WORK_UNITS => 'work_unit',
            self::MEASUREMENT_UNITS => 'measurement_unit',
            default => throw new \InvalidArgumentException("Unknown master resource: {$resource}"),
        };

        return 'master_data.'.$singular.'.'.$verb;
    }

    /** @return array<int, string> */
    public static function fields(string $resource): array
    {
        return match ($resource) {
            self::PESTICIDE_CATEGORIES => ['code', 'name', 'description', 'is_active'],
            self::ACTIVE_INGREDIENTS => ['name', 'common_name', 'chemical_group', 'mechanism', 'description', 'is_active'],
            self::REGIONS => ['code', 'name', 'level', 'parent_id', 'is_active'],
            self::USERS => ['name', 'email', 'nip', 'phone', 'role', 'access_modules', 'can_verify_reports', 'kabupaten', 'kecamatan', 'desa', 'kelompok_tani', 'password', 'is_active'],
            self::COMMODITIES => ['code', 'name', 'scientific_name', 'group_name', 'population_per_ha', 'description', 'is_active'],
            self::OPT_TARGETS => ['code', 'name', 'scientific_name', 'type', 'plant_parts', 'description', 'symptoms', 'notes', 'commodity_ids', 'is_active'],
            self::PESTICIDES => ['code', 'trade_name', 'active_ingredient', 'concentration', 'category_id', 'inventory_type', 'type', 'formulation', 'manufacturer', 'registration_number', 'registration_status', 'unit', 'min_stock', 'description', 'is_active'],
            self::WORK_UNITS => ['code', 'name', 'short_name', 'parent_id', 'description', 'is_active'],
            self::MEASUREMENT_UNITS => ['code', 'name', 'symbol', 'dimension', 'description', 'is_active'],
            default => throw new \InvalidArgumentException("Unknown master resource: {$resource}"),
        };
    }

    /** @return array<int, string> */
    public static function snapshotFields(string $resource): array
    {
        return match ($resource) {
            self::PESTICIDE_CATEGORIES => ['code', 'name', 'is_active'],
            self::ACTIVE_INGREDIENTS => ['name', 'chemical_group', 'is_active'],
            self::REGIONS => ['code', 'name', 'level', 'parent_id', 'is_active'],
            self::USERS => ['name', 'email', 'role', 'access_modules', 'can_verify_reports', 'is_active'],
            self::COMMODITIES => ['code', 'name', 'group_name', 'is_active'],
            self::OPT_TARGETS => ['code', 'name', 'type', 'is_active'],
            self::PESTICIDES => ['code', 'trade_name', 'category_id', 'unit', 'inventory_type', 'is_active'],
            self::WORK_UNITS => ['code', 'name', 'parent_id', 'is_active'],
            self::MEASUREMENT_UNITS => ['code', 'name', 'dimension', 'is_active'],
            default => throw new \InvalidArgumentException("Unknown master resource: {$resource}"),
        };
    }

    /** @return array<int, string> */
    public static function countRelations(string $resource): array
    {
        return match ($resource) {
            self::PESTICIDE_CATEGORIES, self::ACTIVE_INGREDIENTS => ['pesticides'],
            self::REGIONS => ['children'],
            self::USERS => ['pesticideRequests', 'isoPersonnel'],
            self::COMMODITIES => ['optTargets', 'pesticides'],
            self::OPT_TARGETS => ['pesticideRelations', 'commodityLinks'],
            self::PESTICIDES => ['batches', 'ingredientLinks', 'optTargets', 'commodities'],
            self::WORK_UNITS => ['children'],
            self::MEASUREMENT_UNITS => [],
            default => throw new \InvalidArgumentException("Unknown master resource: {$resource}"),
        };
    }

    /** @return array<int, string> */
    public static function searchColumns(string $resource): array
    {
        return match ($resource) {
            self::PESTICIDE_CATEGORIES => ['code', 'name'],
            self::ACTIVE_INGREDIENTS => ['name', 'common_name', 'chemical_group', 'mechanism'],
            self::REGIONS => ['code', 'name'],
            self::USERS => ['name', 'email', 'nip', 'kabupaten'],
            self::COMMODITIES => ['code', 'name', 'scientific_name'],
            self::OPT_TARGETS => ['code', 'name', 'scientific_name'],
            self::PESTICIDES => ['code', 'trade_name', 'active_ingredient', 'registration_number'],
            self::WORK_UNITS => ['code', 'name', 'short_name'],
            self::MEASUREMENT_UNITS => ['code', 'name', 'symbol'],
            default => ['name'],
        };
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(string $resource, ?int $ignoreId = null, string $mode = 'update'): array
    {
        return match ($resource) {
            self::PESTICIDE_CATEGORIES => [
                'code' => ['required', 'string', 'max:20', Rule::unique('pesticide_categories', 'code')->ignore($ignoreId)],
                'name' => ['required', 'string', 'max:100'],
                'description' => ['nullable', 'string'],
                'is_active' => ['boolean'],
            ],
            self::ACTIVE_INGREDIENTS => [
                'name' => ['required', 'string', 'max:150', Rule::unique('active_ingredients', 'name')->ignore($ignoreId)],
                'common_name' => ['nullable', 'string', 'max:150'],
                'chemical_group' => ['nullable', 'string', 'max:100'],
                'mechanism' => ['nullable', 'string', 'max:150'],
                'description' => ['nullable', 'string'],
                'is_active' => ['boolean'],
            ],
            self::REGIONS => [
                'level' => ['required', Rule::in(array_keys(Region::LEVELS))],
                'code' => ['nullable', 'string', 'max:20', Rule::unique('regions', 'code')->ignore($ignoreId)],
                'name' => ['required', 'string', 'max:150'],
                'parent_id' => ['nullable', 'integer', 'exists:regions,id'],
                'is_active' => ['boolean'],
            ],
            self::USERS => [
                'name' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($ignoreId)],
                'password' => $mode === 'store'
                    ? ['required', 'string', 'min:6']
                    : ['nullable', 'string', 'min:6'],
                'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_PETUGAS])],
                'access_modules' => ['nullable', 'required_if:role,petugas', 'array', 'min:1'],
                'access_modules.*' => ['string', Rule::in(array_keys(User::ACCESS_MODULES))],
                'nip' => ['nullable', 'string', 'max:50'],
                'phone' => ['nullable', 'string', 'max:30'],
                'kabupaten' => ['nullable', 'string', 'max:100'],
                'kecamatan' => ['nullable', 'string', 'max:100'],
                'desa' => ['nullable', 'string', 'max:100'],
                'kelompok_tani' => ['nullable', 'string', 'max:100'],
                'is_active' => ['boolean'],
                'can_verify_reports' => ['boolean'],
            ],
            self::COMMODITIES => [
                'code' => ['required', 'string', 'max:20', Rule::unique('commodities', 'code')->ignore($ignoreId)],
                'name' => ['required', 'string', 'max:150', Rule::unique('commodities', 'name')->ignore($ignoreId)],
                'scientific_name' => ['nullable', 'string', 'max:150'],
                'group_name' => ['required', Rule::in(Commodity::GROUPS)],
                'population_per_ha' => ['nullable', 'numeric', 'min:0'],
                'description' => ['nullable', 'string'],
                'is_active' => ['boolean'],
            ],
            self::OPT_TARGETS => [
                'code' => ['nullable', 'string', 'max:30', Rule::unique('opt_targets', 'code')->ignore($ignoreId)],
                'name' => ['required', 'string', 'max:150', Rule::unique('opt_targets', 'name')->ignore($ignoreId)],
                'scientific_name' => ['nullable', 'string', 'max:150'],
                'type' => ['required', Rule::in(OptTarget::TYPES)],
                'plant_parts' => ['nullable', 'string', 'max:200'],
                'description' => ['nullable', 'string'],
                'symptoms' => ['nullable', 'string'],
                'notes' => ['nullable', 'string'],
                'commodity_ids' => ['nullable', 'array'],
                'commodity_ids.*' => ['integer', 'distinct', 'exists:commodities,id'],
                'is_active' => ['boolean'],
            ],
            self::PESTICIDES => [
                'code' => ['required', 'string', 'max:50', Rule::unique('pesticides', 'code')->ignore($ignoreId)],
                'trade_name' => ['required', 'string', 'max:150'],
                'active_ingredient' => ['nullable', 'string', 'max:150'],
                'concentration' => ['nullable', 'string', 'max:80'],
                'category_id' => ['required', 'exists:pesticide_categories,id'],
                'inventory_type' => ['required', Rule::in(array_keys(Pesticide::INVENTORY_TYPES))],
                'type' => ['nullable', 'string', 'max:80'],
                'formulation' => ['nullable', 'string', 'max:50'],
                'manufacturer' => ['nullable', 'string', 'max:150'],
                'registration_number' => ['nullable', 'string', 'max:100'],
                'registration_holder' => ['nullable', 'string', 'max:150'],
                'origin_country' => ['nullable', 'string', 'max:100'],
                'registration_date' => ['nullable', 'date'],
                'registration_expiry_date' => ['nullable', 'date'],
                'registration_status' => ['nullable', Rule::in(Pesticide::REGISTRATION_STATUSES)],
                'reference_source' => ['nullable', 'string'],
                'unit' => ['required', 'string', 'max:30'],
                'measurement_unit_id' => ['nullable', 'integer', 'exists:measurement_units,id'],
                'min_stock' => ['nullable', 'numeric', 'min:0'],
                'description' => ['nullable', 'string'],
                'is_active' => ['boolean'],

                'active_ingredients' => ['nullable', 'array'],
                'active_ingredients.*.active_ingredient_id' => ['nullable', 'integer', 'exists:active_ingredients,id'],
                'active_ingredients.*.name' => ['nullable', 'string', 'max:150'],
                'active_ingredients.*.concentration' => ['nullable', 'string', 'max:80'],
                'active_ingredients.*.concentration_unit' => ['nullable', 'string', 'max:50'],

                'commodity_ids' => ['nullable', 'array'],
                'commodity_ids.*' => ['integer', 'distinct', 'exists:commodities,id'],
                'opt_target_ids' => ['nullable', 'array'],
                'opt_target_ids.*' => ['integer', 'distinct', 'exists:opt_targets,id'],
                'opt_relations' => ['nullable', 'array'],
                'opt_relations.*.commodity_id' => ['required', 'exists:commodities,id'],
                'opt_relations.*.opt_target_id' => ['required', 'exists:opt_targets,id'],
                'opt_relations.*.dose' => ['nullable', 'string', 'max:100'],
                'opt_relations.*.dose_unit' => ['nullable', 'string', 'max:50'],
                'opt_relations.*.application_method' => ['nullable', 'string', 'max:150'],
                'opt_relations.*.usage_notes' => ['nullable', 'string'],
                'opt_relations.*.reference_source' => ['nullable', 'string'],
                'opt_relations.*.verification_status' => ['required', Rule::in(\App\Models\PestisidaOpt::VERIFICATION_STATUSES)],
            ],
            self::WORK_UNITS => [
                'code' => ['required', 'string', 'max:20', Rule::unique('work_units', 'code')->ignore($ignoreId)],
                'name' => ['required', 'string', 'max:150', Rule::unique('work_units', 'name')->ignore($ignoreId)],
                'short_name' => ['nullable', 'string', 'max:50'],
                'parent_id' => ['nullable', 'integer', 'exists:work_units,id'],
                'description' => ['nullable', 'string'],
                'is_active' => ['boolean'],
            ],
            self::MEASUREMENT_UNITS => [
                'code' => ['required', 'string', 'max:20', Rule::unique('measurement_units', 'code')->ignore($ignoreId)],
                'name' => ['required', 'string', 'max:150', Rule::unique('measurement_units', 'name')->ignore($ignoreId)],
                'symbol' => ['nullable', 'string', 'max:20'],
                'dimension' => ['required', Rule::in(array_keys(MeasurementUnit::DIMENSIONS))],
                'description' => ['nullable', 'string'],
                'is_active' => ['boolean'],
            ],
            default => throw new \InvalidArgumentException("Unknown master resource: {$resource}"),
        };
    }

    /**
     * Cross-field validation that mirrors the legacy Inertia controllers so
     * the JSON API cannot create a state the legacy UI would reject.
     *
     * @param  array<string, mixed>  $data
     */
    public static function afterValidate(string $resource, array $data, ?int $ignoreId, Validator $validator): void
    {
        if (! $validator->errors()->isEmpty()) {
            return;
        }

        if ($resource === self::REGIONS) {
            self::afterValidateRegion($data, $ignoreId, $validator);
        }

        if ($resource === self::USERS) {
            self::afterValidateUser($data, $validator);
        }

        if ($resource === self::PESTICIDES) {
            self::afterValidatePesticide($data, $validator);
        }

        if ($resource === self::WORK_UNITS) {
            self::afterValidateHierarchy(
                $data,
                $ignoreId,
                $validator,
                WorkUnit::class,
                'unit kerja',
            );
        }
    }

    /** @param  array<string, mixed>  $data */
    private static function afterValidateRegion(array $data, ?int $ignoreId, Validator $validator): void
    {
        $level = $data['level'] ?? null;
        $parentId = $data['parent_id'] ?? null;

        if (! is_string($level)) {
            return;
        }

        $parentLevel = Region::parentLevelFor($level);

        if ($parentLevel === null) {
            return;
        }

        if (empty($parentId)) {
            $validator->errors()->add('parent_id', 'Induk wilayah wajib dipilih untuk tingkat '.Region::LEVELS[$level].'.');

            return;
        }

        if (! is_numeric($parentId)) {
            $validator->errors()->add('parent_id', 'Induk wilayah tidak valid.');

            return;
        }

        $parentId = (int) $parentId;
        $parent = Region::find($parentId);

        if (! $parent || $parent->level !== $parentLevel) {
            $validator->errors()->add('parent_id', 'Induk wilayah harus berjenis '.Region::LEVELS[$parentLevel].'.');

            return;
        }

        if ($ignoreId !== null && self::isSelfOrDescendant($ignoreId, $parent->id, Region::class)) {
            $validator->errors()->add('parent_id', 'Induk wilayah tidak boleh wilayah itu sendiri atau turunannya.');

            return;
        }

        $duplicate = Region::query()
            ->where('level', $level)
            ->where('name', $data['name'])
            ->where('parent_id', $parentId)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($duplicate) {
            $validator->errors()->add('name', 'Nama wilayah sudah terdaftar pada induk yang sama.');
        }
    }

    /** @param  array<string, mixed>  $data */
    private static function afterValidateUser(array $data, Validator $validator): void
    {
        if (! ($data['can_verify_reports'] ?? false)) {
            return;
        }

        if (
            ($data['role'] ?? null) !== User::ROLE_PETUGAS
            || ! in_array('reporting', $data['access_modules'] ?? [], true)
        ) {
            $validator->errors()->add('can_verify_reports', 'Pemeriksa laporan harus memiliki akses modul Pelaporan POPT.');
        }
    }

    /** @param  array<string, mixed>  $data */
    private static function afterValidatePesticide(array $data, Validator $validator): void
    {
        if (($data['inventory_type'] ?? null) === 'pestisida') {
            $hasLegacyIngredient = filled($data['active_ingredient'] ?? null);
            $hasIngredientRows = collect($data['active_ingredients'] ?? [])
                ->contains(fn (array $row): bool => filled($row['name'] ?? null)
                    || filled($row['active_ingredient_id'] ?? null));

            if (! $hasLegacyIngredient && ! $hasIngredientRows) {
                $validator->errors()->add('active_ingredient', 'Bahan aktif wajib diisi untuk produk pestisida.');
            }
        }

        // Unknown raw text remains historical; a matching canonical master is
        // resolved in prepareForSave() without inventing a new row.

        foreach (Pesticide::optRelationErrors($data['opt_relations'] ?? []) as $field => $message) {
            $validator->errors()->add($field, $message);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  class-string<Model>  $modelClass
     */
    private static function afterValidateHierarchy(
        array $data,
        ?int $ignoreId,
        Validator $validator,
        string $modelClass,
        string $label,
    ): void {
        $parentId = $data['parent_id'] ?? null;
        if (empty($parentId)) {
            return;
        }

        if (! is_numeric($parentId)) {
            $validator->errors()->add('parent_id', 'Induk '.$label.' tidak valid.');

            return;
        }

        $parentId = (int) $parentId;

        if ($ignoreId !== null && self::isSelfOrDescendant($ignoreId, $parentId, $modelClass)) {
            $validator->errors()->add('parent_id', 'Induk '.$label.' tidak boleh '.$label.' itu sendiri atau turunannya.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalize(string $resource, array $data): array
    {
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        if (in_array($resource, [self::PESTICIDE_CATEGORIES, self::REGIONS, self::COMMODITIES, self::OPT_TARGETS, self::PESTICIDES, self::WORK_UNITS, self::MEASUREMENT_UNITS], true)) {
            $data['code'] = filled($data['code'] ?? null)
                ? strtoupper(trim((string) $data['code']))
                : null;
        }

        if (in_array($resource, [self::ACTIVE_INGREDIENTS, self::COMMODITIES, self::OPT_TARGETS, self::WORK_UNITS, self::MEASUREMENT_UNITS], true)) {
            $data['name'] = trim((string) ($data['name'] ?? ''));
        }

        if ($resource === self::REGIONS && ($data['level'] ?? null) === Region::LEVEL_PROVINSI) {
            $data['parent_id'] = null;
        }

        if ($resource === self::PESTICIDES) {
            // Kolom lama bersifat NOT NULL walaupun barang non-pestisida tidak
            // punya bahan aktif; samakan dengan summarizeIngredients() legacy.
            $data['active_ingredient'] = trim((string) ($data['active_ingredient'] ?? ''));
            $data['concentration'] = trim((string) ($data['concentration'] ?? ''));
            $data['min_stock'] = $data['min_stock'] ?? 0;
            $data['registration_status'] = $data['registration_status'] ?? 'belum_diverifikasi';
        }

        return $data;
    }

    /**
     * Prepare validated data for persistence. Sensitive fields (password,
     * role access, relation sync) stay in one place instead of leaking into
     * the generic controller.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepareForSave(string $resource, array $data, ?Model $model = null): array
    {
        if ($resource === self::USERS) {
            $password = $data['password'] ?? null;
            unset($data['password']);

            if (is_string($password) && $password !== '') {
                $data['password'] = Hash::make($password);
            }

            $role = $data['role'] ?? User::ROLE_PETUGAS;
            $data['access_modules'] = $role === User::ROLE_ADMIN
                ? null
                : array_values(array_unique($data['access_modules'] ?? []));
            $data['can_verify_reports'] = $role === User::ROLE_PETUGAS
                && (bool) ($data['can_verify_reports'] ?? false);
        }

        if ($resource === self::OPT_TARGETS) {
            unset($data['commodity_ids']);
        }

        if ($resource === self::PESTICIDES) {
            if (array_key_exists('active_ingredients', $data)) {
                $data = array_merge($data, Pesticide::summarizeIngredients($data['active_ingredients']));
            }

            $unit = ! empty($data['measurement_unit_id'] ?? null)
                ? MeasurementUnit::find((int) $data['measurement_unit_id'])
                : MeasurementUnit::resolve((string) ($data['unit'] ?? ''));

            $data['unit'] = $unit?->code ?? ($data['unit'] ?? null);
            $data['measurement_unit_id'] = $unit?->id;

            unset(
                $data['active_ingredients'],
                $data['commodity_ids'],
                $data['opt_target_ids'],
                $data['opt_relations'],
            );
        }

        return $data;
    }

    /**
     * Post-persistence side effects that must share the same audit trail.
     *
     * @param  array<string, mixed>  $data
     */
    public static function afterSave(string $resource, Model $model, array $data, bool $created = false): void
    {
        if ($resource === self::USERS && $created && $model instanceof User) {
            $model->forceFill(['email_verified_at' => now()])->saveQuietly();
        }

        if ($resource === self::OPT_TARGETS && $model instanceof OptTarget && array_key_exists('commodity_ids', $data)) {
            $model->commodityLinks()->sync($data['commodity_ids'] ?? []);
            $model->forceFill([
                'commodities' => $model->commodityLinks()->orderBy('name')->pluck('name')->implode(', '),
            ])->saveQuietly();
        }

        if ($resource === self::PESTICIDES && $model instanceof Pesticide) {
            if (array_key_exists('active_ingredients', $data)) {
                $model->syncIngredients($data['active_ingredients'] ?? []);
            }

            $relations = $data['opt_relations'] ?? null;
            $commodityIds = array_values(array_unique(array_filter(array_map('intval', $data['commodity_ids'] ?? []))));
            $optTargetIds = array_values(array_unique(array_filter(array_map('intval', $data['opt_target_ids'] ?? []))));

            if ($relations === null) {
                $model->syncOptRelations(
                    Pesticide::relationsFromTargets($commodityIds, $optTargetIds),
                    $commodityIds,
                    $optTargetIds,
                    false,
                );
            } else {
                $model->syncOptRelations($relations, $commodityIds, $optTargetIds);
            }
        }
    }

    /**
     * Human-readable blockers that must be resolved before a hard delete.
     *
     * @return array<int, string>
     */
    public static function blockers(Model $record, ?int $currentUserId = null): array
    {
        $blockers = [];
        $key = $record->getKey();

        if ($key !== null && AuditLog::query()
            ->where('model_type', $record::class)
            ->where('model_id', $key)
            ->exists()) {
            $blockers[] = 'jejak audit pada objek';
        }

        if ($record instanceof PesticideCategory && $record->pesticides()->exists()) {
            $blockers[] = 'produk pestisida';
        }

        if ($record instanceof ActiveIngredient && $record->pesticides()->exists()) {
            $blockers[] = 'produk pestisida';
        }

        if ($record instanceof Region && $record->children()->exists()) {
            $blockers[] = 'wilayah turunan';
        }

        if ($record instanceof User) {
            if ($currentUserId !== null && $record->id === $currentUserId) {
                $blockers[] = 'akun sendiri';
            }
            if ($record->pesticideRequests()->exists()) {
                $blockers[] = 'riwayat permohonan';
            }
            if (AuditLog::query()->where('user_id', $record->id)->exists()) {
                $blockers[] = 'jejak audit';
            }
            if ($record->isoPersonnel()->exists()) {
                $blockers[] = 'data personel ISO';
            }
            if (self::hasRows('passkeys', 'user_id', (int) $record->id)) {
                $blockers[] = 'kunci akses';
            }
            if (self::hasRows('app_notifications', 'user_id', (int) $record->id)) {
                $blockers[] = 'notifikasi';
            }
            if (self::hasRows('ai_conversations', 'user_id', (int) $record->id)) {
                $blockers[] = 'percakapan asisten';
            }
        }

        if ($record instanceof Commodity) {
            if ($record->optTargets()->exists()) {
                $blockers[] = 'OPT terkait';
            }
            if ($record->pesticides()->exists()) {
                $blockers[] = 'produk pestisida';
            }
            if (\App\Models\PestisidaOpt::query()->where('commodity_id', $record->id)->exists()) {
                $blockers[] = 'rekomendasi pestisida';
            }
            if (\App\Models\PesticideRequest::query()->where('commodity_id', $record->id)->exists()) {
                $blockers[] = 'riwayat permohonan';
            }
        }

        if ($record instanceof OptTarget) {
            if ($record->pesticideRelations()->exists()) {
                $blockers[] = 'rekomendasi pestisida';
            }
            if ($record->commodityLinks()->exists()) {
                $blockers[] = 'komoditas terkait';
            }
            if (\App\Models\PesticideRequest::query()->where('opt_target_id', $record->id)->exists()) {
                $blockers[] = 'riwayat permohonan';
            }
        }

        if ($record instanceof Pesticide) {
            if ($record->batches()->exists()) {
                $blockers[] = 'batch stok';
            }
            if ($record->ingredientLinks()->exists()) {
                $blockers[] = 'bahan aktif';
            }
            if ($record->optRelations()->exists()) {
                $blockers[] = 'rekomendasi OPT';
            }
            if (self::hasRows('pesticide_request_details', 'pesticide_id', (int) $record->id)) {
                $blockers[] = 'riwayat permohonan';
            }
            if (self::hasRows('stock_requests', 'pesticide_id', (int) $record->id)) {
                $blockers[] = 'usulan stok';
            }
            if (self::hasRows('procurement_details', 'pesticide_id', (int) $record->id)) {
                $blockers[] = 'detail pengadaan';
            }
            if (self::hasRows('procurement_receipt_details', 'pesticide_id', (int) $record->id)) {
                $blockers[] = 'detail penerimaan pengadaan';
            }
            if (self::hasRows('distribution_details', 'pesticide_id', (int) $record->id)) {
                $blockers[] = 'detail distribusi';
            }
            if (self::hasRows('stock_transaction_details', 'pesticide_id', (int) $record->id)) {
                $blockers[] = 'riwayat transaksi stok';
            }
        }

        if ($record instanceof WorkUnit && $record->children()->exists()) {
            $blockers[] = 'unit kerja turunan';
        }

        if ($record instanceof MeasurementUnit) {
            // 9.8E.3 links remain additive: check FK plus every canonical
            // representation of this unit in raw historical text.
            $labels = collect([$record->code, $record->name, $record->symbol])
                ->filter(fn ($value): bool => filled($value))
                ->map(fn ($value): string => mb_strtolower(trim((string) $value)))
                ->unique()
                ->values()
                ->all();

            $usages = [
                'pesticides' => ['unit', 'satuan pada produk pestisida'],
                'iso_test_parameters' => ['unit', 'satuan pada parameter pengujian'],
                'opt_attack_reports' => ['area_unit', 'satuan pada laporan serangan OPT'],
                'dpi_reports' => ['area_unit', 'satuan pada laporan DPI'],
                'pesticide_batches' => ['unit', 'satuan pada batch pestisida'],
                'procurement_details' => ['unit', 'satuan pada detail pengadaan'],
                'stock_transaction_details' => ['unit', 'satuan pada transaksi stok'],
                'pesticide_request_details' => ['unit', 'satuan pada detail permohonan'],
                'distribution_details' => ['unit', 'satuan pada detail distribusi'],
                'opt_area_records' => ['area_unit', 'satuan pada catatan luas OPT'],
                'iso_test_record_results' => ['unit', 'satuan pada hasil pengujian'],
            ];

            foreach ($usages as $table => [$rawColumn, $label]) {
                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $rawColumn)) {
                    continue;
                }

                $hasReference = Schema::hasColumn($table, 'measurement_unit_id');
                $exists = DB::table($table)
                    ->where(function ($query) use ($hasReference, $record, $rawColumn, $labels): void {
                        if ($hasReference) {
                            $query->where('measurement_unit_id', $record->id);
                        }
                        $query->orWhereIn(DB::raw('LOWER('.$rawColumn.')'), $labels);
                    })
                    ->exists();

                if ($exists) {
                    $blockers[] = $label;
                }
            }
        }

        return array_values(array_unique($blockers));
    }

    private static function hasRows(string $table, string $column, int $id): bool
    {
        return Schema::hasTable($table)
            && Schema::hasColumn($table, $column)
            && DB::table($table)->where($column, $id)->exists();
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private static function isSelfOrDescendant(
        int $recordId,
        int $candidateParentId,
        string $modelClass,
    ): bool {
        $guard = 0;

        while ($candidateParentId !== 0 && $guard < 25) {
            if ($candidateParentId === $recordId) {
                return true;
            }

            $parentId = $modelClass::query()->whereKey($candidateParentId)->value('parent_id');
            $candidateParentId = $parentId === null ? 0 : (int) $parentId;
            $guard++;
        }

        return false;
    }
}
