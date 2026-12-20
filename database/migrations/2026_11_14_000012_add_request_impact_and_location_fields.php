<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesticide_requests', function (Blueprint $table) {
            $table->string('impact_type')->nullable()->after('date');
            $table->string('dpi_hazard_type')->nullable()->after('opt_target_id');
            $table->string('farmer_group', 150)->nullable()->after('user_id');
            $table->string('kabupaten', 100)->nullable()->after('farmer_group');
            $table->string('kecamatan', 100)->nullable()->after('kabupaten');
            $table->string('desa', 100)->nullable()->after('kecamatan');
        });
    }

    public function down(): void
    {
        Schema::table('pesticide_requests', function (Blueprint $table) {
            $table->dropColumn([
                'impact_type',
                'dpi_hazard_type',
                'farmer_group',
                'kabupaten',
                'kecamatan',
                'desa',
            ]);
        });
    }
};
