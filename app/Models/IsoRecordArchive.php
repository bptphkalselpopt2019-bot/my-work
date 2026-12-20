<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $iso_test_request_id
 * @property int|null $iso_test_record_id
 * @property string $record_type
 * @property string $file_path
 * @property string $original_name
 * @property int $version
 */
class IsoRecordArchive extends Model
{
    public const TYPE_WORKSHEET = 'lembar_kerja';

    public const TYPE_LHU = 'lhu';

    public const TYPE_RECEIPT = 'tanda_terima';

    public const TYPE_SIGNED_FORM = 'formulir_bertanda_tangan';

    public const TYPE_HANDOVER_PROOF = 'bukti_penyerahan';

    public const TYPE_APPROVAL = 'pengesahan_lhu';

    public const TYPES = [
        self::TYPE_SIGNED_FORM => 'Formulir Permohonan Bertanda Tangan',
        self::TYPE_WORKSHEET => 'Lembar Kerja Analis',
        self::TYPE_LHU => 'Laporan Hasil Uji',
        self::TYPE_APPROVAL => 'Lembar Pengesahan LHU',
        self::TYPE_RECEIPT => 'Tanda Terima LHU',
        self::TYPE_HANDOVER_PROOF => 'Bukti Penyerahan',
    ];

    protected $guarded = [];

    protected $casts = [
        'file_size' => 'integer',
        'version' => 'integer',
    ];

    /** @return BelongsTo<IsoTestRequest, $this> */
    public function testRequest(): BelongsTo
    {
        return $this->belongsTo(IsoTestRequest::class, 'iso_test_request_id');
    }

    /** @return BelongsTo<IsoTestRecord, $this> */
    public function testRecord(): BelongsTo
    {
        return $this->belongsTo(IsoTestRecord::class, 'iso_test_record_id');
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->record_type] ?? $this->record_type;
    }
}
