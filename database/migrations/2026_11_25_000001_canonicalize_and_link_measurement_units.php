<?php

use App\Models\MeasurementUnit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Additive 9.8E.3 reference migration.
 *
 * The preceding migration seeds measurement units from raw legacy strings and
 * generates codes such as LITER/KG/CFU_G. The canonical seeder uses L/KG/HA.
 * Without a reconciliation step, running the seeder would try to insert a
 * second row named "Liter" and violate the unique name constraint.
 *
 * This migration:
 *  1. reconciles the legacy-seeded rows with the canonical seeder identity;
 *  2. adds nullable measurement_unit_id columns to the four tables that
 *     actually contain historical unit strings in this snapshot;
 *  3. backfills those columns from the raw historical values.
 *
 * Raw columns are never rewritten or removed. The migration is idempotent.
 */
return new class extends Migration
{
    /** @var array<int, array{code: string, name: string, symbol: ?string, dimension: string}> */
    private const CANONICAL = [
        [
            'code' => 'L',
            'name' => 'Liter',
            'symbol' => 'L',
            'dimension' => MeasurementUnit::DIMENSION_VOLUME,
        ],
        [
            'code' => 'KG',
            'name' => 'Kilogram',
            'symbol' => 'kg',
            'dimension' => MeasurementUnit::DIMENSION_MASSA,
        ],
        [
            'code' => 'HA',
            'name' => 'Hektar',
            'symbol' => 'ha',
            'dimension' => MeasurementUnit::DIMENSION_LUAS,
        ],
        [
            'code' => 'CFU_G',
            'name' => 'CFU/g',
            'symbol' => null,
            'dimension' => MeasurementUnit::DIMENSION_LAINNYA,
        ],
    ];

    /** @var array<string, string> */
    private const LEGACY_TO_CODE = [
        'liter' => 'L',
        'l' => 'L',
        'kg' => 'KG',
        'kilogram' => 'KG',
        'ha' => 'HA',
        'hektar' => 'HA',
        'cfu/g' => 'CFU_G',
    ];

    /** @var array<string, string> */
    private const LINKED_TABLES = [
        'pesticides' => 'unit',
        'iso_test_parameters' => 'unit',
        'opt_attack_reports' => 'area_unit',
        'dpi_reports' => 'area_unit',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('measurement_units')) {
            throw new RuntimeException('measurement_units must be migrated before 9.8E.3 reference migration.');
        }

        $this->reconcileLegacyRow('LITER', 'L');
        $this->renameCanonicalRow('KG', 'Kilogram', 'kg', MeasurementUnit::DIMENSION_MASSA);
        $this->renameCanonicalRow('CFU_G', 'CFU/g', null, MeasurementUnit::DIMENSION_LAINNYA);
        // The full canonical set is seeded by MeasurementUnitSeeder (via
        // DatabaseSeeder), not by this migration. Backfill only creates a
        // canonical row when a historical value actually needs it, so a
        // fresh/empty database gains no phantom master records.
        $this->addReferenceColumns();
        $this->backfillReferences();
    }

    public function down(): void
    {
        // Reference rows are retained: deleting them could break historical
        // links. Full rollback is performed by restoring the verified backup.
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

    private function reconcileLegacyRow(string $legacyCode, string $canonicalCode): void
    {
        $legacy = DB::table('measurement_units')->where('code', $legacyCode)->first();
        if ($legacy === null) {
            return;
        }

        $canonical = DB::table('measurement_units')->where('code', $canonicalCode)->first();
        if ($canonical !== null && (int) $canonical->id !== (int) $legacy->id) {
            $this->repointReferences((int) $legacy->id, (int) $canonical->id);
            DB::table('measurement_units')->where('id', $legacy->id)->delete();

            return;
        }

        $target = collect(self::CANONICAL)->firstWhere('code', $canonicalCode);
        DB::table('measurement_units')->where('id', $legacy->id)->update([
            'code' => $canonicalCode,
            'name' => $target['name'],
            'symbol' => $target['symbol'],
            'dimension' => $target['dimension'],
        ]);
    }

    private function renameCanonicalRow(string $code, string $name, ?string $symbol, string $dimension): void
    {
        DB::table('measurement_units')->where('code', $code)->update([
            'name' => $name,
            'symbol' => $symbol,
            'dimension' => $dimension,
        ]);
    }

    /** @param  array<string, string>  $target */
    private function repointReferences(int $fromId, int $toId, array $target = self::LINKED_TABLES): void
    {
        foreach ($target as $table => $column) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'measurement_unit_id')) {
                continue;
            }
            DB::table($table)->where('measurement_unit_id', $fromId)->update(['measurement_unit_id' => $toId]);
        }
    }

    private function addReferenceColumns(): void
    {
        foreach (array_keys(self::LINKED_TABLES) as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'measurement_unit_id')) {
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
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'measurement_unit_id')) {
                continue;
            }

            $rows = DB::table($table)
                ->select('id', $rawColumn)
                ->whereNull('measurement_unit_id')
                ->whereNotNull($rawColumn)
                ->get();

            foreach ($rows as $row) {
                $key = mb_strtolower(trim((string) $row->{$rawColumn}));
                $code = self::LEGACY_TO_CODE[$key] ?? null;
                if ($code === null) {
                    continue;
                }

                $unit = DB::table('measurement_units')->where('code', $code)->first();
                if ($unit === null) {
                    $unit = $this->ensureUnitForCode($code);
                    if ($unit === null) {
                        continue;
                    }
                }

                DB::table($table)->where('id', $row->id)->update(['measurement_unit_id' => $unit->id]);
            }
        }
    }

    /**
     * Create a canonical unit only when historical data references it.
     * Seeder remains the source of the complete canonical catalogue.
     *
     * @return object{id: int}|null
     */
    private function ensureUnitForCode(string $code): ?object
    {
        $definition = collect(self::CANONICAL)->firstWhere('code', $code);
        if ($definition === null) {
            return null;
        }

        $existing = DB::table('measurement_units')->where('code', $code)->first();
        if ($existing !== null) {
            return $existing;
        }

        $clashingName = DB::table('measurement_units')->where('name', $definition['name'])->first();
        if ($clashingName !== null) {
            // A legacy row with the same canonical name but different code is
            // repointed rather than duplicated.
            DB::table('measurement_units')->where('id', $clashingName->id)->update(['code' => $code]);

            return (object) ['id' => $clashingName->id];
        }

        $id = DB::table('measurement_units')->insertGetId([
            'code' => $definition['code'],
            'name' => $definition['name'],
            'symbol' => $definition['symbol'],
            'dimension' => $definition['dimension'],
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (object) ['id' => $id];
    }
};
