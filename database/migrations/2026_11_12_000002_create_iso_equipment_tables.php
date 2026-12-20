<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso_equipment', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('name');
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('serial_number')->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('location')->nullable();
            $table->date('acquired_on')->nullable();
            $table->date('last_calibrated_on')->nullable();
            $table->date('next_calibration_on')->nullable()->index();
            $table->string('status', 30)->default('aktif')->index();
            $table->string('condition', 30)->nullable();
            $table->foreignId('responsible_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('iso_equipment_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_equipment_id')->constrained('iso_equipment')->cascadeOnDelete();
            $table->string('type', 30)->index();
            $table->date('performed_on')->index();
            $table->foreignId('performed_by_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->string('performed_by_name')->nullable();
            $table->text('description');
            $table->text('result')->nullable();
            $table->date('next_due_on')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso_equipment_histories');
        Schema::dropIfExists('iso_equipment');
    }
};
