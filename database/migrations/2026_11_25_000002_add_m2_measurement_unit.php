<?php

use App\Models\MeasurementUnit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 9.8E.4 E4: add the second official area unit to the canonical catalogue.
 *
 * `Ha` and `m²` are both documented area units, so M2 is a real master row,
 * not a guess. The migration is idempotent and never deletes historical data:
 * a legacy row that already carries the canonical name/symbol is converted
 * in place and its references are retained.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('measurement_units')) {
            throw new RuntimeException('measurement_units must be migrated before the M2 migration.');
        }

        $attributes = [
            'code' => 'M2',
            'name' => 'Meter persegi',
            'symbol' => 'm²',
            'dimension' => MeasurementUnit::DIMENSION_LUAS,
            'is_active' => true,
        ];

        $existing = DB::table('measurement_units')->where('code', 'M2')->first();

        if ($existing !== null) {
            DB::table('measurement_units')->where('id', $existing->id)->update($attributes);

            return;
        }

        $clashes = DB::table('measurement_units')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($attributes['name'])])
            ->orWhereRaw('LOWER(symbol) = ?', [mb_strtolower($attributes['symbol'])])
            ->orderBy('id')
            ->get();

        $target = $clashes->first();

        if ($target === null) {
            DB::table('measurement_units')->insert($attributes + [
                'description' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return;
        }

        // Convert the legacy row in place so any existing links keep working.
        DB::table('measurement_units')->where('id', $target->id)->update($attributes);

        foreach ($clashes->skip(1) as $duplicate) {
            DB::table('measurement_units')->where('id', $duplicate->id)->update([
                'name' => 'Meter persegi (legacy #'.$duplicate->id.')',
                'symbol' => null,
                'is_active' => false,
            ]);
        }
    }

    public function down(): void
    {
        // The canonical row is retained: links may point to it and deleting a
        // master would destroy referential integrity. Use the verified backup
        // for a full rollback.
    }
};
