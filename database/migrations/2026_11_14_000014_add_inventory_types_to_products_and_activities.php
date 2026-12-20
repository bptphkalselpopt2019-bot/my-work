<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesticides', function (Blueprint $table) {
            $table->string('inventory_type', 30)->default('pestisida')->after('code');
            $table->index('inventory_type');
        });

        Schema::table('activity_documentations', function (Blueprint $table) {
            $table->foreignId('opt_target_id')->nullable()->after('commodity_id')->constrained('opt_targets')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('activity_documentations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('opt_target_id');
        });

        Schema::table('pesticides', function (Blueprint $table) {
            $table->dropIndex(['inventory_type']);
            $table->dropColumn('inventory_type');
        });
    }
};
