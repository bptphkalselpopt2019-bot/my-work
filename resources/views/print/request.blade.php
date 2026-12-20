@extends('print.layout', ['title' => 'Formulir Permohonan Bantuan Brigade'])

@section('content')
    <h2 class="judul">FORMULIR PERMOHONAN BANTUAN BRIGADE</h2>
    <p class="nomor">Nomor: {{ $requestModel->number }} · Tanggal: {{ $requestModel->date?->format('d-m-Y') }}</p>

    <table class="meta">
        <tr><td class="label">Nama Petugas POPT</td><td class="sep">:</td><td><strong>{{ $requestModel->user?->name }}</strong></td></tr>
        <tr><td class="label">NIP</td><td class="sep">:</td><td>{{ $requestModel->user?->nip ?: '-' }}</td></tr>
        <tr><td class="label">Nomor HP</td><td class="sep">:</td><td>{{ $requestModel->user?->phone ?: '-' }}</td></tr>
        <tr><td class="label">Kabupaten / Kecamatan</td><td class="sep">:</td><td>{{ $requestModel->kabupaten ?: $requestModel->user?->kabupaten ?: '-' }} / {{ $requestModel->kecamatan ?: $requestModel->user?->kecamatan ?: '-' }}</td></tr>
        <tr><td class="label">Desa / Kelompok Tani</td><td class="sep">:</td><td>{{ $requestModel->desa ?: $requestModel->user?->desa ?: '-' }} / {{ $requestModel->farmer_group ?: $requestModel->user?->kelompok_tani ?: '-' }}</td></tr>
        <tr><td colspan="3" style="height:8px"></td></tr>
        <tr><td class="label">Jenis Dampak</td><td class="sep">:</td><td>{{ $requestModel->impact_type === 'dpi' ? 'DPI - '.ucfirst($requestModel->dpi_hazard_type ?? '-') : 'Organisme Pengganggu Tumbuhan (OPT)' }}</td></tr>
        <tr><td class="label">Komoditas</td><td class="sep">:</td><td>{{ $requestModel->commodity?->name ?? '-' }}</td></tr>
        <tr><td class="label">OPT Sasaran / Kejadian DPI</td><td class="sep">:</td><td>{{ $requestModel->impact_type === 'dpi' ? ucfirst($requestModel->dpi_hazard_type ?? '-') : ($requestModel->optTarget?->name ?? '-') }}</td></tr>
        <tr><td class="label">Luas Terdampak</td><td class="sep">:</td><td>{{ $requestModel->attack_area !== null ? number_format((float) $requestModel->attack_area, 2, ',', '.').' Ha' : '-' }}</td></tr>
        <tr><td class="label">Luas Pengendalian</td><td class="sep">:</td><td>{{ $requestModel->control_area !== null ? number_format((float) $requestModel->control_area, 2, ',', '.') . ' Ha' : '-' }}</td></tr>
        <tr><td class="label">Metode Pengendalian</td><td class="sep">:</td><td>{{ $requestModel->method ?: '-' }}</td></tr>
        <tr><td class="label">Alasan Permohonan</td><td class="sep">:</td><td>{{ $requestModel->reason ?: '-' }}</td></tr>
        <tr><td class="label">Status</td><td class="sep">:</td><td><span class="badge">{{ $requestModel->statusLabel() }}</span></td></tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:34px">No</th>
                <th>Jenis Kebutuhan (Pestisida)</th>
                <th>Bahan Aktif</th>
                <th class="right">Dimohonkan</th>
                <th class="right">Disetujui</th>
                <th>Satuan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($requestModel->details as $index => $detail)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $detail->pesticide?->trade_name }}</td>
                    <td>{{ $detail->pesticide?->active_ingredient }}</td>
                    <td class="right">{{ number_format((float) $detail->quantity_requested, 2, ',', '.') }}</td>
                    <td class="right">{{ number_format((float) $detail->quantity_approved, 2, ',', '.') }}</td>
                    <td>{{ $detail->unit }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($requestModel->notes)
        <div class="note"><strong>Keterangan Tambahan:</strong> {{ $requestModel->notes }}</div>
    @endif
    @if ($requestModel->admin_notes)
        <div class="note"><strong>Catatan Admin:</strong> {{ $requestModel->admin_notes }}</div>
    @endif

    <div class="sign">
        <div class="box">
            <div>Pemohon,</div>
            <div>{{ $requestModel->farmer_group ?: $requestModel->user?->kelompok_tani ?: 'Petugas POPT' }}</div>
            <div class="space"></div>
            <div class="name">{{ $requestModel->user?->name }}</div>
            <div>NIP. {{ $requestModel->user?->nip ?: '-' }}</div>
        </div>
        <div class="box">
            <div>Mengetahui,</div>
            <div>Administrator Brigade</div>
            <div class="space"></div>
            <div class="name">{{ $requestModel->approver?->name ?? '................................' }}</div>
        </div>
    </div>
@endsection
