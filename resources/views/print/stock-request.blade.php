@extends('print.layout', ['title' => 'Permohonan Penambahan Stok'])

@section('content')
    <h2 class="judul">PERMOHONAN PENAMBAHAN STOK PESTISIDA</h2>
    <p class="nomor">Nomor: {{ $stockRequest->number }} · Tanggal: {{ $stockRequest->date?->format('d-m-Y') }}</p>

    <table class="meta">
        <tr><td class="label">Nama Pestisida</td><td class="sep">:</td><td><strong>{{ $stockRequest->pesticide?->trade_name }}</strong></td></tr>
        <tr><td class="label">Golongan</td><td class="sep">:</td><td>{{ $stockRequest->pesticide?->category?->name }}</td></tr>
        <tr><td class="label">Bahan Aktif</td><td class="sep">:</td><td>{{ $stockRequest->pesticide?->active_ingredient }}</td></tr>
        <tr><td class="label">Stok Tersedia</td><td class="sep">:</td><td>{{ number_format((float) $stockRequest->available_stock, 2, ',', '.') }} {{ $stockRequest->pesticide?->unit }}</td></tr>
        <tr><td class="label">Penggunaan Periode Lalu</td><td class="sep">:</td><td>{{ number_format((float) $stockRequest->previous_usage, 2, ',', '.') }} {{ $stockRequest->pesticide?->unit }}</td></tr>
        <tr><td class="label">Permohonan Belum Terpenuhi</td><td class="sep">:</td><td>{{ number_format((float) $stockRequest->unmet_requests, 2, ',', '.') }} {{ $stockRequest->pesticide?->unit }}</td></tr>
        <tr><td class="label">Jumlah Kebutuhan</td><td class="sep">:</td><td>{{ number_format((float) $stockRequest->needed_quantity, 2, ',', '.') }} {{ $stockRequest->pesticide?->unit }}</td></tr>
        <tr><td class="label">Diusulkan untuk Pengadaan</td><td class="sep">:</td><td><strong>{{ number_format((float) $stockRequest->proposed_quantity, 2, ',', '.') }} {{ $stockRequest->pesticide?->unit }}</strong></td></tr>
        <tr><td class="label">Prioritas</td><td class="sep">:</td><td><span class="badge">{{ strtoupper($stockRequest->priority) }}</span></td></tr>
        <tr><td class="label">Status</td><td class="sep">:</td><td>{{ $stockRequest->statusLabel() }}</td></tr>
        <tr><td class="label">Alasan Kebutuhan</td><td class="sep">:</td><td>{{ $stockRequest->reason ?: '-' }}</td></tr>
        @if ($stockRequest->notes)
            <tr><td class="label">Keterangan</td><td class="sep">:</td><td>{{ $stockRequest->notes }}</td></tr>
        @endif
    </table>

    <p>Demikian permohonan penambahan stok pestisida ini disampaikan untuk menjadi bahan pertimbangan proses pengadaan Brigade Perlindungan Tanaman.</p>

    <div class="sign">
        <div class="box">
            <div>Diajukan Oleh,</div>
            <div>Administrator Brigade</div>
            <div class="space"></div>
            <div class="name">{{ $stockRequest->creator?->name ?? '................................' }}</div>
        </div>
        <div class="box">
            <div>Disetujui Oleh,</div>
            <div>Kepala Brigade Perlindungan Tanaman</div>
            <div class="space"></div>
            <div class="name">................................</div>
        </div>
    </div>
@endsection
