<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('label', 100)->nullable()->after('name');
            $table->boolean('is_system')->default(false)->after('description');
            $table->boolean('is_active')->default(true)->after('is_system');
            $table->unsignedSmallInteger('sort_order')->default(100)->after('is_active');
            $table->string('guard_name', 30)->default('web')->after('sort_order');
            $table->index('is_active');
        });

        DB::table('roles')->where('slug', 'admin')->update([
            'label' => 'Administrator',
            'is_system' => true,
            'is_active' => true,
            'sort_order' => 10,
            'guard_name' => 'web',
        ]);
        DB::table('roles')->where('slug', 'petugas')->update([
            'label' => 'Petugas',
            'is_system' => true,
            'is_active' => true,
            'sort_order' => 80,
            'guard_name' => 'web',
        ]);
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->dropColumn(['label', 'is_system', 'is_active', 'sort_order', 'guard_name']);
        });
    }
};
