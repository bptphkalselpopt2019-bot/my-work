<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso_quality_control_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_test_method_id')->constrained('iso_test_methods')->restrictOnDelete();
            $table->string('parameter_name', 255);
            $table->string('scope', 255);
            $table->string('control_type', 40)->index();
            $table->string('frequency', 120);
            $table->text('acceptance_criteria');
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['iso_test_method_id', 'parameter_name', 'is_active']);
        });

        Schema::create('iso_quality_control_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_quality_control_plan_id')->constrained('iso_quality_control_plans')->restrictOnDelete();
            $table->foreignId('iso_test_record_id')->nullable()->constrained('iso_test_records')->nullOnDelete();
            $table->string('control_type', 40)->index();
            $table->string('parameter_name', 255);
            $table->string('scope', 255);
            $table->date('performed_on')->index();
            $table->foreignId('analyst_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->foreignId('comparison_analyst_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->string('provider')->nullable();
            $table->text('result_value');
            $table->text('comparison_value')->nullable();
            $table->text('reference_value')->nullable();
            $table->string('unit', 80)->nullable();
            $table->decimal('z_score', 12, 4)->nullable();
            $table->text('acceptance_criteria');
            $table->text('analysis');
            $table->string('conformity_status', 30)->index();
            $table->text('follow_up')->nullable();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('evaluated_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['iso_quality_control_plan_id', 'performed_on']);
        });

        Schema::create('iso_quality_control_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_quality_control_record_id')->constrained('iso_quality_control_records')->cascadeOnDelete();
            $table->string('action', 50);
            $table->text('description')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['iso_quality_control_record_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso_quality_control_events');
        Schema::dropIfExists('iso_quality_control_records');
        Schema::dropIfExists('iso_quality_control_plans');
    }
};
