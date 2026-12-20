<?php

namespace App\Support\Concerns;

use App\Models\MeasurementUnit;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the additive `measurement_unit_id` link in sync with the raw unit
 * text that remains the historical source of truth.
 *
 * The trait is deliberately silent for unrecognised text: no master row is
 * created and no historical string is rewritten.
 */
trait SyncsMeasurementUnitLink
{
    protected function measurementUnitRawColumn(): string
    {
        return 'unit';
    }

    public static function bootSyncsMeasurementUnitLink(): void
    {
        static::creating(function (self $model): void {
            $model->syncMeasurementUnitLink(false);
        });

        static::created(function (self $model): void {
            // Handles database defaults such as pesticides.unit = 'Liter'
            // which are not present in the model during the creating event.
            $model->syncMeasurementUnitLink(true);
        });

        static::updating(function (self $model): void {
            $model->syncMeasurementUnitLink(false);
        });
    }

    public function measurementUnit(): BelongsTo
    {
        return $this->belongsTo(MeasurementUnit::class);
    }

    private function syncMeasurementUnitLink(bool $afterCreate): void
    {
        $rawColumn = $this->measurementUnitRawColumn();
        $hadLinkAttribute = array_key_exists('measurement_unit_id', $this->getAttributes());
        $explicitLinkId = $this->getAttribute('measurement_unit_id');

        $materialized = $afterCreate && ! $hadLinkAttribute;

        if ($materialized) {
            // A freshly created row may omit the additive column entirely.
            // Materialise the null attribute so the resolver can fill it.
            $this->setAttribute('measurement_unit_id', null);
        }

        if (! $afterCreate && ! $hadLinkAttribute) {
            return;
        }

        if ($afterCreate && $hadLinkAttribute && $explicitLinkId !== null) {
            // An explicit canonical id was already persisted.
            return;
        }

        if (! $materialized && $this->isDirty('measurement_unit_id')) {
            // An explicitly supplied canonical id wins over raw text.
            return;
        }

        if (! $afterCreate && ! $this->isDirty($rawColumn)) {
            return;
        }

        $raw = (string) ($this->getAttributes()[$rawColumn] ?? '');

        if ($afterCreate && $raw === '') {
            $raw = (string) (DB::table($this->getTable())
                ->where($this->getKeyName(), $this->getKey())
                ->value($rawColumn) ?? '');
        }

        $this->setAttribute('measurement_unit_id', ($raw !== '' ? MeasurementUnit::resolve($raw) : null)?->id);

        if ($afterCreate && $this->isDirty('measurement_unit_id')) {
            $this->saveQuietly();
        }
    }
}
