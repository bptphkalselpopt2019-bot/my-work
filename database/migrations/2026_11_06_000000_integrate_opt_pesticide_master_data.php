<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commodities', function (Blueprint $table) {
            $table->string('scientific_name')->nullable()->after('name');
            $table->string('group_name')->nullable()->after('scientific_name');
            $table->text('description')->nullable()->after('group_name');
            $table->boolean('is_active')->default(true)->after('description');

            $table->index('group_name');
            $table->index('is_active');
        });

        Schema::table('opt_targets', function (Blueprint $table) {
            $table->string('code')->nullable()->after('id');
            $table->text('plant_parts')->nullable()->after('type');

            $table->index('type');
            $table->index('is_active');
        });

        Schema::table('pesticides', function (Blueprint $table) {
            $table->string('registration_holder')->nullable()->after('registration_number');
            $table->string('origin_country')->nullable()->after('manufacturer');
            $table->date('registration_date')->nullable()->after('registration_holder');
            $table->date('registration_expiry_date')->nullable()->after('registration_date');
            $table->string('registration_status')->default('belum_diverifikasi')->after('registration_expiry_date');
            $table->text('reference_source')->nullable()->after('description');

            $table->index('registration_status');
            $table->index('registration_expiry_date');
        });

        Schema::create('active_ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('common_name')->nullable();
            $table->string('chemical_group')->nullable();
            $table->string('mechanism')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('chemical_group');
            $table->index('is_active');
        });

        Schema::create('pestisida_bahan_aktif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesticide_id')->constrained('pesticides')->cascadeOnDelete();
            $table->foreignId('active_ingredient_id')->constrained('active_ingredients')->restrictOnDelete();
            $table->string('concentration')->nullable();
            $table->string('concentration_unit')->nullable();
            $table->timestamps();

            $table->unique(['pesticide_id', 'active_ingredient_id'], 'pestisida_bahan_unik');
            $table->index('active_ingredient_id');
        });

        Schema::create('komoditas_opt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commodity_id')->constrained('commodities')->cascadeOnDelete();
            $table->foreignId('opt_target_id')->constrained('opt_targets')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['commodity_id', 'opt_target_id'], 'komoditas_opt_unik');
            $table->index('opt_target_id');
        });

        Schema::create('pestisida_opt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesticide_id')->constrained('pesticides')->cascadeOnDelete();
            $table->foreignId('opt_target_id')->constrained('opt_targets')->restrictOnDelete();
            $table->foreignId('commodity_id')->constrained('commodities')->restrictOnDelete();
            $table->string('dose')->nullable();
            $table->string('dose_unit')->nullable();
            $table->string('application_method')->nullable();
            $table->text('usage_notes')->nullable();
            $table->text('reference_source')->nullable();
            $table->string('verification_status')->default('belum_diverifikasi');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['pesticide_id', 'commodity_id', 'opt_target_id'], 'pestisida_opt_unik');
            $table->index(['opt_target_id', 'verification_status']);
            $table->index(['commodity_id', 'verification_status']);
            $table->index('verification_status');
        });

        $this->backfillCommodities();
        $this->backfillOptTargets();
        $this->backfillPesticides();
        $this->backfillActiveIngredients();
        $this->backfillKomoditasOpt();
        $this->backfillPestisidaOpt();
    }

    public function down(): void
    {
        Schema::dropIfExists('pestisida_opt');
        Schema::dropIfExists('komoditas_opt');
        Schema::dropIfExists('pestisida_bahan_aktif');
        Schema::dropIfExists('active_ingredients');

        Schema::table('pesticides', function (Blueprint $table) {
            $table->dropIndex(['registration_status']);
            $table->dropIndex(['registration_expiry_date']);
            $table->dropColumn([
                'registration_holder',
                'origin_country',
                'registration_date',
                'registration_expiry_date',
                'registration_status',
                'reference_source',
            ]);
        });

        Schema::table('opt_targets', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropIndex(['is_active']);
            $table->dropColumn(['code', 'plant_parts']);
        });

        Schema::table('commodities', function (Blueprint $table) {
            $table->dropIndex(['group_name']);
            $table->dropIndex(['is_active']);
            $table->dropColumn(['scientific_name', 'group_name', 'description', 'is_active']);
        });
    }

    private function backfillCommodities(): void
    {
        $groups = [
            'Padi' => ['Oryza sativa', 'Pangan'],
            'Jagung' => ['Zea mays', 'Pangan'],
            'Kedelai' => ['Glycine max', 'Pangan'],
            'Cabai' => ['Capsicum annuum', 'Hortikultura'],
            'Tomat' => ['Solanum lycopersicum', 'Hortikultura'],
            'Bawang Merah' => ['Allium cepa', 'Hortikultura'],
        ];

        foreach (DB::table('commodities')->orderBy('id')->get() as $commodity) {
            [$scientificName, $groupName] = $groups[$commodity->name] ?? [null, 'Hortikultura'];

            $code = $commodity->code;

            if (! $code) {
                $letters = preg_replace('/[^A-Za-z]/', '', $commodity->name) ?: 'KOM';
                $code = strtoupper(substr($letters, 0, 3));

                if (DB::table('commodities')->where('code', $code)->where('id', '!=', $commodity->id)->exists()) {
                    $code = strtoupper(substr($letters, 0, 3)).str_pad((string) $commodity->id, 2, '0', STR_PAD_LEFT);
                }
            }

            DB::table('commodities')->where('id', $commodity->id)->update([
                'code' => $code,
                'scientific_name' => $commodity->scientific_name ?? $scientificName,
                'group_name' => $commodity->group_name ?? $groupName,
                'is_active' => $commodity->is_active ?? true,
                'updated_at' => now(),
            ]);
        }
    }

    private function backfillOptTargets(): void
    {
        foreach (DB::table('opt_targets')->orderBy('id')->get() as $target) {
            DB::table('opt_targets')->where('id', $target->id)->update([
                'code' => $target->code ?: 'OPT-'.str_pad((string) $target->id, 3, '0', STR_PAD_LEFT),
                'updated_at' => now(),
            ]);
        }
    }

    private function backfillPesticides(): void
    {
        foreach (DB::table('pesticides')->orderBy('id')->get() as $pesticide) {
            DB::table('pesticides')->where('id', $pesticide->id)->update([
                'registration_status' => $pesticide->registration_number ? 'aktif' : 'belum_diverifikasi',
                'updated_at' => now(),
            ]);
        }
    }

    private function backfillActiveIngredients(): void
    {
        $now = now();

        foreach (DB::table('pesticide_active_ingredients')->orderBy('id')->get() as $row) {
            $name = trim((string) $row->name);

            if ($name === '') {
                continue;
            }

            $ingredientId = DB::table('active_ingredients')->where('name', $name)->value('id');

            if (! $ingredientId) {
                $ingredientId = DB::table('active_ingredients')->insertGetId([
                    'name' => $name,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            [$concentration, $unit] = $this->parseConcentration($row->concentration);

            DB::table('pestisida_bahan_aktif')->insertOrIgnore([
                'pesticide_id' => $row->pesticide_id,
                'active_ingredient_id' => $ingredientId,
                'concentration' => $concentration,
                'concentration_unit' => $unit,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function backfillKomoditasOpt(): void
    {
        $now = now();
        $commodityIds = DB::table('commodities')->pluck('id', 'name');

        foreach (DB::table('opt_targets')->orderBy('id')->get() as $target) {
            foreach ($this->split($target->commodities) as $commodityName) {
                $commodityId = $commodityIds[$commodityName] ?? null;

                if (! $commodityId) {
                    continue;
                }

                DB::table('komoditas_opt')->insertOrIgnore([
                    'commodity_id' => $commodityId,
                    'opt_target_id' => $target->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    private function backfillPestisidaOpt(): void
    {
        $now = now();
        $commodityIds = DB::table('commodities')->pluck('id', 'name');

        $links = DB::table('opt_target_pesticide')
            ->join('opt_targets', 'opt_targets.id', '=', 'opt_target_pesticide.opt_target_id')
            ->select('opt_target_pesticide.pesticide_id', 'opt_target_pesticide.opt_target_id', 'opt_targets.commodities')
            ->get();

        foreach ($links as $link) {
            foreach ($this->split($link->commodities) as $commodityName) {
                $commodityId = $commodityIds[$commodityName] ?? null;

                if (! $commodityId) {
                    continue;
                }

                DB::table('pestisida_opt')->insertOrIgnore([
                    'pesticide_id' => $link->pesticide_id,
                    'opt_target_id' => $link->opt_target_id,
                    'commodity_id' => $commodityId,
                    'verification_status' => 'belum_diverifikasi',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function parseConcentration(?string $value): array
    {
        $value = trim((string) $value);

        if ($value === '') {
            return [null, null];
        }

        if (preg_match('/^([0-9.,]+(?:\s*[xX]\s*10\^[0-9]+)?)\s*(.*)$/u', $value, $matches)) {
            $unit = trim($matches[2]);

            return [$matches[1], $unit !== '' ? $unit : null];
        }

        return [$value, null];
    }

    /**
     * @return array<int, string>
     */
    private function split(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        return collect(explode(',', $value))
            ->map(fn (string $part) => trim($part))
            ->filter()
            ->values()
            ->all();
    }
};
