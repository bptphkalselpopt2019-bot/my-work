<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dpi_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('hazard_type', 20);
            $table->uuid('event_code');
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
            $table->json('previous_state');
            $table->json('remaining_state');
            $table->json('added_state');
            $table->json('current_state');
            $table->json('mitigation_methods')->nullable();
            $table->text('mitigation_notes')->nullable();
            $table->json('photo_paths')->nullable();
            $table->string('coordinates', 100)->nullable();
            $table->string('verification_status', 20)->default('valid');
            $table->timestamp('validated_at');
            $table->timestamps();

            $table->unique(['year', 'month', 'period', 'event_code'], 'dpi_reports_period_event_unique');
            $table->index(['hazard_type', 'year', 'month', 'period']);
            $table->index(['kabupaten_id', 'kecamatan_id', 'desa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dpi_reports');
    }
};
