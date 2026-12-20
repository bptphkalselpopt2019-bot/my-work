<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\StockLedger;
use App\Support\Concerns\SyncsMeasurementUnitLink;

class Pesticide extends Model
{
    use SyncsMeasurementUnitLink;

    public const INVENTORY_TYPES = [
        'pestisida' => 'Pestisida',
        'aph' => 'Agens Pengendali Hayati',
        'bahan_lain' => 'Bahan Lain',
    ];

    public const REGISTRATION_STATUSES = [
        'aktif',
        'kedaluwarsa',
        'dicabut',
        'belum_diverifikasi',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'min_stock' => 'decimal:2',
            'last_stock_notification_at' => 'datetime',
            'registration_date' => 'date',
            'registration_expiry_date' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PesticideCategory::class, 'category_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(PesticideBatch::class);
    }

    public function activeIngredients(): HasMany
    {
        return $this->hasMany(PesticideActiveIngredient::class)
            ->orderBy('position')
            ->orderBy('id');
    }

    public function ingredientLinks(): BelongsToMany
    {
        return $this->belongsToMany(ActiveIngredient::class, 'pestisida_bahan_aktif')
            ->withPivot(['concentration', 'concentration_unit'])
            ->withTimestamps();
    }

    public function optTargets(): BelongsToMany
    {
        return $this->belongsToMany(OptTarget::class, 'opt_target_pesticide');
    }

    public function commodities(): BelongsToMany
    {
        return $this->belongsToMany(Commodity::class, 'commodity_pesticide');
    }

