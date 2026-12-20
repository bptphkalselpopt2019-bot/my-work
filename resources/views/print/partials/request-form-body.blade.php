<style>
    .form-status { float: right; font-family: Arial, sans-serif; font-size: 10px; font-weight: 700; padding: 3px 10px; border-radius: 999px; }
    .form-status.approved { background: #d1fae5; color: #065f46; }
    .form-status.pending { background: #fef3c7; color: #92400e; }
    .form-statement { margin-top: 14px; padding: 10px 12px; border: 1px solid #a7f3d0; background: #f0fdf4; font-size: 11px; line-height: 1.6; }
    .form-sign { display: flex; justify-content: space-between; gap: 16px; margin-top: 30px; page-break-inside: avoid; }
    .form-sign .box { width: 31%; text-align: center; font-family: Arial, sans-serif; font-size: 11px; }
    .form-sign .space { height: 62px; }
    .form-sign .name { font-weight: 700; text-decoration: underline; }
    .form-sign .line { border-top: 1px solid #111827; margin: 0 8px 4px; }
</style>

<h2 class="judul">FORMULIR PERMOHONAN PENGUJIAN</h2>
<p class="nomor">
    Nomor: {{ $testRequest->request_number }}
    @if ($testRequest->status === \App\Models\IsoTestRequest::STATUS_PENDING_REVIEW)
        <span class="form-status pending">Menunggu Kaji Ulang</span>
    @elseif ($testRequest->reviewer)
        <span class="form-status approved">Disetujui pada {{ $testRequest->reviewed_at?->format('d-m-Y') }}</span>
    @endif
</p>

<table class="meta">
    <tr><td class="label">Nama Pelanggan</td><td class="sep">:</td><td><strong>{{ $testRequest->customer_name }}</strong></td></tr>
    <tr><td class="label">Kontak</td><td class="sep">:</td><td>{{ $testRequest->customer_contact ?: '-' }}</td></tr>
    <tr><td class="label">Alamat</td><td class="sep">:</td><td>{{ $testRequest->customer_address ?: '-' }}</td></tr>
    <tr><td class="label">Tanggal Diterima</td><td class="sep">:</td><td>{{ $testRequest->received_on?->format('d-m-Y') ?: '-' }}</td></tr>
    <tr><td class="label">Target Selesai</td><td class="sep">:</td><td>{{ $testRequest->target_completion_on?->format('d-m-Y') ?: '-' }}</td></tr>
    <tr><td class="label">Pelayanan Konsumen</td><td class="sep">:</td><td>{{ $testRequest->receivedBy?->name ?: '-' }}</td></tr>
    <tr><td class="label">Metode Pengujian</td><td class="sep">:</td><td>{{ $testRequest->test_method }}</td></tr>
    <tr><td class="label">Parameter Pengujian</td><td class="sep">:</td><td>{{ $testRequest->test_parameters ?: '-' }}</td></tr>
    @if ($testRequest->reviewer)
        <tr><td class="label">Kaji Ulang</td><td class="sep">:</td><td>{{ $testRequest->reviewer->name }} · {{ $testRequest->reviewed_at?->format('d-m-Y') ?: '-' }}</td></tr>
    @endif
</table>

<h3>Sampel yang Diserahkan</h3>
<table class="data">
    <thead>
        <tr>
            <th>Kode Sampel</th>
            <th>Nama / Jenis</th>
            <th>Komoditas</th>
            <th>Kondisi</th>
            <th>Lokasi Pengambilan</th>
            <th>Jumlah</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($testRequest->samples as $sample)
            <tr>
                <td><strong>{{ $sample->sample_code }}</strong></td>
                <td>{{ $sample->sample_name }}<br>{{ $sample->sample_type ?: '-' }}</td>
                <td>{{ $sample->commodity?->name ?: '-' }}</td>
                <td>{{ $sample->sample_condition ?: '-' }}</td>
                <td>
                    {{ collect([
                        $sample->samplingRegion?->parent?->parent?->name,
                        $sample->samplingRegion?->parent?->name,
                        $sample->samplingRegion?->name,
                        $sample->sampling_location_detail,
                    ])->filter()->implode(', ') ?: '-' }}
                </td>
                <td>{{ $sample->sample_count }} unit</td>
            </tr>
        @endforeach
    </tbody>
</table>

@if ($testRequest->review_notes)
    <div class="note"><strong>Hasil Kaji Ulang:</strong> {{ $testRequest->review_notes }}</div>
@endif

@if ($testRequest->notes)
    <div class="note"><strong>Catatan Permohonan:</strong> {{ $testRequest->notes }}</div>
@endif

<div class="form-statement">
    <strong>Pernyataan Pelanggan</strong><br>
    Saya menyatakan bahwa data sampel dan informasi pengujian pada formulir ini adalah benar. Saya menyetujui sampel tersebut
    diuji sesuai metode yang tercantum dan bersedia menerima hasil pengujian sesuai ketentuan laboratorium.
</div>

<div class="form-sign">
    <div class="box">
        <div>Pelanggan / Kuasa,</div>
        <div class="space"></div>
        <div class="line"></div>
        <div class="name">{{ $testRequest->customer_name }}</div>
        <div>Tanda tangan &nbsp; : ....................................</div>
        <div>Tanggal &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; : ....................................</div>
    </div>
    <div class="box">
        <div>Pelayanan Konsumen,</div>
        <div class="space"></div>
        <div class="line"></div>
        <div class="name">{{ $testRequest->receivedBy?->name ?: '................................' }}</div>
        <div>Penerima Sampel</div>
    </div>
    <div class="box">
        <div>Koordinator Teknis,</div>
        <div class="space"></div>
        <div class="line"></div>
        <div class="name">{{ $testRequest->reviewer?->name ?: '................................' }}</div>
        <div>{{ $testRequest->reviewer ? 'Kaji Ulang Disetujui' : 'Belum Kaji Ulang' }}</div>
    </div>
</div>
