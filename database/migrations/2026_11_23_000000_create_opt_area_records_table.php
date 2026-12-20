<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opt_area_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provinsi_id')->constrained('regions')->restrictOnDelete();
            $table->foreignId('kabupaten_id')->constrained('regions')->restrictOnDelete();
            $table->string('kode_kabupaten', 50)->nullable();
            $table->foreignId('kecamatan_id')->constrained('regions')->restrictOnDelete();
            $table->foreignId('desa_id')->constrained('regions')->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('period', 2);
            $table->string('category', 60);
            $table->foreignId('commodity_id')->constrained('commodities')->restrictOnDelete();
            $table->string('area_unit', 10);
            $table->foreignId('opt_target_id')->constrained('opt_targets')->restrictOnDelete();

            $table->decimal('lss_light', 14, 2)->nullable();
            $table->decimal('lss_medium', 14, 2)->nullable();
            $table->decimal('lss_heavy', 14, 2)->nullable();
            $table->decimal('lss_puso', 14, 2)->nullable();
            $table->decimal('controlled_area', 14, 2)->nullable();
            $table->decimal('harvested_area', 14, 2)->nullable();
            $table->decimal('lts_light', 14, 2)->nullable();
            $table->decimal('lts_medium', 14, 2)->nullable();
            $table->decimal('lts_heavy', 14, 2)->nullable();
            $table->decimal('lts_puso', 14, 2)->nullable();
            $table->decimal('lp_eradication', 14, 2)->nullable();
            $table->decimal('lp_chemical', 14, 2)->nullable();
            $table->decimal('lp_other', 14, 2)->nullable();
            $table->decimal('lp_biological', 14, 2)->nullable();
            $table->decimal('lks_light', 14, 2)->nullable();
            $table->decimal('lks_medium', 14, 2)->nullable();
            $table->decimal('lks_heavy', 14, 2)->nullable();
            $table->decimal('lks_puso', 14, 2)->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique([
                'provinsi_id',
                'kabupaten_id',
                'kecamatan_id',
                'desa_id',
                'year',
                'month',
                'period',
                'category',
                'commodity_id',
                'area_unit',
                'opt_target_id',
            ], 'opt_area_records_duplicate_key');
            $table->index(['year', 'month', 'period'], 'opt_area_records_period_index');
            $table->index(['category', 'commodity_id', 'opt_target_id'], 'opt_area_records_object_index');
            $table->index(['kabupaten_id', 'kecamatan_id', 'desa_id'], 'opt_area_records_region_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opt_area_records');
    }
};
