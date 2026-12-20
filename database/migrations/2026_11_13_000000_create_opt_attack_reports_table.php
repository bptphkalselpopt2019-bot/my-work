<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opt_attack_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('period', 2);
            $table->foreignId('kabupaten_id')->constrained('regions')->restrictOnDelete();
            $table->foreignId('kecamatan_id')->constrained('regions')->restrictOnDelete();
            $table->foreignId('desa_id')->constrained('regions')->restrictOnDelete();
            $table->foreignId('commodity_id')->constrained()->restrictOnDelete();
            $table->string('variety', 160)->default('');
            $table->unsignedSmallInteger('plant_age')->nullable();
            $table->decimal('planting_area', 12, 2);
            $table->string('area_unit', 10)->default('Ha');
            $table->foreignId('opt_target_id')->constrained()->restrictOnDelete();

            $table->decimal('prior_light_area', 12, 2)->default(0);
            $table->decimal('prior_medium_area', 12, 2)->default(0);
            $table->decimal('prior_heavy_area', 12, 2)->default(0);
            $table->decimal('prior_puso_area', 12, 2)->default(0);

            $table->decimal('remaining_light_area', 12, 2)->default(0);
            $table->decimal('remaining_medium_area', 12, 2)->default(0);
            $table->decimal('remaining_heavy_area', 12, 2)->default(0);
            $table->decimal('remaining_puso_area', 12, 2)->default(0);
            $table->decimal('controlled_area', 12, 2)->default(0);
            $table->decimal('harvested_area', 12, 2)->default(0);

            $table->decimal('added_light_area', 12, 2)->default(0);
            $table->decimal('added_medium_area', 12, 2)->default(0);
            $table->decimal('added_heavy_area', 12, 2)->default(0);
            $table->decimal('added_puso_area', 12, 2)->default(0);

            $table->decimal('current_light_area', 12, 2)->default(0);
            $table->decimal('current_medium_area', 12, 2)->default(0);
            $table->decimal('current_heavy_area', 12, 2)->default(0);
            $table->decimal('current_puso_area', 12, 2)->default(0);

            $table->decimal('control_synthetic_area', 12, 2)->default(0);
            $table->decimal('control_biological_area', 12, 2)->default(0);
            $table->decimal('control_other_area', 12, 2)->default(0);
            $table->decimal('control_eradication_area', 12, 2)->default(0);
            $table->json('photo_paths')->nullable();
            $table->string('coordinates', 100)->nullable();
            $table->string('verification_status', 20)->default('valid');
            $table->timestamp('validated_at');
            $table->timestamps();

            $table->unique(
                ['year', 'month', 'period', 'desa_id', 'commodity_id', 'opt_target_id', 'variety'],
                'opt_reports_period_object_unique',
            );
            $table->index(['year', 'month', 'period']);
            $table->index(['kabupaten_id', 'kecamatan_id', 'desa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opt_attack_reports');
    }
};
