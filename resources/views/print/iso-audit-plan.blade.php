@extends('print.layout', ['title' => 'Jadwal / Audit Plan'])

@section('content')
    <h2 class="judul">JADWAL PELAKSANAAN AUDIT INTERNAL (AUDIT PLAN)</h2>
    <p class="nomor">{{ $audit->audit_code }} · {{ $audit->program->name }} {{ $audit->program->year }}</p>

    <table class="meta">
        <tr><td class="label">Ruang Lingkup</td><td class="sep">:</td><td>{{ $audit->scope }}</td></tr>
        <tr><td class="label">Ketua Auditor</td><td class="sep">:</td><td>{{ $audit->auditor->name }} · {{ $audit->auditor->position_label }}</td></tr>
        <tr><td class="label">Tanggal Audit</td><td class="sep">:</td><td>{{ $audit->scheduled_on?->format('d F Y') }}{{ $audit->date_to ? ' s.d. '.$audit->date_to->format('d F Y') : '' }}</td></tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:32px">No</th>
                <th style="width:92px">Hari/Tanggal</th>
                <th style="width:78px">Waktu (Pukul)</th>
                <th>Area Audit</th>
                <th>Kegiatan Audit<br>(Klausul ISO 17025:2017)</th>
                <th>Auditi (PIC)</th>
                <th>Auditor</th>
                <th>Fungsi Asal Auditor</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $item->day_date?->translatedFormat('D, d M Y') }}</td>
                    <td>{{ $item->time_start }}{{ $item->time_end ? ' - '.$item->time_end : '' }}</td>
                    <td>{{ $item->area }}</td>
                    <td>{{ $item->activity }}</td>
                    <td>{{ $item->auditee_pic ?: '-' }}</td>
                    <td>{{ $item->auditor ?: '-' }}</td>
                    <td>{{ $item->auditor_origin_function ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="center muted">Jadwal audit belum disusun.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="sign">
        <div class="box">
            <div>Ketua Tim Audit,</div>
            <div class="space"></div>
            <div class="name">{{ $audit->auditor->name }}</div>
        </div>
        <div class="box"></div>
    </div>
@endsection
