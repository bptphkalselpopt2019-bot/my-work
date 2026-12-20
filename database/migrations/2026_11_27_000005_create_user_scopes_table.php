<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_scopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('scope_type', 20)->index();
            $table->foreignId('region_id')->nullable()->constrained('regions')->restrictOnDelete();
            $table->foreignId('work_unit_id')->nullable()->constrained('work_units')->restrictOnDelete();
            $table->boolean('include_descendants')->default(true);
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'is_active']);
            $table->index(['scope_type', 'region_id']);
            $table->index(['region_id', 'is_active']);
            // Exact-duplicate uniqueness across nullable region/work_unit is enforced in app logic
            // for MySQL/SQLite compatibility during Phase 3A.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_scopes');
    }
};
