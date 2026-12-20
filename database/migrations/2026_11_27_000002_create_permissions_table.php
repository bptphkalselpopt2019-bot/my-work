<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 150)->unique();
            $table->string('name', 150);
            $table->string('module', 50)->nullable()->index();
            $table->string('resource', 80)->nullable()->index();
            $table->string('action', 50)->nullable()->index();
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(true);
            $table->boolean('is_sensitive')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['module', 'resource', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
