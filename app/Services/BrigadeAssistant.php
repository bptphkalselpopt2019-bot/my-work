<?php

namespace App\Services;

use App\Models\BastDocument;
use App\Models\Distribution;
use App\Models\OptTarget;
use App\Models\Pesticide;
use App\Models\PesticideBatch;
use App\Models\PesticideRequest;
use App\Models\Procurement;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class BrigadeAssistant
{
    public function answer(string $question): array
    {
        $question = trim($question);
        $normalized = mb_strtolower($question);
        $local = $this->localAnswer($normalized);

        $apiKey = config('services.openai.key');

        if ($apiKey) {
            try {
                $response = Http::withToken($apiKey)
                    ->timeout(25)
                    ->post('https://api.openai.com/v1/chat/completions', [
                        'model' => config('services.openai.model', 'gpt-4o-mini'),
                        'temperature' => 0.2,
                        'messages' => [
                            [
                                'role' => 'system',
                                'content' => 'Anda adalah AI Brigade Assistant untuk SIM-BPT (Sistem Informasi Brigade Perlindungan Tanaman). Jawab dalam Bahasa Indonesia yang ringkas, akurat, dan profesional. Gunakan HANYA data aktual berikut. Jangan mengarang angka stok. Jangan menyarankan penggunaan pestisida yang tidak terdaftar. Selalu ingatkan prinsip PHT dan penggunaan pestisida bijaksana. Data aktual: '.$local,
                            ],
                            ['role' => 'user', 'content' => $question],
                        ],
                    ]);

                if ($response->successful()) {
                    $content = data_get($response->json(), 'choices.0.message.content');

                    if (is_string($content) && trim($content) !== '') {
                        return ['answer' => trim($content), 'source' => 'ai'];
                    }
                }
            } catch (\Throwable) {
                // AI bersifat opsional: fallback ke analisis database lokal.
            }
        }

        return ['answer' => $local, 'source' => 'database'];
    }

    public function localAnswer(string $q): string
    {
        $stock = StockLedger::totalBalance();
        $products = Pesticide::count();
        $expiring = PesticideBatch::query()->withLedgerQuantity()->with('pesticide')
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->whereDate('expiry_date', '<=', now()->addDays(90)->toDateString())
            ->whereRaw('COALESCE(('.StockLedger::batchBalanceSubquery()->toSql().'), 0) > 0')
            ->orderBy('expiry_date')
            ->get();
        $empty = Pesticide::withLedgerStock()
            ->get()
            ->filter(fn (Pesticide $pesticide) => (float) ($pesticide->stock_sum ?? 0) <= 0);
        $outThisMonth = (float) StockTransaction::where('type', StockTransaction::TYPE_OUT)
            ->whereYear('date', now()->year)
            ->whereMonth('date', now()->month)
            ->sum('total_quantity');
        $requestsTotal = PesticideRequest::whereNotIn('status', [PesticideRequest::STATUS_DRAFT, PesticideRequest::STATUS_CANCELLED])->count();
        $pending = PesticideRequest::whereIn('status', [PesticideRequest::STATUS_SUBMITTED, PesticideRequest::STATUS_VERIFYING])->count();
        $approved = PesticideRequest::whereIn('status', [
            PesticideRequest::STATUS_APPROVED,
            PesticideRequest::STATUS_PREPARING,
        ])->count();
        $rejected = PesticideRequest::where('status', PesticideRequest::STATUS_REJECTED)->count();
        $procurementYear = (float) Procurement::where('status', 'received')->whereYear('date', now()->year)->sum('total_value');
        $procurementCount = Procurement::where('status', 'received')->whereYear('date', now()->year)->count();
        $bastPendingUpload = BastDocument::where('status', BastDocument::STATUS_PENDING_UPLOAD)->count();
        $bastPendingVerify = BastDocument::where('status', BastDocument::STATUS_UPLOADED)->count();
        $unmet = DB::table('pesticide_request_details')
            ->join('pesticide_requests', 'pesticide_requests.id', '=', 'pesticide_request_details.pesticide_request_id')
            ->whereIn('pesticide_requests.status', [
                PesticideRequest::STATUS_APPROVED,
                PesticideRequest::STATUS_PREPARING,
                PesticideRequest::STATUS_PROCESSING,
            ])
            ->selectRaw('SUM(quantity_approved) as approved, SUM(quantity_approved) as distributed')
            ->value('approved');

        $categoryStock = PesticideBatch::query()
            ->join('pesticides', 'pesticides.id', '=', 'pesticide_batches.pesticide_id')
            ->join('pesticide_categories', 'pesticide_categories.id', '=', 'pesticides.category_id')
            ->join('stock_transaction_details as std', 'std.batch_id', '=', 'pesticide_batches.id')
            ->whereDate('pesticide_batches.expiry_date', '>=', now()->toDateString())
            ->selectRaw("pesticide_categories.name as category, SUM(CASE WHEN std.direction = 'in' THEN std.quantity WHEN std.direction = 'out' THEN -std.quantity ELSE 0 END) as total")
            ->groupBy('pesticide_categories.name')
            ->orderByDesc('total')
            ->get();

        $notUploaded = Distribution::doesntHave('bast')->count();

        if ($this->contains($q, ['stok habis', 'kosong', 'stoknya habis'])) {
            if ($empty->isEmpty()) {
                return "Saat ini tidak ada produk pestisida dengan stok habis. Total stok tersedia: ".$this->num($stock)." satuan dari {$products} produk pestisida.";
            }

            return "Produk pestisida dengan stok habis:\n".$empty->map(fn (Pesticide $p) => '- '.$p->trade_name.' ('.$p->active_ingredient.')')->implode("\n");
        }

        if ($this->contains($q, ['kedaluwarsa', 'kadaluarsa', 'expired', 'hampir'])) {
            if ($expiring->isEmpty()) {
                return 'Tidak ada batch pestisida yang mendekati kedaluwarsa dalam 90 hari ke depan.';
            }

            return "Batch yang mendekati kedaluwarsa (≤ 90 hari):\n".$expiring->take(10)->map(fn (PesticideBatch $b) => '- '.$b->pesticide?->trade_name.' batch '.$b->batch_number.' – '.$this->num($b->ledgerQuantity()).' '.$b->unit.' – kedaluwarsa '.$b->expiry_date?->format('d-m-Y'))->implode("\n");
        }

        if ($this->contains($q, ['golongan', 'kategori']) && $this->contains($q, ['paling', 'terbanyak', 'tersedia'])) {
            return "Stok berdasarkan golongan:\n".$categoryStock->map(fn ($row) => '- '.$row->category.': '.$this->num((float) $row->total).' satuan')->implode("\n");
        }

        if ($this->contains($q, ['pengeluaran', 'keluar', 'dipakai', 'penggunaan']) && $this->contains($q, ['bulan'])) {
            return 'Total pengeluaran pestisida bulan '.now()->translatedFormat('F Y').' adalah '.$this->num($outThisMonth).' satuan. Data diambil dari kartu stok transaksi barang keluar.';
        }

        if ($this->contains($q, ['pengadaan', 'belanja', 'penerimaan'])) {
            return "Pengadaan tahun ".now()->year.": {$procurementCount} transaksi penerimaan dengan total nilai Rp ".$this->num($procurementYear).'. Stok saat ini '.$this->num($stock).' satuan.';
        }

        if ($this->contains($q, ['belum diproses', 'menunggu', 'pending'])) {
            return "Permohonan yang belum diproses: {$pending} permohonan. Dari total {$requestsTotal} permohonan masuk, {$approved} disetujui dan {$rejected} ditolak. Buka menu Verifikasi Permohonan untuk menindaklanjuti.";
        }

        if ($this->contains($q, ['permohonan', 'pengajuan'])) {
            return "Ringkasan permohonan petugas: {$requestsTotal} masuk, {$pending} menunggu verifikasi, {$approved} disetujui, {$rejected} ditolak. Kebutuhan yang sudah disetujui namun belum terpenuhi: ".$this->num((float) $unmet).' satuan.';
        }

        if ($this->contains($q, ['bast'])) {
            return "Status BAST: {$bastPendingUpload} menunggu upload petugas, {$bastPendingVerify} menunggu verifikasi admin, {$notUploaded} transaksi pengeluaran belum memiliki BAST. Petugas dapat mengunggah dokumen melalui menu Riwayat Bantuan.";
        }

        if ($this->contains($q, ['laporan', 'narasi', 'bulanan', 'triwulan', 'tahunan'])) {
            return "Narasi laporan periode ".now()->translatedFormat('F Y').":\n\n"
                .'Pada periode ini Brigade Perlindungan Tanaman mengelola '.$products.' produk pestisida dengan total stok tersedia '.$this->num($stock)." satuan. "
                ."Terdapat {$requestsTotal} permohonan pestisida dari petugas POPT, dengan {$approved} permohonan disetujui dan {$pending} masih menunggu verifikasi. "
                .'Pengeluaran pestisida bulan ini tercatat '.$this->num($outThisMonth)." satuan. "
                ."Pengadaan tahun berjalan mencakup {$procurementCount} transaksi senilai Rp ".$this->num($procurementYear).'. '
                ."Dokumen BAST yang menunggu unggahan petugas sebanyak {$bastPendingUpload} dan yang menunggu verifikasi admin sebanyak {$bastPendingVerify}.\n\n"
                .'Catatan: seluruh angka diambil langsung dari database SIM-BPT.';
        }

        $recommendation = $this->optRecommendation($q);

        if ($recommendation !== null) {
            return $recommendation;
        }

        if ($this->contains($q, ['pht', 'pestisida bijak', 'rotasi', 'teknis', 'opt', 'hama', 'gejala'])) {
            return "Prinsip Pengendalian Hama Terpadu (PHT):\n"
                ."1. Lakukan pengamatan rutin dan identifikasi OPT sebelum menentukan tindakan.\n"
                ."2. Prioritaskan pengendalian kultur teknis, biologis, dan fisik bila efektif.\n"
                ."3. Gunakan pestisida hanya bila ambang ekonomi terlampaui dan pilih produk terdaftar yang sesuai OPT sasaran.\n"
                ."4. Rotasi kelompok bahan aktif untuk mencegah resistensi.\n"
                ."5. Ikuti dosis, interval, dan waktu aplikasi pada label; gunakan alat pelindung diri.\n\n"
                .'Untuk rekomendasi produk spesifik, gunakan data relasi OPT sasaran pada menu Daftar Pestisida agar sesuai label terverifikasi.';
        }

        return "Ringkasan data aktual SIM-BPT:\n"
            .'- Produk pestisida: '.$products."\n"
            .'- Total stok tersedia: '.$this->num($stock)." satuan\n"
            .'- Pengeluaran bulan ini: '.$this->num($outThisMonth)." satuan\n"
            .'- Permohonan: '.$requestsTotal." masuk, {$pending} menunggu, {$approved} disetujui, {$rejected} ditolak\n"
            .'- Pengadaan tahun ini: '.$procurementCount.' transaksi (Rp '.$this->num($procurementYear).")\n"
            .'- BAST menunggu upload: '.$bastPendingUpload.', menunggu verifikasi: '.$bastPendingVerify."\n\n"
            .'Anda dapat bertanya tentang stok, permohonan, pengadaan, BAST, laporan, atau prinsip PHT.';
    }

    private function optRecommendation(string $q): ?string
    {
        $targets = OptTarget::query()
            ->where('is_active', true)
            ->with([
                'pesticides' => fn ($query) => $query->where('is_active', true)
                    ->with(['activeIngredients', 'commodities:id,name'])
                    ->withLedgerStock(),
            ])
            ->orderBy('name')
            ->get();

        $target = $targets->first(function (OptTarget $target) use ($q) {
            return str_contains($q, mb_strtolower($target->name))
                || ($target->scientific_name && str_contains($q, mb_strtolower($target->scientific_name)));
        });

        if (! $target) {
            return null;
        }

        $pesticides = $target->pesticides;

        if ($pesticides->isEmpty()) {
            return "Belum ada produk pestisida aktif yang terdaftar untuk OPT {$target->name}. Pertimbangkan pengendalian kultur teknis, biologis, atau fisik sesuai prinsip PHT.";
        }

        $lines = $pesticides->map(function (Pesticide $pesticide) {
            $ingredients = $pesticide->activeIngredients->pluck('name')->implode(' + ');
            $commodities = $pesticide->commodities->pluck('name')->implode(', ');
            $stock = (float) ($pesticide->stock_sum ?? 0);

            return '- '.$pesticide->trade_name.' ('.$ingredients.') – stok '.$this->num($stock).' '.$pesticide->unit
                .($commodities ? ' – komoditas: '.$commodities : '');
        })->implode("\n");

        return "Pestisida yang terdaftar untuk OPT {$target->name}"
            .($target->scientific_name ? " ({$target->scientific_name})" : '').":\n"
            .$lines."\n\nGunakan dosis sesuai label, rotasi bahan aktif untuk mencegah resistensi, dan utamakan prinsip PHT.";
    }

    private function contains(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function num(float $value): string
    {
        return number_format($value, 2, ',', '.');
    }

    public function stats(): array
    {
        return [
            'products' => Pesticide::count(),
            'requests' => PesticideRequest::count(),
            'bast' => BastDocument::count(),
            'petugas' => User::where('role', User::ROLE_PETUGAS)->count(),
        ];
    }
}
