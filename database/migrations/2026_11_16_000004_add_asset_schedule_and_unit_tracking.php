<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brigade_assets', function (Blueprint $table) {
            $table->unsignedSmallInteger('maintenance_interval_months')->nullable();
            $table->boolean('tracks_units')->default(false);
        });

        Schema::create('brigade_asset_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brigade_asset_id')->constrained('brigade_assets')->restrictOnDelete();
            $table->string('unit_code', 120)->unique();
            $table->string('status', 30)->default('tersedia');
            $table->timestamps();

            $table->index(['brigade_asset_id', 'status']);
        });

        Schema::table('brigade_asset_loans', function (Blueprint $table) {
            $table->foreignId('brigade_asset_unit_id')
                ->nullable()
                ->constrained('brigade_asset_units')
                ->restrictOnDelete();
        });

        Schema::table('brigade_asset_events', function (Blueprint $table) {
            $table->foreignId('brigade_asset_unit_id')
                ->nullable()
                ->constrained('brigade_asset_units')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('brigade_asset_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('brigade_asset_unit_id');
        });

        Schema::table('brigade_asset_loans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('brigade_asset_unit_id');
        });

        Schema::dropIfExists('brigade_asset_units');

        Schema::table('brigade_assets', function (Blueprint $table) {
            $table->dropColumn(['maintenance_interval_months', 'tracks_units']);
        });
    }
};
