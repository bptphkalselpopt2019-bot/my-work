<?php

namespace App\Services;

use App\Models\BastDocument;
use App\Models\BastHistory;
use App\Models\ActivityDocumentation;
use App\Models\Distribution;
use App\Models\Pesticide;
use App\Models\PesticideBatch;
use App\Models\PesticideRequest;
use App\Models\Procurement;
use App\Models\ProcurementReceipt;
use App\Models\StockTransaction;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\DocumentNumber;
use App\Support\Notify;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function verifyReceipt(ProcurementReceipt $receipt, User $user): ProcurementReceipt
    {
        return DB::transaction(function () use ($receipt, $user) {
            $receipt = ProcurementReceipt::query()
                ->with('details')
                ->lockForUpdate()
                ->findOrFail($receipt->id);
            $procurement = Procurement::query()
                ->lockForUpdate()
                ->findOrFail($receipt->procurement_id);

            if ($receipt->status !== ProcurementReceipt::STATUS_PENDING_VERIFICATION) {
                throw ValidationException::withMessages([
                    'receipt' => 'Hanya penerimaan yang menunggu verifikasi yang dapat menambah stok.',
                ]);
            }

            $transaction = StockTransaction::query()->create([
                'number' => DocumentNumber::make('BM', new StockTransaction),
                'type' => StockTransaction::TYPE_IN,
                'date' => $receipt->received_on,
                'reference_type' => ProcurementReceipt::class,
                'reference_id' => $receipt->id,
                'notes' => 'Penerimaan '.$receipt->number.' untuk usulan '.$procurement->number,
                'total_quantity' => 0,
                'user_id' => $user->id,
            ]);

            $totalQuantity = 0;
            $totalValue = 0;

            foreach ($receipt->details as $detail) {
                $batch = PesticideBatch::query()
                    ->where('pesticide_id', $detail->pesticide_id)
                    ->where('batch_number', $detail->batch_number)
                    ->lockForUpdate()
                    ->first()
                    ?? new PesticideBatch([
                        'pesticide_id' => $detail->pesticide_id,
                        'batch_number' => $detail->batch_number,
                    ]);
                $currentBalance = $batch->exists ? StockLedger::batchBalance($batch->id) : 0;

                if (
                    $currentBalance > 0
                    && $detail->storage_location
                    && $batch->storage_location
                    && strcasecmp(trim($batch->storage_location), trim($detail->storage_location)) !== 0
                ) {
                    throw ValidationException::withMessages([
                        'storage_location' => "Batch {$batch->batch_number} masih memiliki stok di lokasi {$batch->storage_location}.",
                    ]);
                }

                $batch->production_date = $detail->production_date;
                $batch->expiry_date = $detail->expiry_date;
                $batch->unit = $detail->unit;
                $batch->price = $detail->unit_price;
                $batch->storage_location = $detail->storage_location ?: $batch->storage_location;
                $batch->quantity = $currentBalance;
                $batch->save();

                $detail->update(['batch_id' => $batch->id]);
                $transaction->details()->create([
                    'pesticide_id' => $detail->pesticide_id,
                    'batch_id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                    'quantity' => $detail->quantity,
                    'unit' => $detail->unit,
                    'direction' => 'in',
                ]);
                $batch->update(['quantity' => StockLedger::batchBalance($batch->id)]);

                $totalQuantity += (float) $detail->quantity;
                $totalValue += (float) $detail->subtotal;
            }

            $transaction->update(['total_quantity' => $totalQuantity]);
            $receipt->update([
                'status' => ProcurementReceipt::STATUS_RECEIVED,
                'verified_by' => $user->id,
                'verified_at' => now(),
            ]);

            $hasPendingReceipts = $procurement->receipts()
                ->where('id', '<>', $receipt->id)
                ->where('status', ProcurementReceipt::STATUS_PENDING_VERIFICATION)
                ->exists();
            $receivedByLine = DB::table('procurement_receipt_details as prd')
                ->join('procurement_receipts as pr', 'pr.id', '=', 'prd.procurement_receipt_id')
                ->where('pr.procurement_id', $procurement->id)
                ->where('pr.status', ProcurementReceipt::STATUS_RECEIVED)
                ->selectRaw('prd.procurement_detail_id, SUM(prd.quantity) as received_quantity')
                ->groupBy('prd.procurement_detail_id')
                ->pluck('received_quantity', 'procurement_detail_id');
            $allLinesReceived = $procurement->details()->get()->every(
                fn ($line) => (float) ($receivedByLine[$line->id] ?? 0) >= (float) $line->quantity,
            );
            $procurement->update([
                'status' => $hasPendingReceipts
                    ? 'pending_verification'
                    : ($allLinesReceived ? 'received' : 'partially_received'),
                'total_value' => DB::table('procurement_receipt_details as prd')
                    ->join('procurement_receipts as pr', 'pr.id', '=', 'prd.procurement_receipt_id')
                    ->where('pr.procurement_id', $procurement->id)
                    ->where('pr.status', ProcurementReceipt::STATUS_RECEIVED)
                    ->sum('prd.subtotal'),
                'verified_by' => $user->id,
                'verified_at' => now(),
            ]);

            AuditLogger::log(
                'procurement.receipt_verified',
                'Memverifikasi penerimaan '.$receipt->number.' untuk usulan '.$procurement->number.' dan menambah stok.',
                $receipt,
                [],
                ['quantity' => $totalQuantity, 'value' => $totalValue],
            );

            return $receipt->fresh(['details', 'verifier']);
        });
    }

    /**
     * Issue activity materials from available, non-expired batches in FEFO order.
     *
     * @param  array<int, array{pesticide_id: int, quantity: numeric-string|int|float}>  $items
     */
    public function issueForActivity(ActivityDocumentation $activity, array $items, User $user): ?StockTransaction
    {
        if ($items === []) {
            return null;
        }

        return DB::transaction(function () use ($activity, $items, $user) {
            $activity = ActivityDocumentation::query()->lockForUpdate()->findOrFail($activity->id);

            if ($activity->stockTransaction()->exists()) {
                throw ValidationException::withMessages([
                    'materials' => 'Transaksi stok untuk kegiatan ini sudah tercatat.',
                ]);
            }

            $transaction = StockTransaction::query()->create([
                'number' => DocumentNumber::make('BK', new StockTransaction),
                'type' => StockTransaction::TYPE_OUT,
                'date' => today()->toDateString(),
                'reference_type' => ActivityDocumentation::class,
                'reference_id' => $activity->id,
                'notes' => 'Penggunaan bahan untuk kegiatan '.$activity->activity_name.' ('.$activity->activity_date->format('d-m-Y').')',
                'total_quantity' => 0,
                'user_id' => $user->id,
            ]);

            $total = 0;
            $summary = [];

            foreach ($items as $index => $item) {
                $product = Pesticide::query()
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->find($item['pesticide_id']);

                if (! $product) {
                    throw ValidationException::withMessages([
                        "materials.{$index}.pesticide_id" => 'Barang stok tidak aktif atau tidak ditemukan.',
                    ]);
                }

                $needed = (float) $item['quantity'];
                $batches = PesticideBatch::query()
                    ->where('pesticide_id', $product->id)
                    ->whereDate('expiry_date', '>=', today()->toDateString())
                    ->withLedgerQuantity()
                    ->whereRaw(
                        'COALESCE(('.StockLedger::batchBalanceSubquery()->toSql().'), 0) > COALESCE(reserved_quantity, 0)',
                    )
                    ->orderBy('expiry_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                $available = $batches->sum(fn (PesticideBatch $batch) => $batch->available());

                if ($available < $needed) {
                    throw ValidationException::withMessages([
                        "materials.{$index}.quantity" => 'Stok '.$product->trade_name.' tidak mencukupi. Tersedia '
                            .number_format($available, 2, ',', '.').' '.$product->unit.'.',
                    ]);
                }

                $remaining = $needed;

                foreach ($batches as $batch) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $take = min($remaining, $batch->available());
                    if ($take <= 0) {
                        continue;
                    }

                    $transaction->details()->create([
                        'pesticide_id' => $product->id,
                        'batch_id' => $batch->id,
                        'batch_number' => $batch->batch_number,
                        'quantity' => $take,
                        'unit' => $batch->unit,
                        'direction' => 'out',
                    ]);
                    $batch->update(['quantity' => max(0, StockLedger::batchBalance($batch->id))]);

                    $remaining -= $take;
                    $total += $take;
                    $summary[] = [
                        'item' => $product->trade_name,
                        'batch' => $batch->batch_number,
                        'quantity' => $take,
                        'unit' => $batch->unit,
                    ];
                }
            }

            $transaction->update(['total_quantity' => $total]);
            AuditLogger::log(
                'activity.stock_issued',
                'Mengeluarkan bahan stok untuk kegiatan '.$activity->activity_name,
                $activity,
                [],
                ['stock_transaction' => $transaction->number, 'items' => $summary],
            );

            return $transaction->fresh(['details.pesticide', 'details.batch']);
        });
    }

    /**
     * Confirm a legacy receipt and add stock using a single database transaction.
     */
    public function receive(Procurement $procurement, User $user): Procurement
    {
        return DB::transaction(function () use ($procurement, $user) {
            $procurement = Procurement::query()
                ->lockForUpdate()
                ->findOrFail($procurement->id);

            if ($procurement->status !== 'pending_verification') {
                throw ValidationException::withMessages([
                    'procurement' => 'Hanya penerimaan yang menunggu verifikasi yang dapat menambah stok.',
                ]);
            }

            $procurement->load('details.pesticide');
            $origin = $procurement->receipt_origin === 'other' ? 'sumber lainnya' : 'pengadaan';

            $transaction = StockTransaction::create([
                'number' => DocumentNumber::make('BM', new StockTransaction),
                'type' => StockTransaction::TYPE_IN,
                'date' => $procurement->date,
                'reference_type' => Procurement::class,
                'reference_id' => $procurement->id,
                'notes' => 'Penerimaan barang dari '.$origin.' '.$procurement->number,
                'total_quantity' => 0,
                'user_id' => $user->id,
            ]);

            $total = 0;
            $totalValue = 0;

            foreach ($procurement->details as $detail) {
                $batch = PesticideBatch::query()
                    ->where('pesticide_id', $detail->pesticide_id)
                    ->where('batch_number', $detail->batch_number)
                    ->lockForUpdate()
                    ->first()
                    ?? new PesticideBatch([
                        'pesticide_id' => $detail->pesticide_id,
                        'batch_number' => $detail->batch_number,
                    ]);
                $currentBalance = $batch->exists ? $batch->ledgerQuantity() : 0;
                $requestedLocation = trim((string) $detail->storage_location);

                if (
                    $currentBalance > 0
                    && $requestedLocation !== ''
                    && $batch->storage_location
                    && strcasecmp(trim($batch->storage_location), $requestedLocation) !== 0
                ) {
                    throw ValidationException::withMessages([
                        'storage_location' => "Batch {$batch->batch_number} masih memiliki stok di lokasi {$batch->storage_location}.",
                    ]);
                }

                $batch->production_date = $detail->production_date;
                $batch->expiry_date = $detail->expiry_date;
                $batch->unit = $detail->unit;
                $batch->price = $detail->unit_price;
                $batch->storage_location = $requestedLocation !== '' ? $requestedLocation : $batch->storage_location;
                $batch->quantity = $currentBalance;
                $batch->save();

                $detail->update(['batch_id' => $batch->id]);

                $transaction->details()->create([
                    'pesticide_id' => $detail->pesticide_id,
                    'batch_id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                    'quantity' => $detail->quantity,
                    'unit' => $detail->unit,
                    'direction' => 'in',
                ]);

                $batch->update(['quantity' => $batch->ledgerQuantity()]);
                $total += (float) $detail->quantity;
                $totalValue += (float) ($detail->subtotal ?? 0);
            }

            $transaction->update(['total_quantity' => $total]);
            $procurement->update([
                'status' => 'received',
                'total_value' => $totalValue,
                'verified_by' => $user->id,
                'verified_at' => now(),
            ]);

            AuditLogger::log('procurement.received', 'Memverifikasi penerimaan '.$procurement->number.' dan menambah stok.', $procurement);

            return $procurement->fresh();
        });
    }

    /**
     * Issue stock for an approved request using FEFO batch allocation.
     * Reduces stock, records the stock card and creates the BAST document.
     */
    public function issue(PesticideRequest $request, array $data, User $user): Distribution
    {
        if ($request->status !== PesticideRequest::STATUS_PREPARING) {
            throw ValidationException::withMessages(['request' => 'Hanya permohonan yang sudah disiapkan dapat diserahkan.']);
        }

        if ($request->distribution()->exists()) {
            throw ValidationException::withMessages(['request' => 'Permohonan ini sudah memiliki transaksi pengeluaran.']);
        }

        return DB::transaction(function () use ($request, $data, $user) {
            $request = PesticideRequest::query()
                ->with('details.pesticide', 'user')
                ->lockForUpdate()
                ->findOrFail($request->id);
            if ($request->status !== PesticideRequest::STATUS_PREPARING) {
                throw ValidationException::withMessages([
                    'request' => 'Permohonan tidak lagi berada pada tahap penyiapan barang.',
                ]);
            }
            if ($request->distribution()->exists()) {
                throw ValidationException::withMessages([
                    'request' => 'Permohonan ini sudah memiliki transaksi penyerahan.',
                ]);
            }

            $distribution = Distribution::create([
                'number' => DocumentNumber::make('DST', new Distribution),
                'pesticide_request_id' => $request->id,
                'date' => $data['date'] ?? now()->toDateString(),
                'location' => $data['location'] ?? collect([
                    $request->desa,
                    $request->kecamatan,
                    $request->kabupaten,
                    $request->user->desa,
                    $request->user->kecamatan,
                    $request->user->kabupaten,
                ])->filter()->unique()->implode(', '),
                'issued_by' => $data['issued_by'] ?? $user->name,
                'received_by' => $data['received_by'] ?? $request->user->name,
                'notes' => $data['notes'] ?? null,
                'status' => 'issued',
                'total_quantity' => 0,
                'created_by' => $user->id,
            ]);

            $transaction = StockTransaction::create([
                'number' => DocumentNumber::make('BK', new StockTransaction),
                'type' => StockTransaction::TYPE_OUT,
                'date' => $distribution->date,
                'reference_type' => Distribution::class,
                'reference_id' => $distribution->id,
                'notes' => 'Pengeluaran pestisida untuk permohonan '.$request->number,
                'total_quantity' => 0,
                'user_id' => $user->id,
            ]);

            $total = 0;
            $summary = [];

            foreach ($request->details as $detail) {
                $needed = (float) $detail->quantity_approved;

                if ($needed <= 0) {
                    continue;
                }

                $batches = PesticideBatch::where('pesticide_id', $detail->pesticide_id)
                    ->whereDate('expiry_date', '>=', now()->toDateString())
                    ->withLedgerQuantity()
                    ->whereRaw(
                        'COALESCE(('.StockLedger::batchBalanceSubquery()->toSql().'), 0) > COALESCE(reserved_quantity, 0)',
                    )
                    ->orderBy('expiry_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $available = $batches->sum(fn (PesticideBatch $b) => $b->available());

                if ($available < $needed) {
                    throw ValidationException::withMessages([
                        'stock' => 'Stok tidak mencukupi untuk '.$detail->pesticide->trade_name.'. Tersedia '.number_format($available, 2, ',', '.').' '.$detail->unit.', dibutuhkan '.number_format($needed, 2, ',', '.').' '.$detail->unit.'.',
                    ]);
                }

                $remaining = $needed;

                foreach ($batches as $batch) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $take = min($remaining, $batch->available());

                    if ($take <= 0) {
                        continue;
                    }

                    $remaining -= $take;
                    $total += $take;

                    $distributionDetail = $distribution->details()->create([
                        'pesticide_request_detail_id' => $detail->id,
                        'pesticide_id' => $detail->pesticide_id,
                        'pesticide_batch_id' => $batch->id,
                        'batch_number' => $batch->batch_number,
                        'quantity' => $take,
                        'unit' => $detail->unit,
                        'expiry_date' => $batch->expiry_date,
                    ]);

                    $transaction->details()->create([
                        'distribution_detail_id' => $distributionDetail->id,
                        'pesticide_id' => $detail->pesticide_id,
                        'batch_id' => $batch->id,
                        'batch_number' => $batch->batch_number,
                        'quantity' => $take,
                        'unit' => $detail->unit,
                        'direction' => 'out',
                    ]);

                    $batch->update(['quantity' => max(0, StockLedger::batchBalance($batch->id))]);

                    $summary[] = [
                        'pesticide' => $detail->pesticide->trade_name,
                        'batch' => $batch->batch_number,
                        'quantity' => $take,
                    ];
                }
            }

            $distribution->update(['total_quantity' => $total]);
            $transaction->update(['total_quantity' => $total]);

            $bast = BastDocument::create([
                'number' => DocumentNumber::make('BAST', new BastDocument),
                'distribution_id' => $distribution->id,
                'pesticide_request_id' => $request->id,
                'date' => $distribution->date,
                'first_party_name' => $distribution->issued_by,
                'first_party_position' => 'Kepala Brigade Perlindungan Tanaman',
                'second_party_name' => $request->user->name,
                'second_party_position' => 'Petugas POPT',
                'institution' => 'Brigade Perlindungan Tanaman',
                'address' => $distribution->location ?: collect([
                    $request->desa,
                    $request->kecamatan,
                    $request->kabupaten,
                    $request->user->desa,
                    $request->user->kecamatan,
                    $request->user->kabupaten,
                ])->filter()->unique()->implode(', '),
                'notes' => $distribution->notes,
                'status' => BastDocument::STATUS_PENDING_UPLOAD,
            ]);

            BastHistory::create([
                'bast_document_id' => $bast->id,
                'status' => BastDocument::STATUS_PENDING_UPLOAD,
                'notes' => 'BAST dibuat otomatis dari transaksi pengeluaran '.$distribution->number.'.',
                'user_id' => $user->id,
            ]);

            $request->update(['status' => PesticideRequest::STATUS_PROCESSING]);

            Notify::send(
                $request->user_id,
                'BAST siap diunduh',
                'BAST '.$bast->number.' untuk permohonan '.$request->number.' telah diterbitkan. Silakan unduh, tanda tangani, lalu unggah kembali.',
                'success',
                '/bast/'.$bast->id,
            );

            AuditLogger::log('distribution.issued', 'Mengeluarkan stok untuk permohonan '.$request->number.' dan membuat BAST '.$bast->number, $distribution, [], ['items' => $summary]);

            return $distribution->fresh();
        });
    }
}
