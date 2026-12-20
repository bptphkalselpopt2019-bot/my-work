<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Enforce the business codes that are already unique in every existing row.
     * No column is made NOT NULL and no historical value is rewritten, so the
     * pending decision about the official code format is not anticipated here.
     */
    public function up(): void
    {
        if (Schema::hasTable('commodities')
            && Schema::hasColumn('commodities', 'code')
            && ! Schema::hasIndex('commodities', ['code'], 'unique')) {
            Schema::table('commodities', function (Blueprint $table): void {
                $table->unique('code', 'commodities_code_unique');
            });
        }

        if (Schema::hasTable('opt_targets')
            && Schema::hasColumn('opt_targets', 'code')
            && ! Schema::hasIndex('opt_targets', ['code'], 'unique')) {
            Schema::table('opt_targets', function (Blueprint $table): void {
                $table->unique('code', 'opt_targets_code_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('commodities', 'commodities_code_unique', 'unique')) {
            Schema::table('commodities', function (Blueprint $table): void {
                $table->dropUnique('commodities_code_unique');
            });
        }

        if (Schema::hasIndex('opt_targets', 'opt_targets_code_unique', 'unique')) {
            Schema::table('opt_targets', function (Blueprint $table): void {
                $table->dropUnique('opt_targets_code_unique');
            });
        }
    }
};
