@extends('print.layout', ['title' => 'Rekapitulasi dan Evaluasi Brigade'])

@section('content')
    <style>
        @page { size: A4 landscape; }
        h3 { margin: 22px 0 6px; color: #064e3b; font-family: Arial, sans-serif; font-size: 13px; }
        table.data { font-size: 9px; }
        table.data th, table.data td { padding: 4px; overflow-wrap: anywhere; }
        .report-period { text-align: center; margin: 4px 0 18px; }
    </style>
    <h2 class="judul">REKAPITULASI DAN EVALUASI BRIGADE</h2>
    <p class="report-period">
        Periode {{ \Illuminate\Support\Carbon::parse($filters['from'])->format('d-m-Y') }}
        s.d. {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('d-m-Y') }}
    </p>

    <h3>Ringkasan</h3>
    <table class="data">
        <tbody>
            @foreach ($summary as $label => $value)
                <tr>
                    <th class="text-left">{{ $label }}</th>
                    <td>{{ $value }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @php
        $columns = [
            'Stok Saat Ini' => ['code' => 'Kode', 'product' => 'Barang', 'type' => 'Jenis', 'batch' => 'Batch', 'quantity' => 'Sisa', 'unit' => 'Satuan', 'location' => 'Lokasi'],
            'Transaksi Stok' => ['number' => 'Nomor', 'date' => 'Tanggal', 'type' => 'Jenis', 'items' => 'Barang dan Batch', 'quantity' => 'Jumlah', 'notes' => 'Catatan'],
            'Tren Stok Masuk/Keluar' => ['period' => 'Bulan', 'unit' => 'Satuan', 'incoming_quantity' => 'Masuk', 'outgoing_quantity' => 'Keluar'],
            'Permohonan' => ['number' => 'Nomor', 'date' => 'Tanggal', 'applicant' => 'Pemohon', 'region' => 'Wilayah', 'commodity' => 'Komoditas', 'opt_dpi' => 'OPT/DPI', 'status' => 'Status'],
            'Distribusi Bantuan' => ['number' => 'Nomor', 'date' => 'Tanggal', 'recipient' => 'Penerima', 'location' => 'Lokasi', 'quantity' => 'Jumlah', 'officer' => 'Petugas', 'status' => 'Status'],
            'Distribusi per Wilayah/Periode' => ['period' => 'Bulan', 'region' => 'Wilayah', 'unit' => 'Satuan', 'quantity' => 'Jumlah'],
            'Inventaris Aset' => ['code' => 'Kode', 'name' => 'Aset', 'type' => 'Jenis', 'quantity' => 'Jumlah', 'damaged' => 'Rusak', 'available' => 'Tersedia', 'condition' => 'Kondisi', 'location' => 'Lokasi', 'status' => 'Status'],
            'Peminjaman Aset' => ['asset' => 'Aset', 'borrower' => 'Peminjam', 'purpose' => 'Tujuan', 'quantity' => 'Jumlah', 'returned' => 'Kembali', 'borrowed_on' => 'Tanggal Pinjam', 'due_on' => 'Tenggat', 'status' => 'Status'],
            'Kegiatan Pengendalian OPT/DPI' => ['date' => 'Tanggal', 'activity' => 'Kegiatan', 'opt_dpi' => 'OPT/DPI', 'commodity' => 'Komoditas', 'region' => 'Wilayah', 'affected_area' => 'Luas Sasaran', 'handled_area' => 'Luas Pengendalian', 'methods' => 'Metode', 'materials' => 'Bahan'],
            'Tren Luas Sasaran dan Tertangani' => ['period' => 'Bulan', 'affected_area' => 'Luas Sasaran (ha)', 'handled_area' => 'Luas Tertangani (ha)'],
        ];
    @endphp

    @foreach ($sections as $section => $rows)
        <h3>{{ $section }}</h3>
        <table class="data">
            <thead>
                <tr>
                    @foreach ($columns[$section] as $label)
                        <th>{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        @foreach ($columns[$section] as $key => $label)
                            <td>{{ $row[$key] ?? '-' }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns[$section]) }}">Tidak ada data untuk filter yang dipilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endforeach
@endsection
