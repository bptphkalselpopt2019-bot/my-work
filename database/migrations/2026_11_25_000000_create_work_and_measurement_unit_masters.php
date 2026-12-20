<?php

use App\Models\MeasurementUnit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_units', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 150)->unique();
            $table->string('short_name', 50)->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('work_units')->restrictOnDelete();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('measurement_units', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 150)->unique();
            $table->string('symbol', 20)->nullable();
            $table->string('dimension', 20)->default(MeasurementUnit::DIMENSION_LAINNYA);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $this->seedMeasurementUnits();
    }

    public function down(): void
    {
        Schema::dropIfExists('measurement_units');
        Schema::dropIfExists('work_units');
    }

    /**
     * Isi master dari satuan yang sudah dipakai data lama. Kolom `unit` pada
     * tabel transaksi sengaja tidak diubah supaya data historis tetap utuh.
     */
    private function seedMeasurementUnits(): void
    {
        $legacy = collect();

        if (Schema::hasTable('pesticides')) {
            $legacy = $legacy->concat(DB::table('pesticides')->distinct()->pluck('unit'));
        }
        if (Schema::hasTable('iso_test_parameters')) {
            $legacy = $legacy->concat(DB::table('iso_test_parameters')->distinct()->pluck('unit'));
        }
        // brigade_asset_units.unit_code is an inventory serial
        // ({inventory_code}-U0001), not a unit of measure. Including it here
        // used to create phantom measurement masters.

        $seenNames = [];
        $usedCodes = [];

        foreach ($legacy as $unit) {
            $name = trim((string) $unit);
            $key = mb_strtolower($name);

            if ($name === '' || isset($seenNames[$key])) {
                continue;
            }
            $seenNames[$key] = true;

            $code = $this->uniqueCode($name, $usedCodes);
            $usedCodes[] = $code;

            MeasurementUnit::create([
                'code' => $code,
                'name' => $name,
                'symbol' => null,
                'dimension' => MeasurementUnit::legacyDimension($name),
                'is_active' => true,
            ]);
        }
    }

    /** @param  array<int, string>  $usedCodes */
    private function uniqueCode(string $name, array &$usedCodes): string
    {
        $base = mb_strtoupper(trim(preg_replace('/[^A-Za-z0-9]+/', '_', $name) ?? ''));
        $base = trim($base, '_');
        $base = mb_substr($base !== '' ? $base : 'UNIT', 0, 18);

        $code = $base;
        $suffix = 2;

        while (in_array($code, $usedCodes, true)) {
            $code = mb_substr($base, 0, 15).'_'.$suffix;
            $suffix++;
        }

        return $code;
    }
};
