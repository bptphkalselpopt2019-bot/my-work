<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('iso_test_request_parameter', function (Blueprint $table) {
            $table->foreignId('iso_sample_id')
                ->nullable()
                ->after('iso_test_parameter_id')
                ->constrained('iso_samples')
                ->nullOnDelete();

            $table->dropUnique('iso_request_parameter_unique');
            $table->unique(
                ['iso_test_request_id', 'iso_sample_id', 'iso_test_parameter_id'],
                'iso_request_sample_parameter_unique',
            );
            $table->index('iso_sample_id');
        });
    }

    public function down(): void
    {
        Schema::table('iso_test_request_parameter', function (Blueprint $table) {
            $table->dropUnique('iso_request_sample_parameter_unique');
            $table->dropIndex(['iso_sample_id']);
            $table->dropColumn('iso_sample_id');

            $table->unique(
                ['iso_test_request_id', 'iso_test_parameter_id'],
                'iso_request_parameter_unique',
            );
        });
    }
};
