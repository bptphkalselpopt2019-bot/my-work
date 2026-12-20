@if ($isDraft ?? false)
    <div style="border:2px solid #b45309;color:#b45309;font-weight:bold;text-align:center;padding:6px;margin-bottom:10px;">
        DRAFT — BELUM DISAHKAN OLEH KEPALA LABORATORIUM
    </div>
@endif

    <h2 class="judul">LAPORAN HASIL UJI</h2>
    <p class="nomor">Nomor: {{ $testRequest->lhu_number }} · Tanggal terbit: {{ $testRequest->lhu_issued_on?->format('d-m-Y') ?: '-' }}</p>
@if ($testRequest->lhu_revision > 1)
    <p class="nomor">Revisi/Amandemen ke-{{ $testRequest->lhu_revision }}@if ($testRequest->lhu_amendment_reason) — {{ $testRequest->lhu_amendment_reason }}@endif</p>
@endif

    <table class="meta">
        <tr><td class="label">Pelanggan</td><td class="sep">:</td><td><strong>{{ $testRequest->customer_name }}</strong></td></tr>
        <tr><td class="label">Alamat Pelanggan</td><td class="sep">:</td><td>{{ $testRequest->customer_address ?: '-' }}</td></tr>
        <tr><td class="label">Nomor Permohonan</td><td class="sep">:</td><td>{{ $testRequest->request_number }}</td></tr>
        <tr><td class="label">Tanggal Penerimaan</td><td class="sep">:</td><td>{{ $testRequest->received_on?->format('d-m-Y') }}</td></tr>
        <tr><td class="label">Metode Pengujian</td><td class="sep">:</td><td>{{ $testRequest->test_method }}</td></tr>
        <tr><td class="label">Parameter Pengujian</td><td class="sep">:</td><td>{{ $testRequest->parameters->isNotEmpty() ? $testRequest->parameters->pluck('name')->implode(', ') : ($testRequest->test_parameters ?: '-') }}</td></tr>
        <tr><td class="label">Tanggal Pengujian</td><td class="sep">:</td><td>{{ $testRequest->test_started_on?->format('d-m-Y') ?: '-' }} s.d. {{ $testRequest->test_completed_on?->format('d-m-Y') ?: '-' }}</td></tr>
    </table>

    <h3>Sampel yang Diuji</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama / Jenis</th>
                <th>Komoditas</th>
                <th>Kondisi</th>
                <th>Lokasi Pengambilan</th>
                <th>Jumlah Unit</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($testRequest->samples as $sample)
                <tr>
                    <td>{{ $sample->sample_code }}</td>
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
                    <td>{{ $sample->sample_count }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>Hasil Pengujian per Parameter</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Kode Sampel</th>
                <th>Metode</th>
                <th>Parameter</th>
                <th>Hasil</th>
                <th>Satuan</th>
                <th>Perhitungan</th>
                <th>Analis</th>
            </tr>
        </thead>
        <tbody>
            @php $hasResults = false; @endphp
            @foreach ($testRequest->samples as $sample)
                @foreach ($sample->testRecords as $record)
                    @foreach ($record->results as $result)
                        @php $hasResults = true; @endphp
                        <tr>
                            <td>{{ $sample->sample_code }}</td>
                            <td>{{ $record->method?->name ?: '-' }}</td>
                            <td>{{ $result->parameter_name }}</td>
                            <td><strong>{{ $result->result_value }}</strong></td>
                            <td>{{ $result->unit ?: '-' }}</td>
                            <td>{{ $result->calculation ?: '-' }}</td>
                            <td>{{ $record->analyst?->name ?: '-' }}</td>
                        </tr>
                    @endforeach
                @endforeach
            @endforeach
            @if (! $hasResults)
                <tr><td colspan="7" style="white-space: pre-wrap">{{ $testRequest->test_result ?: '-' }}</td></tr>
            @endif
        </tbody>
    </table>

    <h3>Kesimpulan</h3>
    <div class="note" style="white-space: pre-wrap">{{ $testRequest->lhu_conclusion }}</div>

    @if ($testRequest->lhu_notes)
        <div class="note"><strong>Catatan:</strong> {{ $testRequest->lhu_notes }}</div>
    @endif

    <div class="sign">
        <div class="box">
            <div>Analis Penguji,</div>
            <div class="space"></div>
            <div class="name">{{ $testRequest->analyst?->name ?: '................................' }}</div>
            <div>{{ $testRequest->analyst?->position_label ?: 'Analis Laboratorium' }}</div>
        </div>
        <div class="box">
            <div>Koordinator Administrasi,</div>
            <div class="space"></div>
            <div class="name">{{ $testRequest->lhuPreparedBy?->name ?: '................................' }}</div>
            <div>Penanggung Jawab Laporan Hasil Uji</div>
        </div>
        <div class="box">
            <div>Kepala Laboratorium,</div>
            <div class="space"></div>
            <div class="name">{{ $testRequest->lhuApprover?->name ?: '................................' }}</div>
            <div>{{ $testRequest->lhu_approved_at?->format('d-m-Y') ?: 'Tanggal: ..........' }}</div>
        </div>
    </div>
