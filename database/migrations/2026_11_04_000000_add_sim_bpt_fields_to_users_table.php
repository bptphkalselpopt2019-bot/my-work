<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('petugas')->after('email');
            $table->string('nip')->nullable()->after('role');
            $table->string('phone')->nullable()->after('nip');
            $table->string('kabupaten')->nullable()->after('phone');
            $table->string('kecamatan')->nullable()->after('kabupaten');
            $table->string('desa')->nullable()->after('kecamatan');
            $table->string('kelompok_tani')->nullable()->after('desa');
            $table->boolean('is_active')->default(true)->after('kelompok_tani');
            $table->boolean('must_change_password')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role', 'nip', 'phone', 'kabupaten', 'kecamatan',
                'desa', 'kelompok_tani', 'is_active', 'must_change_password',
            ]);
        });
    }
};
