<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $name
 * @property string|null $employee_number
 * @property string|null $email
 * @property string $position
 * @property string|null $responsibilities
 * @property bool $is_active
 * @property Carbon|null $joined_on
 * @property-read string $position_label
 * @property-read User|null $user
 * @property-read Collection<int, IsoPersonnelTraining> $trainings
 * @property-read Collection<int, IsoEquipment> $equipment
 */
class IsoPersonnel extends Model
{
    protected $table = 'iso_personnel';

    public const POSITIONS = [
        'kepala_balai' => 'Kepala Balai',
        'penanggung_jawab_teknis' => 'Penanggung Jawab Teknis',
        'penanggung_jawab_administrasi' => 'Penanggung Jawab Administrasi',
        'penanggung_jawab_mutu' => 'Penanggung Jawab Mutu',
        'deputi_penanggung_jawab_administrasi' => 'Deputi Penanggung Jawab Administrasi',
        'deputi_penanggung_jawab_mutu' => 'Deputi Penanggung Jawab Mutu',
        'kepala_laboratorium' => 'Kepala Laboratorium',
        'koordinator_teknis' => 'Koordinator Teknis',
        'koordinator_mutu' => 'Koordinator Mutu',
        'koordinator_administrasi' => 'Koordinator Administrasi',
        'analis' => 'Analis',
        'quality_control' => 'Quality Control',
        'infodok' => 'Infodok',
        'pelayanan_konsumen' => 'Pelayanan Konsumen',
        'pelaksana_sarpras_logistik' => 'Pelaksana Sarpras dan Logistik',
        'tata_usaha_pengembangan_sdm' => 'Tata Usaha dan Pengembangan SDM',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'joined_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<IsoPersonnelTraining, $this> */
    public function trainings(): HasMany
    {
        return $this->hasMany(IsoPersonnelTraining::class)->latest('started_on')->latest('id');
    }

    /** @return HasMany<IsoEquipment, $this> */
    public function equipment(): HasMany
    {
        return $this->hasMany(IsoEquipment::class, 'responsible_personnel_id');
    }

    public function getPositionLabelAttribute(): string
    {
        return self::POSITIONS[$this->position] ?? $this->position;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeWithPosition($query, string $position)
    {
        return $query->where('position', $position);
    }
}
