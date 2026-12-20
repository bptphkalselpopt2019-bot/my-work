<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Support\Concerns\SyncsMeasurementUnitLink;

/**
 * @property-read Region|null $provinsi
 * @property-read Region|null $kabupaten
 * @property-read Region|null $kecamatan
 * @property-read Region|null $desa
 * @property-read Commodity|null $commodity
 * @property-read OptTarget|null $optTarget
 * @property-read User|null $creator
 * @property-read User|null $updater
 */
class OptAreaRecord extends Model
{
    use SyncsMeasurementUnitLink;

    protected function measurementUnitRawColumn(): string
    {
        return 'area_unit';
    }

    public const CATEGORY_PANGAN = 'Pangan';

    public const CATEGORY_HORTIKULTURA = 'Hortikultura';

    public const CATEGORY_PERKEBUNAN = 'Perkebunan';

    public const UNIT_HECTARE = 'Ha';

    public const UNIT_SQUARE_METER = 'm²';

    public const PERIOD_I = 'I';

    public const PERIOD_II = 'II';

    public const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public const HEADERS = [
        'Provinsi',
        'Kab/Kota',
        'Kode Kabupaten',
        'Kecamatan',
        'Desa',
        'Bulan',
        'Tahun',
        'Periode',
        'Kategori',
        'Komoditas',
        'Satuan',
        'Jenis OPT',
        'LSS Ringan',
        'LSS Sedang',
        'LSS Berat',
        'LSS Puso',
        'Terkendali',
        'Panen',
        'LTS Ringan',
        'LTS Sedang',
        'LTS Berat',
        'LTS Puso',
        'LP (Pemusnahan)',
        'LP (Pestisida Kimia)',
        'LP (Cara Lain)',
        'LP (Agens Hayati)',
        'LKS Ringan',
        'LKS Sedang',
        'LKS Berat',
        'LKS Puso',
    ];

    public const LSS_FIELDS = [
        'lss_light',
        'lss_medium',
        'lss_heavy',
        'lss_puso',
    ];

    public const LTS_FIELDS = [
        'lts_light',
        'lts_medium',
        'lts_heavy',
        'lts_puso',
    ];

    public const LP_FIELDS = [
        'lp_eradication',
        'lp_chemical',
        'lp_other',
        'lp_biological',
    ];

    public const LKS_FIELDS = [
        'lks_light',
        'lks_medium',
        'lks_heavy',
        'lks_puso',
    ];

    public const NUMERIC_FIELDS = [
        ...self::LSS_FIELDS,
        'controlled_area',
        'harvested_area',
        ...self::LTS_FIELDS,
        ...self::LP_FIELDS,
        ...self::LKS_FIELDS,
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            ...collect(self::NUMERIC_FIELDS)->mapWithKeys(fn (string $field) => [$field => 'decimal:2'])->all(),
        ];
    }

    /** @return BelongsTo<Region, $this> */
    public function provinsi(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'provinsi_id');
    }

    /** @return BelongsTo<Region, $this> */
    public function kabupaten(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'kabupaten_id');
    }

    /** @return BelongsTo<Region, $this> */
    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'kecamatan_id');
    }

    /** @return BelongsTo<Region, $this> */
    public function desa(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'desa_id');
    }

    /** @return BelongsTo<Commodity, $this> */
    public function commodity(): BelongsTo
    {
        return $this->belongsTo(Commodity::class);
    }

    /** @return BelongsTo<OptTarget, $this> */
    public function optTarget(): BelongsTo
    {
        return $this->belongsTo(OptTarget::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForPeriod(Builder $query, int $year, int $month, string $period): Builder
    {
        return $query->where('year', $year)
            ->where('month', $month)
            ->where('period', $period);
    }

    /**
     * @return array<string, float>
     */
    public function totals(): array
    {
        $sum = fn (array $fields): float => array_sum(array_map(
            fn (string $field): float => (float) ($this->{$field} ?? 0),
            $fields,
        ));

        return [
            'luas_serangan' => $sum(self::LSS_FIELDS),
            'luas_tambah_serangan' => $sum(self::LTS_FIELDS),
            'luas_terkendali' => (float) ($this->controlled_area ?? 0),
            'luas_panen' => (float) ($this->harvested_area ?? 0),
            'luas_pengendalian' => $sum(self::LP_FIELDS),
            'luas_kerusakan' => (float) ($this->lks_puso ?? 0),
            'luas_keadaan_akhir' => $sum(self::LKS_FIELDS),
        ];
    }

    public function scopeVisibleTo(Builder $query, User $user, bool $canViewAll = false, bool $canViewScope = false): Builder
    {
        $auth = app(\App\Support\Authorization\AuthorizationService::class);
        $scope = app(\App\Support\Authorization\ScopeService::class);

        if ($canViewAll || $auth->isSuperAdmin($user)) {
            return $query;
        }

        if ($canViewScope && $scope->sbacEnabled() && $scope->sbacEnforce()) {
            return $scope->applyRegionIdScope($query, $user, 'kabupaten_id', 'kecamatan_id', 'desa_id');
        }

        // Legacy fallback / SBAC not enforced: preserve current module-based visibility.
        return $query;
    }
}
