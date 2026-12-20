<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso_test_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('name');
            $table->string('revision', 80)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('iso_reagents', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('name');
            $table->string('specification')->nullable();
            $table->string('manufacturer')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('iso_test_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_sample_id')->constrained('iso_samples')->cascadeOnDelete();
            $table->foreignId('iso_test_method_id')->constrained('iso_test_methods')->restrictOnDelete();
            $table->foreignId('analyst_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->date('tested_on')->nullable();
            $table->string('status', 30)->default('belum_dikerjakan')->index();
            $table->text('technical_notes')->nullable();
            $table->foreignId('verified_by_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();
            $table->foreignId('approved_by_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            $table->timestamps();

            $table->unique(['iso_sample_id', 'iso_test_method_id']);
            $table->index(['status', 'tested_on']);
        });

        Schema::create('iso_test_record_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_test_record_id')->constrained('iso_test_records')->cascadeOnDelete();
            $table->string('parameter_name');
            $table->text('result_value');
            $table->string('unit', 80)->nullable();
            $table->text('calculation')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['iso_test_record_id', 'sort_order']);
        });

        Schema::create('iso_test_record_reagents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_test_record_id')->constrained('iso_test_records')->cascadeOnDelete();
            $table->foreignId('iso_reagent_id')->constrained('iso_reagents')->restrictOnDelete();
            $table->boolean('used')->default(false);
            $table->string('lot_number', 120)->nullable();
            $table->decimal('quantity_used', 14, 4)->nullable();
            $table->string('unit', 80)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['iso_test_record_id', 'iso_reagent_id']);
        });

        Schema::create('iso_test_record_equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_test_record_id')->constrained('iso_test_records')->cascadeOnDelete();
            $table->foreignId('iso_equipment_id')->constrained('iso_equipment')->restrictOnDelete();
            $table->text('usage_notes')->nullable();
            $table->timestamps();

            $table->unique(['iso_test_record_id', 'iso_equipment_id']);
        });

        Schema::create('iso_test_record_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_test_record_id')->constrained('iso_test_records')->cascadeOnDelete();
            $table->string('action', 80);
            $table->text('description')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->timestamps();

            $table->index(['iso_test_record_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso_test_record_events');
        Schema::dropIfExists('iso_test_record_equipment');
        Schema::dropIfExists('iso_test_record_reagents');
        Schema::dropIfExists('iso_test_record_results');
        Schema::dropIfExists('iso_test_records');
        Schema::dropIfExists('iso_reagents');
        Schema::dropIfExists('iso_test_methods');
    }
};
