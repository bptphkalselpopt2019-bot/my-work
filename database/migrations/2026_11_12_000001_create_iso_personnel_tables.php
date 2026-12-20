<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso_personnel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('employee_number', 60)->nullable()->unique();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('position', 60)->index();
            $table->text('responsibilities')->nullable();
            $table->string('education')->nullable();
            $table->date('joined_on')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('iso_personnel_trainings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_personnel_id')->constrained('iso_personnel')->cascadeOnDelete();
            $table->string('title');
            $table->string('provider')->nullable();
            $table->date('started_on');
            $table->date('completed_on')->nullable();
            $table->string('certificate_number')->nullable();
            $table->string('certificate_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['iso_personnel_id', 'started_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso_personnel_trainings');
        Schema::dropIfExists('iso_personnel');
    }
};
