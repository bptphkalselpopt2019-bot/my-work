@extends('print.layout', ['title' => 'Berita Acara Serah Terima'])

@section('content')
    <h2 class="judul">BERITA ACARA SERAH TERIMA PESTISIDA</h2>
    <p class="nomor">Nomor: {{ $bast->number }}</p>

    <p>Pada hari ini, {{ $bast->date?->translatedFormat('l') ?? $bast->date?->format('l') }}, tanggal {{ $bast->date?->format('d-m-Y') }}, bertempat di {{ $bast->institution ?: 'Brigade Perlindungan Tanaman' }}, kami yang bertanda tangan di bawah ini:</p>

    <table class="meta">
        <tr><td class="label">Nama Pihak Pertama</td><td class="sep">:</td><td><strong>{{ $bast->first_party_name }}</strong></td></tr>
        <tr><td class="label">Jabatan</td><td class="sep">:</td><td>{{ $bast->first_party_position }}</td></tr>
        <tr><td class="label">Instansi</td><td class="sep">:</td><td>{{ $bast->institution ?: 'Brigade Perlindungan Tanaman' }}</td></tr>
        <tr><td class="label">Alamat</td><td class="sep">:</td><td>{{ $bast->address ?: '-' }}</td></tr>
        <tr><td colspan="3" style="height:8px"></td></tr>
        <tr><td class="label">Nama Pihak Kedua</td><td class="sep">:</td><td><strong>{{ $bast->second_party_name }}</strong></td></tr>
        <tr><td class="label">Jabatan</td><td class="sep">:</td><td>{{ $bast->second_party_position }}</td></tr>
        <tr><td class="label">Nomor Permohonan</td><td class="sep">:</td><td>{{ $requestModel->number }}</td></tr>
        <tr><td class="label">Komoditas / Dampak</td><td class="sep">:</td><td>{{ $requestModel->commodity?->name ?? '-' }} / {{ $requestModel->impact_type === 'dpi' ? 'DPI - '.ucfirst($requestModel->dpi_hazard_type ?? '-') : ($requestModel->optTarget?->name ?? '-') }}</td></tr>
    </table>

    <p>Pihak pertama telah menyerahkan kepada pihak kedua, dan pihak kedua telah menerima barang berupa pestisida dengan rincian sebagai berikut:</p>

    <table class="data">
        <thead>
            <tr>
                <th style="width:34px">No</th>
                <th>Nama Pestisida</th>
                <th>Nomor Batch</th>
                <th>Kedaluwarsa</th>
                <th class="right">Jumlah</th>
                <th>Satuan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $item->pesticide?->trade_name }}</td>
                    <td>{{ $item->batch_number }}</td>
                    <td>{{ $item->expiry_date?->format('d-m-Y') ?? '-' }}</td>
                    <td class="right">{{ number_format((float) $item->quantity, 2, ',', '.') }}</td>
                    <td>{{ $item->unit }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="right">Total</td>
                <td class="right">{{ number_format((float) $items->sum('quantity'), 2, ',', '.') }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    @if ($bast->notes)
        <div class="note"><strong>Keterangan:</strong> {{ $bast->notes }}</div>
    @endif

    <p>Barang tersebut diserahkan untuk kebutuhan perlindungan tanaman sesuai permohonan bantuan Brigade yang telah disetujui. Berita acara ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>

    <div class="sign">
        <div class="box">
            <div>Yang Menyerahkan,</div>
            <div>{{ $bast->first_party_position }}</div>
            <div class="space"></div>
            <div class="name">{{ $bast->first_party_name }}</div>
        </div>
        <div class="box">
            <div>Yang Menerima,</div>
            <div>{{ $bast->second_party_position }}</div>
            <div class="space"></div>
            <div class="name">{{ $bast->second_party_name }}</div>
        </div>
    </div>

    <p class="center muted" style="margin-top:22px">Tanggal: {{ $bast->date?->format('d-m-Y') }}</p>

    @if ($bast->status === 'terverifikasi' || $bast->status === 'selesai')
        <div class="note">Dokumen ini telah diverifikasi oleh Admin pada {{ $bast->verified_at?->format('d-m-Y H:i') }}. Status: <span class="badge">TERVERIFIKASI</span></div>
    @endif
@endsection
