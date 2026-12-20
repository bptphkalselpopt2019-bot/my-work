@extends('print.layout', ['title' => 'Laporan Hasil Audit Internal'])

@section('content')
    @php
        $objectives = is_array($audit->audit_objectives) ? $audit->audit_objectives : [];
        $auditType = $audit->audit_type ?: $audit->program->audit_type;
    @endphp
    <h2 class="judul">LAPORAN HASIL AUDIT INTERNAL</h2>
    <p class="nomor">{{ $audit->audit_code }} · Nomor Laporan: {{ $audit->report_number ?: '-' }}</p>

    <table class="meta">
        <tr><td class="label">Nama Lab./Instansi (Auditi)</td><td class="sep">:</td><td><strong>{{ $audit->lab_name ?: 'Laboratorium PTPH' }}</strong></td></tr>
        <tr><td class="label">Standar Acuan / Kriteria Audit</td><td class="sep">:</td><td>{{ $audit->standard ?: 'SNI ISO/IEC 17025:2017' }}</td></tr>
        <tr><td class="label">Tanggal Audit</td><td class="sep">:</td><td>{{ $audit->scheduled_on?->format('d F Y') }} s.d. {{ $audit->date_to?->format('d F Y') ?: $audit->scheduled_on?->format('d F Y') }}</td></tr>
    </table>

    <table class="data">
        <tr>
            <th style="width:170px">Tim Auditor</th>
            <td>{{ $team && $team->isNotEmpty() ? $team->pluck('name')->implode(', ') : $audit->auditor->name }}</td>
            <th style="width:130px">Tipe Audit</th>
            <td>
                {{ $auditType === 'Audit Penyedia Eksternal' ? '☐' : '☒' }} Audit Internal &nbsp;&nbsp;
                {{ $auditType === 'Audit Penyedia Eksternal' ? '☒' : '☐' }} Audit Penyedia Eksternal
            </td>
        </tr>
        <tr>
            <th>Tujuan Audit</th>
            <td colspan="3">
                {{ in_array('kesesuaian_sm', $objectives, true) ? '☒' : '☐' }} Kesesuaian SM &nbsp;&nbsp;
                {{ in_array('kinerja_peluang', $objectives, true) ? '☒' : '☐' }} Kinerja &amp; Identifikasi Peluang &nbsp;&nbsp;
                {{ in_array('efektivitas_sm', $objectives, true) ? '☒' : '☐' }} Evaluasi efektivitas SM
            </td>
        </tr>
        <tr>
            <th>Jumlah NC</th>
            <td>Kategori 1: {{ $category1 }} &nbsp;&nbsp; Kategori 2: {{ $category2 }}</td>
            <th>Jumlah Observasi</th>
            <td>{{ $audit->observation_count ?? 0 }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr><th>Nama</th><th>Tugas dalam tim</th></tr>
        </thead>
        <tbody>
            @forelse ($team ?? [] as $member)
                <tr>
                    <td>{{ $member['name'] }}</td>
                    <td>{{ $member['is_lead'] ? 'Ketua Tim' : ($member['position'] ?: 'Anggota Tim') }}</td>
                </tr>
            @empty
                <tr><td>{{ $audit->auditor->name }}</td><td>Ketua Tim</td></tr>
            @endforelse
            <tr><td>{{ $audit->auditee_representative ?: 'Tim Auditi / Wakil Laboratorium' }}</td><td>Auditi</td></tr>
        </tbody>
    </table>

    @if ($audit->observation_notes)
        <div class="note"><strong>Observasi:</strong> {{ $audit->observation_notes }}</div>
    @endif

    <h3 style="font-family: Arial, sans-serif; font-size: 13px; margin-top:18px">KESIMPULAN AUDIT</h3>
    <p style="min-height:70px; border:1px solid #9ca3af; padding:8px">{{ $audit->report_conclusion ?: $audit->report_summary ?: 'Belum diisi.' }}</p>

    <table class="data">
        <thead>
            <tr>
                <th style="width:32px">No.</th>
                <th>Acuan Temuan Kriteria Audit</th>
                <th>Uraian Temuan</th>
                <th style="width:80px">Kategori</th>
                <th style="width:110px">Auditor<br>Nama / Paraf</th>
                <th style="width:110px">Wakil Lab/Auditee<br>Nama / Paraf</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($findings as $index => $finding)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $finding['clause'] ?: '-' }}</td>
                    <td>{{ $finding['title'] }}<br><span class="muted">{{ $finding['description'] }}</span></td>
                    <td>{{ $finding['classification'] === 'mayor' ? 'Kategori 1' : ($finding['classification'] === 'minor' ? 'Kategori 2' : 'Observasi') }}</td>
                    <td>{{ $finding['auditor_name'] }}<br>{{ $audit->auditor_paraf ?: '____________' }}</td>
                    <td>{{ $finding['auditee_name'] ?: '-' }}<br>{{ $audit->auditee_paraf ?: '____________' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="center muted">Tidak ada temuan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="meta" style="margin-top:14px">
        <tr><td class="label">Rencana penyelesaian NC Kategori 1</td><td class="sep">:</td><td>{{ $audit->nc_category1_due_on?->format('d F Y') ?: 'Belum ditentukan' }}</td></tr>
        <tr><td class="label">Rencana penyelesaian NC Kategori 2</td><td class="sep">:</td><td>{{ $audit->nc_category2_due_on?->format('d F Y') ?: 'Belum ditentukan' }}</td></tr>
    </table>

    <div class="sign">
        <div class="box">
            <div>Ketua Tim Audit,</div>
            <div class="space"></div>
            <div class="name">{{ $audit->auditor->name }}</div>
        </div>
        <div class="box">
            <div>Wakil Laboratorium / Auditi,</div>
            <div class="space"></div>
            <div class="name">{{ $audit->auditee_representative ?: '____________________' }}</div>
        </div>
    </div>
@endsection
