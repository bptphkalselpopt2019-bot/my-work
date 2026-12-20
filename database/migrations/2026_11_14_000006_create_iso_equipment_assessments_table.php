<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('iso_equipment', function (Blueprint $table) {
            $table->date('last_interim_check_on')->nullable();
            $table->date('next_interim_check_on')->nullable()->index();
            $table->string('suitability_status', 30)->default('belum_dievaluasi')->index();
            $table->timestamp('suitability_evaluated_at')->nullable();
        });

        Schema::create('iso_equipment_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_equipment_id')->constrained('iso_equipment')->cascadeOnDelete();
            $table->string('type', 30)->index();
            $table->date('performed_on')->index();
            $table->string('provider')->nullable();
            $table->string('certificate_number', 120)->nullable();
            $table->string('certificate_path')->nullable();
            $table->string('certificate_original_name')->nullable();
            $table->text('result');
            $table->text('acceptance_criteria');
            $table->string('evaluation', 30)->index();
            $table->text('evaluation_notes');
            $table->date('next_due_on');
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('evaluated_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['iso_equipment_id', 'type', 'performed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso_equipment_assessments');

        Schema::table('iso_equipment', function (Blueprint $table) {
            $table->dropColumn([
                'last_interim_check_on',
                'next_interim_check_on',
                'suitability_status',
                'suitability_evaluated_at',
            ]);
        });
    }
};
