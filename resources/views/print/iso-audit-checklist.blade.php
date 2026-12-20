@extends('print.layout', ['title' => 'Daftar Periksa Audit Internal'])

@section('content')
    <h2 class="judul">DAFTAR PERIKSA AUDIT INTERNAL</h2>
    <p class="nomor">{{ $audit->audit_code }} · SNI ISO/IEC 17025:2017</p>

    <table class="meta">
        <tr><td class="label">Program Audit</td><td class="sep">:</td><td>{{ $audit->program->name }} · {{ $audit->program->year }}</td></tr>
        <tr><td class="label">Ruang Lingkup</td><td class="sep">:</td><td>{{ $audit->scope }}</td></tr>
        <tr><td class="label">Auditor</td><td class="sep">:</td><td>{{ $audit->auditor->name }}</td></tr>
        <tr><td class="label">Tanggal Audit</td><td class="sep">:</td><td>{{ $audit->scheduled_on?->format('d F Y') }}{{ $audit->date_to ? ' s.d. '.$audit->date_to->format('d F Y') : '' }}</td></tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:70px">Klausul</th>
                <th>Deskripsi</th>
                <th class="center" style="width:38px">Yes</th>
                <th class="center" style="width:38px">No</th>
                <th class="center" style="width:44px">N.A.</th>
                <th style="width:150px">Keterangan / Bukti</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $item)
                @php
                    $isHeading = in_array($item->kind, ['group', 'clause'], true);
                    $checked = [
                        'yes' => $item->status === 'sesuai',
                        'no' => $item->status === 'tidak_sesuai',
                        'na' => $item->status === 'tidak_berlaku',
                    ];
                @endphp
                <tr @if($isHeading) style="background:#f3f4f6;font-weight:700" @endif>
                    <td>{{ $item->clause ?: '-' }}</td>
                    <td>
                        {{ $item->requirement }}
                        @if ($item->considerations)
                            <div style="margin-top:4px;font-size:10.5px;font-weight:400;color:#4b5563">
                                Pertimbangkan:
                                {{ is_array($item->considerations) ? implode(' • ', $item->considerations) : $item->considerations }}
                            </div>
                        @endif
                    </td>
                    <td class="center">{{ $checked['yes'] ? '☒' : '☐' }}</td>
                    <td class="center">{{ $checked['no'] ? '☒' : '☐' }}</td>
                    <td class="center">{{ $checked['na'] ? '☒' : '☐' }}</td>
                    <td>{{ $item->notes }}{{ $item->evidence_original_name ? ' · '.$item->evidence_original_name : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="center muted">Daftar periksa belum diisi.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="note">Hasil pemeriksaan pada daftar periksa ini menjadi acuan pelaksanaan kegiatan dan bukti pemenuhan terhadap klausul yang bersangkutan.</div>

    <div class="sign">
        <div class="box">
            <div>Auditor,</div>
            <div class="space"></div>
            <div class="name">{{ $audit->auditor->name }}</div>
        </div>
        <div class="box">
            <div>Auditi / PIC,</div>
            <div class="space"></div>
            <div class="name">{{ $audit->auditee_representative ?: '____________________' }}</div>
        </div>
    </div>
@endsection
