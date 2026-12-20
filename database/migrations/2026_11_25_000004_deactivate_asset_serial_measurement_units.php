<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 9.8E.4 E10 cleanup: deactivate phantom measurement masters that were seeded
 * from brigade_asset_units.unit_code inventory serials.
 *
 * Nothing is deleted. Rows that are still referenced by a link or by raw
 * historical text are left untouched. The source list itself is corrected in
 * 2026_11_25_000000_create_work_and_measurement_unit_masters.php.
 */
return new class extends Migration
{
    /** @var array<string, string> */
    private const RAW_TABLES = [
        'pesticides' => 'unit',
        'iso_test_parameters' => 'unit',
        'opt_attack_reports' => 'area_unit',
        'dpi_reports' => 'area_unit',
        'opt_area_records' => 'area_unit',
        'pesticide_batches' => 'unit',
        'procurement_details' => 'unit',
        'stock_transaction_details' => 'unit',
        'pesticide_request_details' => 'unit',
        'distribution_details' => 'unit',
        'iso_test_record_results' => 'unit',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('measurement_units')) {
            return;
        }

        DB::table('measurement_units')->orderBy('id')->chunkById(100, function ($units): void {
            foreach ($units as $unit) {
                if (! $this->looksLikeAssetSerial((string) $unit->code, (string) $unit->name)) {
                    continue;
                }

                if ($this->isReferenced((int) $unit->id, $unit)) {
                    continue;
                }

                DB::table('measurement_units')->where('id', $unit->id)->update([
                    'is_active' => false,
                ]);
            }
        });
    }

    public function down(): void
    {
        // Phantom rows are only deactivated, never removed, so no schema work
        // is required to restore referential integrity.
    }

    private function looksLikeAssetSerial(string $code, string $name): bool
    {
        return (bool) preg_match('/[-_]U\d{3,}$/i', $code)
            || (bool) preg_match('/[-_]U\d{3,}$/i', $name);
    }

    private function isReferenced(int $id, object $unit): bool
    {
        foreach (Schema::getAllTables() as $table) {
            $tableName = (string) $table->name;

            if (Schema::hasColumn($tableName, 'measurement_unit_id')
                && DB::table($tableName)->where('measurement_unit_id', $id)->exists()) {
                return true;
            }
        }

        $values = collect([$unit->code, $unit->name, $unit->symbol])
            ->filter(fn ($value): bool => filled($value))
            ->map(fn ($value): string => mb_strtolower(trim((string) $value)))
            ->unique()
            ->all();

        foreach (self::RAW_TABLES as $table => $column) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            if (DB::table($table)->whereIn(DB::raw('LOWER('.$column.')'), $values)->exists()) {
                return true;
            }
        }

        return false;
    }
};
