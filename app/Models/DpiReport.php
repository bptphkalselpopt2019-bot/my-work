<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\Concerns\SyncsMeasurementUnitLink;

/**
 * @property int $id
 * @property int|null $reported_by
 * @property string $hazard_type
 * @property string $event_code
 * @property int $year
 * @property int $month
 * @property string $period
 * @property int $kabupaten_id
 * @property int $kecamatan_id
 * @property int $desa_id
 * @property int $commodity_id
 * @property string $variety
 * @property string $verification_status
 * @property-read Region $kabupaten
 * @property-read Region $kecamatan
 * @property-read Region $desa
 * @property-read Commodity $commodity
 */
class DpiReport extends Model
{
    use SyncsMeasurementUnitLink;

    protected function measurementUnitRawColumn(): string
    {
        return 'area_unit';
    }

    public const VERIFICATION_PENDING = 'belum_diverifikasi';

    public const VERIFICATION_VERIFIED = 'terverifikasi';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'plant_age' => 'integer',
            'planting_area' => 'decimal:2',
            'previous_state' => 'array',
            'remaining_state' => 'array',
            'added_state' => 'array',
            'current_state' => 'array',
            'mitigation_methods' => 'array',
            'photo_paths' => 'array',
            'validated_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function activityDocumentations(): HasMany
    {
        return $this->hasMany(ActivityDocumentation::class, 'dpi_report_id');
    }

    public function kabupaten(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'kabupaten_id');
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'kecamatan_id');
    }

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'desa_id');
    }

    public function commodity(): BelongsTo
    {
        return $this->belongsTo(Commodity::class);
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

        return $query->where('reported_by', $user->id);
    }

    public function scopeForVerificationQueue(Builder $query, User $user, bool $canViewAll = false): Builder
    {
        if ($canViewAll || app(\App\Support\Authorization\AuthorizationService::class)->isSuperAdmin($user)) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($user): void {
            if ($user->kabupaten) {
                $builder->whereHas('kabupaten', fn (Builder $q) => $q->where('name', $user->kabupaten));
            }
            if ($user->kecamatan) {
                $builder->whereHas('kecamatan', fn (Builder $q) => $q->where('name', $user->kecamatan));
            }
        });
    }
}
