<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso_test_parameters', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('name');
            $table->string('unit', 80)->nullable();
            $table->string('method', 160)->nullable();
            $table->string('instruction_number', 80)->nullable();
            $table->string('work_form', 160)->nullable();
            $table->string('work_form_path')->nullable();
            $table->string('work_form_original_name')->nullable();
            $table->foreignId('default_analyst_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('iso_test_request_parameter', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_test_request_id')->constrained('iso_test_requests')->cascadeOnDelete();
            $table->foreignId('iso_test_parameter_id')->constrained('iso_test_parameters')->cascadeOnDelete();
            $table->foreignId('analyst_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->date('target_completion_on')->nullable();
            $table->timestamps();

            $table->unique(['iso_test_request_id', 'iso_test_parameter_id'], 'iso_request_parameter_unique');
            $table->index('iso_test_parameter_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso_test_request_parameter');
        Schema::dropIfExists('iso_test_parameters');
    }
};
