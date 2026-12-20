<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['opt_attack_reports', 'dpi_reports'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('verification_status', 20)
                    ->default('belum_diverifikasi')
                    ->change();
                $table->timestamp('validated_at')->nullable()->change();
                $table->foreignId('verified_by')
                    ->nullable()
                    ->after('validated_at')
                    ->constrained('users')
                    ->nullOnDelete();
            });

            DB::table($tableName)
                ->where('verification_status', 'valid')
                ->update(['verification_status' => 'terverifikasi']);
        }
    }

    public function down(): void
    {
        foreach (['opt_attack_reports', 'dpi_reports'] as $tableName) {
            DB::table($tableName)
                ->whereNull('validated_at')
                ->update(['validated_at' => DB::raw('updated_at')]);
            DB::table($tableName)
                ->where('verification_status', 'terverifikasi')
                ->update(['verification_status' => 'valid']);

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['verified_by']);
                $table->dropColumn('verified_by');
                $table->string('verification_status', 20)->default('valid')->change();
                $table->timestamp('validated_at')->nullable(false)->change();
            });
        }
    }
};
