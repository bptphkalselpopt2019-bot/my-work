<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesticide_active_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesticide_id')->constrained('pesticides')->cascadeOnDelete();
            $table->string('name');
            $table->string('concentration')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['pesticide_id', 'position']);
            $table->index('name');
        });

        Schema::create('commodity_pesticide', function (Blueprint $table) {
            $table->foreignId('commodity_id')->constrained('commodities')->cascadeOnDelete();
            $table->foreignId('pesticide_id')->constrained('pesticides')->cascadeOnDelete();

            $table->primary(['commodity_id', 'pesticide_id']);
        });

        $now = now();

        // Pecah data bahan aktif tunggal lama menjadi baris-baris bahan aktif.
        foreach (DB::table('pesticides')->orderBy('id')->get() as $pesticide) {
            $names = $this->split($pesticide->active_ingredient);

            if ($names === []) {
                continue;
            }

            $concentrations = $this->split($pesticide->concentration);

            foreach ($names as $index => $name) {
                DB::table('pesticide_active_ingredients')->insert([
                    'pesticide_id' => $pesticide->id,
                    'name' => $name,
                    'concentration' => $concentrations[$index]
                        ?? (count($names) === 1 ? ($pesticide->concentration ?: null) : null),
                    'position' => $index,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Backfill sasaran komoditas dari teks komoditas pada OPT yang sudah terhubung.
        $commodityIds = DB::table('commodities')->pluck('id', 'name');

        $links = DB::table('opt_target_pesticide')
            ->join('opt_targets', 'opt_targets.id', '=', 'opt_target_pesticide.opt_target_id')
            ->select('opt_target_pesticide.pesticide_id', 'opt_targets.commodities')
            ->get();

        foreach ($links as $link) {
            foreach ($this->split($link->commodities, ',') as $commodityName) {
                $commodityId = $commodityIds[$commodityName] ?? null;

                if (! $commodityId) {
                    continue;
                }

                DB::table('commodity_pesticide')->insertOrIgnore([
                    'commodity_id' => $commodityId,
                    'pesticide_id' => $link->pesticide_id,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('commodity_pesticide');
        Schema::dropIfExists('pesticide_active_ingredients');
    }

    /**
     * @return array<int, string>
     */
    private function split(?string $value, string $separator = '+'): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        $parts = $separator === ','
            ? explode(',', $value)
            : preg_split('/\s*\+\s*/', $value);

        return array_values(array_filter(array_map('trim', $parts ?: [])));
    }
};
