<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_documentations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('activity_type', 100);
            $table->date('activity_date');
            $table->string('activity_name', 180);
            $table->string('incident_category', 20);
            $table->string('incident_name', 160)->nullable();
            $table->foreignId('commodity_id')->nullable()->constrained()->nullOnDelete();
            $table->string('officer', 150)->nullable();
            $table->unsignedSmallInteger('participants')->nullable();
            $table->foreignId('kabupaten_id')->constrained('regions')->restrictOnDelete();
            $table->foreignId('kecamatan_id')->constrained('regions')->restrictOnDelete();
            $table->foreignId('desa_id')->nullable()->constrained('regions')->nullOnDelete();
            $table->string('farmer_group', 150)->nullable();
            $table->decimal('affected_area', 12, 2)->nullable();
            $table->decimal('handled_area', 12, 2)->nullable();
            $table->string('location_detail', 255)->nullable();
            $table->json('methods')->nullable();
            $table->text('activity_description')->nullable();
            $table->text('follow_up')->nullable();
            $table->foreignId('distribution_id')->nullable()->constrained('distributions')->nullOnDelete();
            $table->foreignId('opt_report_id')->nullable()->constrained('opt_attack_reports')->nullOnDelete();
            $table->foreignId('dpi_report_id')->nullable()->constrained('dpi_reports')->nullOnDelete();
            $table->json('attachments')->nullable();
            $table->string('status', 30)->default('tercatat');
            $table->timestamps();

            $table->index(['activity_date', 'incident_category']);
            $table->index(['kabupaten_id', 'kecamatan_id', 'desa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_documentations');
    }
};
