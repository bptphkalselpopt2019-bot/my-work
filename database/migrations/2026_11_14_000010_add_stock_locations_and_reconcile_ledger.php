<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pesticide_batches', 'storage_location')) {
            Schema::table('pesticide_batches', function (Blueprint $table) {
                $table->string('storage_location', 150)->nullable()->after('unit');
            });
        }

        if (! Schema::hasColumn('pesticide_batches', 'last_expiry_notification_at')) {
            Schema::table('pesticide_batches', function (Blueprint $table) {
                $table->timestamp('last_expiry_notification_at')->nullable()->after('storage_location');
            });
        }

        if (! Schema::hasColumn('procurement_details', 'storage_location')) {
            Schema::table('procurement_details', function (Blueprint $table) {
                $table->string('storage_location', 150)->nullable()->after('unit');
            });
        }

        if (! Schema::hasColumn('pesticides', 'last_stock_notification_at')) {
            Schema::table('pesticides', function (Blueprint $table) {
                $table->timestamp('last_stock_notification_at')->nullable()->after('min_stock');
            });
        }

        DB::transaction(function () {
            $this->assignUnlinkedMovements();

            foreach (DB::table('pesticide_batches')->orderBy('id')->get() as $batch) {
                $storedBalance = round((float) $batch->quantity, 2);

                if ($storedBalance < 0) {
                    throw new RuntimeException("Batch {$batch->id} memiliki saldo tersimpan negatif dan perlu diperiksa sebelum migrasi ledger.");
                }

                $ledgerBalance = (float) DB::table('stock_transaction_details')
                    ->where('batch_id', $batch->id)
                    ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'in' THEN quantity WHEN direction = 'out' THEN -quantity ELSE 0 END), 0) as balance")
                    ->value('balance');
                $difference = round($storedBalance - $ledgerBalance, 2);

                if (abs($difference) < 0.01) {
                    continue;
                }

                $transactionId = DB::table('stock_transactions')->insertGetId([
                    'number' => 'OPEN-'.str_pad((string) $batch->id, 8, '0', STR_PAD_LEFT),
                    'type' => 'adjustment',
                    'date' => now()->toDateString(),
                    'reference_type' => 'stock_ledger_migration',
                    'reference_id' => $batch->id,
                    'notes' => 'Saldo pembukaan saat saldo batch dialihkan ke ledger transaksi.',
                    'total_quantity' => abs($difference),
                    'user_id' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('stock_transaction_details')->insert([
                    'stock_transaction_id' => $transactionId,
                    'pesticide_id' => $batch->pesticide_id,
                    'batch_id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                    'quantity' => abs($difference),
                    'unit' => $batch->unit,
                    'direction' => $difference > 0 ? 'in' : 'out',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::table('stock_transactions')
            ->where('reference_type', 'stock_ledger_migration')
            ->delete();

        if (Schema::hasColumn('procurement_details', 'storage_location')) {
            Schema::table('procurement_details', function (Blueprint $table) {
                $table->dropColumn('storage_location');
            });
        }

        $batchColumns = array_filter(['storage_location', 'last_expiry_notification_at'], fn ($column) => Schema::hasColumn('pesticide_batches', $column));
        if ($batchColumns !== []) {
            Schema::table('pesticide_batches', function (Blueprint $table) use ($batchColumns) {
                $table->dropColumn($batchColumns);
            });
        }

        if (Schema::hasColumn('pesticides', 'last_stock_notification_at')) {
            Schema::table('pesticides', function (Blueprint $table) {
                $table->dropColumn('last_stock_notification_at');
            });
        }
    }

    private function assignUnlinkedMovements(): void
    {
        $unlinked = DB::table('stock_transaction_details')
            ->whereNull('batch_id')
            ->orderBy('id')
            ->get();

        foreach ($unlinked as $movement) {
            $batch = DB::table('pesticide_batches')
                ->where('pesticide_id', $movement->pesticide_id)
                ->when($movement->batch_number, fn ($query, $number) => $query->where('batch_number', $number))
                ->when(! $movement->batch_number, fn ($query) => $query->limit(2))
                ->get();

            if ($batch->count() !== 1) {
                throw new RuntimeException("Mutasi stok {$movement->id} belum terhubung ke batch yang dapat ditentukan.");
            }

            DB::table('stock_transaction_details')
                ->where('id', $movement->id)
                ->update(['batch_id' => $batch->first()->id]);
        }
    }
};
