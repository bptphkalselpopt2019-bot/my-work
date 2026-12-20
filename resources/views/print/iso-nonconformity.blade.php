@extends('print.layout', ['title' => 'Formulir NCR'])

@section('content')
    @php
        $categoryLabels = \App\Models\IsoNonconformity::CATEGORIES;
        $auditCode = $item->finding?->audit?->audit_code ?: '-';
    @endphp
    <h2 class="judul">FORMULIR KETIDAKSESUAIAN (NCR)</h2>
    <p class="nomor">No. NCR: {{ $item->number }} · Tanggal: {{ $item->ncr_date?->format('d F Y') ?: '-' }}</p>

    <table class="data">
        <tr>
            <th style="width:160px">Auditor / Observer</th>
            <td>{{ $item->auditor_observer_name ?: $item->creator?->name ?: '-' }}</td>
            <th style="width:130px">Fungsi</th>
            <td>{{ $item->auditor_function ?: '-' }}</td>
        </tr>
        <tr>
            <th>Auditi / PIC</th>
            <td>{{ $item->auditi_pic_name ?: $item->responsible?->name ?: '-' }}</td>
            <th>Fungsi</th>
            <td>{{ $item->auditi_function ?: $item->responsible?->position ?: '-' }}</td>
        </tr>
        <tr>
            <th>Sumber Temuan</th>
            <td>{{ $item->source_of_finding ?: ('Audit Internal '.$auditCode) }}</td>
            <th>Kategori Temuan</th>
            <td>{{ $categoryLabels[$item->category] ?? ($item->category ?: '-') }}</td>
        </tr>
        <tr>
            <th>Kriteria yang Dilanggar</th>
            <td>{{ $item->criteria_violated ?: '-' }}</td>
            <th>Klausul ISO / Butir Dok.</th>
            <td>{{ $item->clause ?: '-' }} / {{ $item->document_item ?: '-' }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr><th style="width:230px">Uraian</th><th>Temuan / Tindakan</th><th style="width:170px">Pelaksana</th></tr>
        </thead>
        <tbody>
            <tr>
                <th>Uraian NC / Observasi</th>
                <td>{{ $item->problem_description }}</td>
                <td>{{ $item->auditor_observer_name ?: '-' }}</td>
            </tr>
            <tr>
                <th>Root Cause Analysis</th>
                <td>{{ $item->root_cause ?: 'Belum diisi.' }}</td>
                <td>{{ $item->root_cause_investigated_by ?: '-' }}</td>
            </tr>
            <tr>
                <th>Koreksi</th>
                <td>{{ $item->correction ?: 'Belum diisi.' }}</td>
                <td>{{ $item->correction_by ?: '-' }}</td>
            </tr>
            <tr>
                <th>Tindakan Korektif</th>
                <td>{{ $item->corrective_action ?: 'Belum diisi.' }}</td>
                <td>{{ $item->corrective_action_by ?: '-' }}</td>
            </tr>
        </tbody>
    </table>

    <table class="meta">
        <tr><td class="label">Target Selesai</td><td class="sep">:</td><td>{{ $item->due_on?->format('d F Y') ?: '-' }}</td></tr>
        <tr><td class="label">Lampiran Bukti Koreksi</td><td class="sep">:</td><td>{{ $item->correction_evidence_original_name ?: '-' }}</td></tr>
        <tr><td class="label">Lampiran Bukti Tindakan Korektif</td><td class="sep">:</td><td>{{ $item->corrective_evidence_original_name ?: '-' }}</td></tr>
        <tr><td class="label">Verified by</td><td class="sep">:</td><td>{{ $item->verifier?->name ?: '-' }} · {{ $item->verified_at?->format('d F Y H:i') ?: '-' }}</td></tr>
        <tr><td class="label">Kesimpulan?</td><td class="sep">:</td><td>{{ $item->conclusion ?: $item->verification_notes ?: '-' }}</td></tr>
        <tr><td class="label">Efektif?</td><td class="sep">:</td><td>{{ $item->effectiveness_result ? ($item->effectiveness_result === 'efektif' ? 'Efektif' : 'Tidak Efektif') : '-' }}</td></tr>
        <tr><td class="label">Mutakhirkan Register Risiko &amp; Peluang?</td><td class="sep">:</td><td>{{ $item->update_risk_register ? 'Ya' : 'Tidak' }}</td></tr>
        <tr><td class="label">Status</td><td class="sep">:</td><td>{{ $item->status_label }}</td></tr>
    </table>

    @if ($item->verification_notes)
        <div class="note"><strong>Catatan Verifikasi:</strong> {{ $item->verification_notes }}</div>
    @endif
    @if ($item->effectiveness_notes)
        <div class="note"><strong>Catatan Efektivitas:</strong> {{ $item->effectiveness_notes }}</div>
    @endif

    <div class="sign">
        <div class="box">
            <div>Auditor / Observer,</div>
            <div class="space"></div>
            <div class="name">{{ $item->auditor_observer_name ?: ($item->creator?->name ?: '____________________') }}</div>
        </div>
        <div class="box">
            <div>Auditi / PIC,</div>
            <div class="space"></div>
            <div class="name">{{ $item->auditi_pic_name ?: ($item->responsible?->name ?: '____________________') }}</div>
        </div>
    </div>

    <div class="sign">
        <div class="box">
            <div>Verifikator,</div>
            <div class="space"></div>
            <div class="name">{{ $item->verifier?->name ?: '____________________' }}</div>
        </div>
        <div class="box">
            <div>Penanggung Jawab Mutu,</div>
            <div class="space"></div>
            <div class="name">____________________</div>
        </div>
    </div>
@endsection
