<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property string $level
 * @property string $name
 * @property bool $is_active
 */
class Region extends Model
{
    public const LEVEL_PROVINSI = 'provinsi';

    public const LEVEL_KABUPATEN = 'kabupaten';

    public const LEVEL_KECAMATAN = 'kecamatan';

    public const LEVEL_DESA = 'desa';

    public const LEVELS = [
        self::LEVEL_PROVINSI => 'Provinsi',
        self::LEVEL_KABUPATEN => 'Kabupaten/Kota',
        self::LEVEL_KECAMATAN => 'Kecamatan',
        self::LEVEL_DESA => 'Desa/Kelurahan',
    ];

    public const PARENT_LEVELS = [
        self::LEVEL_PROVINSI => null,
        self::LEVEL_KABUPATEN => self::LEVEL_PROVINSI,
        self::LEVEL_KECAMATAN => self::LEVEL_KABUPATEN,
        self::LEVEL_DESA => self::LEVEL_KECAMATAN,
    ];

    protected $guarded = [];

    protected $appends = ['level_label'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function getLevelLabelAttribute(): string
    {
        return self::LEVELS[$this->level] ?? ucfirst((string) $this->level);
    }

    public static function parentLevelFor(string $level): ?string
    {
        return self::PARENT_LEVELS[$level] ?? null;
    }

    public static function levelOrderSql(string $column = 'level'): string
    {
        return "CASE {$column} WHEN 'provinsi' THEN 1 WHEN 'kabupaten' THEN 2 WHEN 'kecamatan' THEN 3 ELSE 4 END";
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
