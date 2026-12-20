<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commodities', function (Blueprint $table) {
            $table->string('sub_category')->nullable()->after('group_name');
            $table->decimal('population_per_ha', 14, 2)->nullable()->after('sub_category');
            $table->string('image_path')->nullable()->after('description');

            $table->index(['group_name', 'sub_category']);
        });
    }

    public function down(): void
    {
        Schema::table('commodities', function (Blueprint $table) {
            $table->dropIndex(['group_name', 'sub_category']);
            $table->dropColumn(['sub_category', 'population_per_ha', 'image_path']);
        });
    }
};
