<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $commodity_id
 * @property string $number
 * @property Carbon $date
 * @property string $status
 * @property Carbon|null $last_processing_notification_at
 * @property-read Commodity|null $commodity
 */
class PesticideRequest extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'diajukan';

    public const STATUS_VERIFYING = 'dalam_verifikasi';

    public const STATUS_REVISION = 'perlu_perbaikan';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_PREPARING = 'penyiapan_barang';

    public const STATUS_REJECTED = 'ditolak';

    public const STATUS_PROCESSING = 'diproses';

    public const STATUS_COMPLETED = 'selesai';

    public const STATUS_CANCELLED = 'dibatalkan';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_SUBMITTED => 'Diajukan',
        self::STATUS_VERIFYING => 'Dalam Verifikasi',
        self::STATUS_REVISION => 'Perlu Perbaikan',
        self::STATUS_APPROVED => 'Disetujui',
        self::STATUS_PREPARING => 'Penyiapan Barang',
        self::STATUS_REJECTED => 'Ditolak',
        self::STATUS_PROCESSING => 'Penyerahan',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    protected $guarded = [];

    protected $appends = ['status_label'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'attack_area' => 'decimal:2',
            'control_area' => 'decimal:2',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'last_processing_notification_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function commodity(): BelongsTo
    {
        return $this->belongsTo(Commodity::class);
    }

    public function optTarget(): BelongsTo
    {
        return $this->belongsTo(OptTarget::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(PesticideRequestDetail::class);
    }

    public function distribution(): HasOne
    {
        return $this->hasOne(Distribution::class);
    }

    public function bast(): HasOne
    {
        return $this->hasOne(BastDocument::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    protected function getStatusLabelAttribute(): string
    {
        return $this->statusLabel();
    }

    public function canBeEditedBy(User $user): bool
    {
        return $user->id === $this->user_id
            && in_array($this->status, [self::STATUS_DRAFT, self::STATUS_REVISION], true);
    }

    public function scopeVisibleTo(Builder $query, User $user, bool $canViewAll = false, bool $canViewScope = false): Builder
    {
        if ($canViewAll || app(\App\Support\Authorization\AuthorizationService::class)->isSuperAdmin($user)) {
            return $query;
        }

        if ($canViewScope) {
            $scopeService = app(\App\Support\Authorization\ScopeService::class);
            $regionIds = $scopeService->effectiveRegionIds($user);
            if ($regionIds === ['*']) {
                return $query;
            }

            if ($scopeService->sbacEnabled() && $scopeService->sbacEnforce()) {
                return $scopeService->applyPesticideRequestScope($query, $user);
            }

            // SBAC not enforced: preserve legacy visibility.
            return $query->where('user_id', $user->id);
        }

        return $query->where('user_id', $user->id);
    }
}
