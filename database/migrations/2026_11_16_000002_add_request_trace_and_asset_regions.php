<?php

use App\Models\Distribution;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesticide_request_details', function (Blueprint $table) {
            $table->text('approval_reason')->nullable();
        });

        Schema::table('distribution_details', function (Blueprint $table) {
            $table->unsignedBigInteger('pesticide_request_detail_id')->nullable();
            $table->foreign('pesticide_request_detail_id', 'distribution_details_request_detail_fk')
                ->references('id')
                ->on('pesticide_request_details')
                ->nullOnDelete();
        });

        Schema::table('stock_transaction_details', function (Blueprint $table) {
            $table->unsignedBigInteger('distribution_detail_id')->nullable();
            $table->foreign('distribution_detail_id', 'stock_details_distribution_detail_fk')
                ->references('id')
                ->on('distribution_details')
                ->nullOnDelete();
        });

        Schema::table('brigade_assets', function (Blueprint $table) {
            $table->unsignedBigInteger('kabupaten_id')->nullable();
            $table->unsignedBigInteger('kecamatan_id')->nullable();
            $table->unsignedBigInteger('desa_id')->nullable();
            $table->foreign('kabupaten_id', 'brigade_assets_kabupaten_fk')->references('id')->on('regions')->nullOnDelete();
            $table->foreign('kecamatan_id', 'brigade_assets_kecamatan_fk')->references('id')->on('regions')->nullOnDelete();
            $table->foreign('desa_id', 'brigade_assets_desa_fk')->references('id')->on('regions')->nullOnDelete();
            $table->index(['kabupaten_id', 'kecamatan_id', 'desa_id'], 'brigade_assets_region_index');
        });

        DB::table('distribution_details')
            ->whereNull('pesticide_request_detail_id')
            ->whereRaw('EXISTS (
                SELECT 1
                FROM distributions
                INNER JOIN pesticide_request_details
                    ON pesticide_request_details.pesticide_request_id = distributions.pesticide_request_id
                WHERE distributions.id = distribution_details.distribution_id
                    AND pesticide_request_details.pesticide_id = distribution_details.pesticide_id
            )')
            ->whereRaw('(
                SELECT COUNT(*)
                FROM distributions
                INNER JOIN pesticide_request_details
                    ON pesticide_request_details.pesticide_request_id = distributions.pesticide_request_id
                WHERE distributions.id = distribution_details.distribution_id
                    AND pesticide_request_details.pesticide_id = distribution_details.pesticide_id
            ) = 1')
            ->update([
                'pesticide_request_detail_id' => DB::raw('(
                    SELECT pesticide_request_details.id
                    FROM pesticide_request_details
                    INNER JOIN distributions
                        ON distributions.pesticide_request_id = pesticide_request_details.pesticide_request_id
                    WHERE distributions.id = distribution_details.distribution_id
                        AND pesticide_request_details.pesticide_id = distribution_details.pesticide_id
                    LIMIT 1
                )'),
            ]);

        $distributionType = DB::getPdo()->quote(Distribution::class);
        DB::table('stock_transaction_details')
            ->whereNull('distribution_detail_id')
            ->whereRaw('EXISTS (
                SELECT 1
                FROM stock_transactions
                INNER JOIN distribution_details
                    ON distribution_details.distribution_id = stock_transactions.reference_id
                WHERE stock_transactions.id = stock_transaction_details.stock_transaction_id
                    AND stock_transactions.reference_type = '.$distributionType.'
                    AND distribution_details.pesticide_id = stock_transaction_details.pesticide_id
                    AND (
                        distribution_details.pesticide_batch_id = stock_transaction_details.batch_id
                        OR (distribution_details.pesticide_batch_id IS NULL AND stock_transaction_details.batch_id IS NULL)
                    )
                    AND distribution_details.quantity = stock_transaction_details.quantity
            )')
            ->whereRaw('(
                SELECT COUNT(*)
                FROM stock_transactions
                INNER JOIN distribution_details
                    ON distribution_details.distribution_id = stock_transactions.reference_id
                WHERE stock_transactions.id = stock_transaction_details.stock_transaction_id
                    AND stock_transactions.reference_type = '.$distributionType.'
                    AND distribution_details.pesticide_id = stock_transaction_details.pesticide_id
                    AND (
                        distribution_details.pesticide_batch_id = stock_transaction_details.batch_id
                        OR (distribution_details.pesticide_batch_id IS NULL AND stock_transaction_details.batch_id IS NULL)
                    )
                    AND distribution_details.quantity = stock_transaction_details.quantity
            ) = 1')
            ->update([
                'distribution_detail_id' => DB::raw('(
                    SELECT distribution_details.id
                    FROM distribution_details
                    INNER JOIN stock_transactions
                        ON stock_transactions.reference_id = distribution_details.distribution_id
                    WHERE stock_transactions.id = stock_transaction_details.stock_transaction_id
                        AND stock_transactions.reference_type = '.$distributionType.'
                        AND distribution_details.pesticide_id = stock_transaction_details.pesticide_id
                        AND (
                            distribution_details.pesticide_batch_id = stock_transaction_details.batch_id
                            OR (distribution_details.pesticide_batch_id IS NULL AND stock_transaction_details.batch_id IS NULL)
                        )
                        AND distribution_details.quantity = stock_transaction_details.quantity
                    ORDER BY distribution_details.id
                    LIMIT 1
                )'),
            ]);
    }

    public function down(): void
    {
        Schema::table('brigade_assets', function (Blueprint $table) {
            $table->dropIndex('brigade_assets_region_index');
            $table->dropForeign('brigade_assets_kabupaten_fk');
            $table->dropForeign('brigade_assets_kecamatan_fk');
            $table->dropForeign('brigade_assets_desa_fk');
            $table->dropColumn(['kabupaten_id', 'kecamatan_id', 'desa_id']);
        });

        Schema::table('stock_transaction_details', function (Blueprint $table) {
            $table->dropForeign('stock_details_distribution_detail_fk');
            $table->dropColumn('distribution_detail_id');
        });

        Schema::table('distribution_details', function (Blueprint $table) {
            $table->dropForeign('distribution_details_request_detail_fk');
            $table->dropColumn('pesticide_request_detail_id');
        });

        Schema::table('pesticide_request_details', function (Blueprint $table) {
            $table->dropColumn('approval_reason');
        });
    }
};