    public function optRelations(): HasMany
    {
        return $this->hasMany(PestisidaOpt::class)
            ->orderBy('commodity_id')
            ->orderBy('opt_target_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeRecommendable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('inventory_type', 'pestisida')
            ->where('registration_status', 'aktif')
            ->where(function (Builder $builder) {
                $builder->whereNull('registration_expiry_date')
                    ->orWhereDate('registration_expiry_date', '>=', now()->toDateString());
            });
    }

    public function scopePesticide(Builder $query): Builder
    {
        return $query->where('inventory_type', 'pestisida');
    }

    public function inventoryTypeLabel(): string
    {
        $type = $this->inventory_type;

        if (! is_string($type) || $type === '') {
            return self::INVENTORY_TYPES['pestisida'];
        }

        return self::INVENTORY_TYPES[$type] ?? $type;
    }

    public function scopeWithLedgerStock(Builder $query, string $alias = 'stock_sum'): Builder
    {
        return $query->addSelect([$alias => StockLedger::pesticideBalanceSubquery()]);
    }

    public function isRecommendable(): bool
    {
        return $this->is_active
            && $this->registration_status === 'aktif'
            && (! $this->registration_expiry_date || $this->registration_expiry_date->gte(now()->startOfDay()));
    }

    public function scopeForOptTarget(Builder $query, int $optTargetId): Builder
    {
        return $query->whereHas('optTargets', fn (Builder $builder) => $builder->where('opt_targets.id', $optTargetId));
    }

    public function scopeForCommodity(Builder $query, int $commodityId): Builder
    {
        return $query->whereHas('commodities', fn (Builder $builder) => $builder->where('commodities.id', $commodityId));
    }

    public function scopeForCanonicalOptTarget(Builder $query, int $optTargetId): Builder
    {
        return $query->whereHas('optRelations', fn (Builder $builder) => $builder
            ->where('pestisida_opt.opt_target_id', $optTargetId));
    }

    public function scopeForCanonicalCommodity(Builder $query, int $commodityId): Builder
    {
        return $query->whereHas('optRelations', fn (Builder $builder) => $builder
            ->where('pestisida_opt.commodity_id', $commodityId));
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, string>
     */
    public static function optRelationErrors(array $rows): array
    {
        $errors = [];
        $seen = [];

        foreach ($rows as $index => $row) {
            $commodityId = (int) ($row['commodity_id'] ?? 0);
            $optTargetId = (int) ($row['opt_target_id'] ?? 0);

            if (! $commodityId || ! $optTargetId) {
                continue;
            }

            $key = $commodityId.'-'.$optTargetId;

            if (isset($seen[$key])) {
                $errors["opt_relations.{$index}.opt_target_id"] = 'Kombinasi komoditas dan OPT ini sudah dipilih. Hapus baris duplikat.';

                continue;
            }

            $seen[$key] = true;

            $linked = DB::table('komoditas_opt')
                ->where('commodity_id', $commodityId)
                ->where('opt_target_id', $optTargetId)
                ->exists();

            if (! $linked) {
                $errors["opt_relations.{$index}.opt_target_id"] = 'OPT yang dipilih tidak terdaftar sebagai sasaran komoditas tersebut. Perbarui relasi pada menu Daftar OPT terlebih dahulu.';
            }
        }

        return $errors;
    }

    /**
     * Derive canonical relation rows from legacy target-only payloads.
     *
     * @param  array<int, int|string>  $commodityIds
     * @param  array<int, int|string>  $optTargetIds
     * @return array<int, array<string, mixed>>
     */
    public static function relationsFromTargets(array $commodityIds, array $optTargetIds): array
    {
        $commodities = array_values(array_unique(array_filter(array_map('intval', $commodityIds))));
        $targets = array_values(array_unique(array_filter(array_map('intval', $optTargetIds))));
        $rows = [];

        foreach ($commodities as $commodityId) {
            foreach ($targets as $optTargetId) {
                $rows[] = [
                    'commodity_id' => $commodityId,
                    'opt_target_id' => $optTargetId,
                    'verification_status' => 'belum_diverifikasi',
                ];
            }
        }

        return $rows;
    }

    public function syncIngredients(array $ingredients): void
    {
        $clean = self::cleanIngredients($ingredients);

        DB::transaction(function () use ($clean) {
            PesticideActiveIngredient::where('pesticide_id', $this->id)->delete();
            DB::table('pestisida_bahan_aktif')->where('pesticide_id', $this->id)->delete();

            $seen = [];

            $clean->each(function (array $ingredient, int $index) use (&$seen) {
                $master = $ingredient['active_ingredient_id']
                    ? ActiveIngredient::find($ingredient['active_ingredient_id'])
                    : null;

                $master ??= ActiveIngredient::firstOrCreate(
                    ['name' => $ingredient['name']],
                    ['is_active' => true],
                );

                if (isset($seen[$master->id])) {
                    return;
                }

                $seen[$master->id] = true;

                $this->activeIngredients()->create([
                    'name' => $master->name,
                    'concentration' => $ingredient['legacy_concentration'] ?: null,
                    'position' => $index,
                ]);

                $this->ingredientLinks()->attach($master->id, [
                    'concentration' => $ingredient['concentration_value'] ?: null,
                    'concentration_unit' => $ingredient['concentration_unit'] ?: null,
                ]);
            });

            $this->forceFill(self::summarizeIngredients($clean->all()))->saveQuietly();
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, int|string>  $extraCommodityIds
     * @param  array<int, int|string>  $extraOptTargetIds
     */
    public function syncOptRelations(
        array $rows,
        array $extraCommodityIds = [],
        array $extraOptTargetIds = [],
        bool $ensureKomoditasOpt = true,
    ): void {
        DB::transaction(function () use ($rows, $extraCommodityIds, $extraOptTargetIds, $ensureKomoditasOpt): void {
            $seen = [];
            $keptIds = [];

            foreach ($rows as $row) {
                $commodityId = (int) ($row['commodity_id'] ?? 0);
                $optTargetId = (int) ($row['opt_target_id'] ?? 0);

                if (! $commodityId || ! $optTargetId) {
                    continue;
                }

                $key = $commodityId.'-'.$optTargetId;

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;

                $status = $row['verification_status'] ?? 'belum_diverifikasi';
                $verified = $status === 'terverifikasi';
                $verifiedAt = $verified
                    ? ($row['verified_at'] ?? now())
                    : null;

                $relation = PestisidaOpt::updateOrCreate(
                    [
                        'pesticide_id' => $this->id,
                        'commodity_id' => $commodityId,
                        'opt_target_id' => $optTargetId,
                    ],
                    [
                        'dose' => $row['dose'] ?? null,
                        'dose_unit' => $row['dose_unit'] ?? null,
                        'application_method' => $row['application_method'] ?? null,
                        'usage_notes' => $row['usage_notes'] ?? null,
                        'reference_source' => $row['reference_source'] ?? null,
                        'verification_status' => $status,
                        'verified_at' => $verifiedAt,
                        'verified_by' => $verified ? Auth::id() : null,
                    ],
                );

                $keptIds[] = $relation->id;

                if ($ensureKomoditasOpt) {
                    DB::table('komoditas_opt')->insertOrIgnore([
                        'commodity_id' => $commodityId,
                        'opt_target_id' => $optTargetId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            PestisidaOpt::where('pesticide_id', $this->id)
                ->when($keptIds !== [], fn ($query) => $query->whereNotIn('id', $keptIds))
                ->when($keptIds === [], fn ($query) => $query)
                ->delete();

            $commodityIds = collect($rows)->pluck('commodity_id')
                ->merge($extraCommodityIds)
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $optTargetIds = collect($rows)->pluck('opt_target_id')
                ->merge($extraOptTargetIds)
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $this->commodities()->sync($commodityIds);
            $this->optTargets()->sync($optTargetIds);
        });
    }

    /**
     * @param  array<int, array{name?: string|null, active_ingredient_id?: int|null, concentration?: string|null, concentration_unit?: string|null}>  $ingredients
     * @return \Illuminate\Support\Collection<int, array{name: string, active_ingredient_id: int|null, concentration: string, legacy_concentration: string, concentration_value: string, concentration_unit: string}>
     */
    /**
     * Ringkasan kompatibilitas untuk kolom lama `active_ingredient` dan
     * `concentration` yang masih dipakai modul permohonan dan asisten AI.
     *
     * @param  array<int, array<string, mixed>>  $ingredients
     * @return array{active_ingredient: string, concentration: string}
     */
    public static function summarizeIngredients(array $ingredients): array
    {
        $rows = collect($ingredients)
            ->map(function (array $ingredient) {
                $name = trim((string) ($ingredient['name'] ?? ''));

                if (! empty($ingredient['active_ingredient_id'])) {
                    $name = ActiveIngredient::find($ingredient['active_ingredient_id'])?->name ?? $name;
                }

                $value = trim((string) ($ingredient['concentration'] ?? ''));
                $unit = trim((string) ($ingredient['concentration_unit'] ?? ''));

                if ($unit !== '' && ! str_contains(mb_strtolower($value), mb_strtolower($unit))) {
                    $value = trim($value.' '.$unit);
                }

                return ['name' => $name, 'concentration' => $value];
            })
            ->filter(fn (array $ingredient) => $ingredient['name'] !== '')
            ->values();

        return [
            'active_ingredient' => $rows->pluck('name')->implode(' + '),
            'concentration' => $rows->pluck('concentration')->filter()->implode(' + '),
        ];
    }

    private static function cleanIngredients(array $ingredients): \Illuminate\Support\Collection
    {
        return collect($ingredients)
            ->map(function (array $ingredient) {
                $id = isset($ingredient['active_ingredient_id']) && $ingredient['active_ingredient_id']
                    ? (int) $ingredient['active_ingredient_id']
                    : null;

                $name = trim((string) ($ingredient['name'] ?? ''));

                if ($id) {
                    $name = ActiveIngredient::find($id)?->name ?? $name;
                }

                $value = trim((string) ($ingredient['concentration'] ?? ''));
                $unit = trim((string) ($ingredient['concentration_unit'] ?? ''));

                $legacy = $value;

                if ($unit !== '' && ! str_contains(mb_strtolower($legacy), mb_strtolower($unit))) {
                    $legacy = trim($legacy.' '.$unit);
                }

                return [
                    'name' => $name,
                    'active_ingredient_id' => $id,
                    'concentration' => $legacy,
                    'legacy_concentration' => $legacy,
                    'concentration_value' => $value,
                    'concentration_unit' => $unit,
                ];
            })
            ->filter(fn (array $ingredient) => $ingredient['name'] !== '')
            ->values();
    }

    public function totalStock(): float
    {
        return StockLedger::pesticideBalance($this->id);
    }

    public function availableStock(): float
    {
        return max(0, StockLedger::availablePesticideBalance($this->id));
    }

    public function unitLabel(): string
    {
        $unit = $this->measurement_unit_id
            ? MeasurementUnit::find($this->measurement_unit_id)
            : ($this->unit ? MeasurementUnit::resolve($this->unit) : null);

        return $unit?->name ?: ($this->unit ?: 'Liter');
    }

    public function stockStatus(): string
    {
        if ($this->totalStock() <= 0) {
            return 'Habis';
        }

        if ($this->totalStock() <= (float) $this->min_stock) {
            return 'Menipis';
        }

        return 'Aman';
    }
}