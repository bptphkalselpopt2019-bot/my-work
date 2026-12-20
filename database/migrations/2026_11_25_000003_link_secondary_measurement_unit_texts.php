<?php

use App\Models\MeasurementUnit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 9.8E.4 E4/E7: extend the additive measurement-unit link to the remaining
 * transaction tables that store a raw unit string.
 *
 * Raw columns are never rewritten. Only explicitly recognised canonical
 * codes/names/symbols and aliases are backfilled; unknown historical text
 * stays untouched with a NULL link.
 */
return new class extends Migration
{
    /** @var array<string, string> */
    private const LINKED_TABLES = [
        'pesticide_batches' => 'unit',
        'procurement_details' => 'unit',
        'stock_transaction_details' => 'unit',
        'pesticide_request_details' => 'unit',
        'distribution_details' => 'unit',
        'opt_area_records' => 'area_unit',
        'iso_test_record_results' => 'unit',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('measurement_units')) {
            throw new RuntimeException('measurement_units must be migrated before the unit-link migration.');
        }

        $this->addReferenceColumns();
        $this->backfillReferences();
    }

    public function down(): void
    {
        // Links are additive. Master rows are intentionally retained; use the
        // verified backup for a full rollback.
        foreach (array_keys(self::LINKED_TABLES) as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'measurement_unit_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropForeign(['measurement_unit_id']);
                $blueprint->dropColumn('measurement_unit_id');
            });
        }
    }

    private function addReferenceColumns(): void
    {
        foreach (self::LINKED_TABLES as $table => $rawColumn) {
            if (! Schema::hasTable($table)
                || ! Schema::hasColumn($table, $rawColumn)
                || Schema::hasColumn($table, 'measurement_unit_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->foreignId('measurement_unit_id')
                    ->nullable()
                    ->constrained('measurement_units')
                    ->restrictOnDelete();
            });
        }
    }

    private function backfillReferences(): void
    {
        foreach (self::LINKED_TABLES as $table => $rawColumn) {
            if (! Schema::hasTable($table)
                || ! Schema::hasColumn($table, $rawColumn)
                || ! Schema::hasColumn($table, 'measurement_unit_id')) {
                continue;
            }

            $rows = DB::table($table)
                ->select('id', $rawColumn)
                ->whereNull('measurement_unit_id')
                ->whereNotNull($rawColumn)
                ->get();

            foreach ($rows as $row) {
                $unit = MeasurementUnit::resolve((string) $row->{$rawColumn});

                if ($unit === null) {
                    continue;
                }

                DB::table($table)->where('id', $row->id)->update([
                    'measurement_unit_id' => $unit->id,
                ]);
            }
        }
    }
};
