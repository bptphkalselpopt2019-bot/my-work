@extends('print.layout', ['title' => 'Surat Tugas Audit Internal'])

@section('content')
    <h2 class="judul">SURAT TUGAS AUDIT INTERNAL</h2>
    <p class="nomor">Nomor: {{ $letter->letter_number }} · Tanggal: {{ $letter->issued_on?->format('d F Y') }}</p>

    <p>Yth. <strong>{{ $audit->auditor->name }}</strong><br>
    {{ $audit->auditor->position_label }}<br>
    di Tempat</p>

    <p>Dengan hormat, kami menugaskan tim di bawah ini untuk melaksanakan audit internal laboratorium pada:</p>

    <table class="meta">
        <tr><td class="label">Kode Audit</td><td class="sep">:</td><td><strong>{{ $audit->audit_code }}</strong></td></tr>
        <tr><td class="label">Program Audit</td><td class="sep">:</td><td>{{ $audit->program->name }} · {{ $audit->program->year }}</td></tr>
        <tr><td class="label">Ruang Lingkup</td><td class="sep">:</td><td>{{ $audit->scope }}</td></tr>
        <tr><td class="label">Waktu Pelaksanaan</td><td class="sep">:</td><td>{{ $audit->scheduled_on?->format('d F Y') }}{{ $audit->date_to ? ' s.d. '.$audit->date_to->format('d F Y') : '' }}</td></tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:36px">No</th>
                <th>Nama</th>
                <th>NIP</th>
                <th>Jabatan</th>
                <th>Tim Audit Internal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($letter->items as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $item->name }}{{ $item->is_lead ? ' (Ketua Tim)' : '' }}</td>
                    <td>{{ $item->employee_number ?: ($item->personnel?->employee_number ?: '-') }}</td>
                    <td>{{ $item->position ?: ($item->personnel?->position_label ?: '-') }}</td>
                    <td>{{ $item->team ?: 'Tim Audit Internal' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="center muted">Belum ada personel yang ditugaskan.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($letter->notes)
        <div class="note"><strong>Keterangan:</strong> {{ $letter->notes }}</div>
    @endif

    <p style="margin-top:16px">Demikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.</p>

    <div class="sign">
        <div class="box">
            <div>Penanggung Jawab Mutu,</div>
            <div class="space"></div>
            <div class="name">{{ $letter->issuer?->name ?? '____________________' }}</div>
        </div>
        <div class="box">
            <div>Ketua Tim Audit,</div>
            <div class="space"></div>
            <div class="name">{{ $audit->auditor->name }}</div>
        </div>
    </div>
@endsection
