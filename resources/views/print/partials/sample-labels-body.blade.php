<style>
    .label-intro { margin: 0 0 14px; font-size: 11px; color: #4b5563; font-family: Arial, sans-serif; }
    .label-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .sample-label { border: 2px dashed #047857; border-radius: 8px; padding: 12px 14px; min-height: 150px; break-inside: avoid; page-break-inside: avoid; background: #fff; }
    .sample-label .label-head { display: flex; justify-content: space-between; gap: 8px; border-bottom: 1px solid #a7f3d0; padding-bottom: 6px; margin-bottom: 8px; font-family: Arial, sans-serif; font-size: 9px; letter-spacing: .6px; color: #047857; font-weight: 700; text-transform: uppercase; }
    .sample-label .label-code { font-family: 'Courier New', monospace; font-size: 20px; font-weight: 800; letter-spacing: .5px; color: #064e3b; margin-bottom: 8px; }
    .sample-label table { width: 100%; border-collapse: collapse; font-size: 11px; }
    .sample-label table td { padding: 1px 0; vertical-align: top; }
    .sample-label table td.field { width: 92px; color: #4b5563; }
    .sample-label .label-foot { margin-top: 8px; border-top: 1px solid #a7f3d0; padding-top: 5px; font-family: Arial, sans-serif; font-size: 9px; color: #047857; }
    @media print { .sample-label { min-height: 140px; } }
</style>

<h2 class="judul">LABEL SAMPEL UJI</h2>
<p class="nomor">Permohonan {{ $testRequest->request_number }} · Diterima {{ $testRequest->received_on?->format('d-m-Y') }}</p>

<p class="label-intro">
    {{ $labelNote ?? 'Cetak dan tempelkan label pada masing-masing sampel sebelum sampel fisik diserahkan kepada Koordinator Teknis untuk kaji ulang. Pelayanan Konsumen: '.($testRequest->receivedBy?->name ?: '-').'.' }}
</p>

<div class="label-grid">
    @foreach ($testRequest->samples as $sample)
        <div class="sample-label">
            <div class="label-head">
                <span>BPt · Laboratorium ISO 17025</span>
                <span>{{ $testRequest->request_number }}</span>
            </div>
            <div class="label-code">{{ $sample->sample_code }}</div>
            <table>
                <tr>
                    <td class="field">Nama Sampel</td>
                    <td><strong>{{ $sample->sample_name }}</strong></td>
                </tr>
                <tr>
                    <td class="field">Jenis / Komoditas</td>
                    <td>{{ $sample->sample_type ?: '-' }} / {{ $sample->commodity?->name ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="field">Kondisi</td>
                    <td>{{ $sample->sample_condition ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="field">Jumlah</td>
                    <td>{{ $sample->sample_count }} unit</td>
                </tr>
                <tr>
                    <td class="field">Lokasi</td>
                    <td>
                        {{ collect([
                            $sample->samplingRegion?->parent?->parent?->name,
                            $sample->samplingRegion?->parent?->name,
                            $sample->samplingRegion?->name,
                            $sample->sampling_location_detail,
                        ])->filter()->implode(', ') ?: '-' }}
                    </td>
                </tr>
                <tr>
                    <td class="field">Pelanggan</td>
                    <td>{{ $testRequest->customer_name }}</td>
                </tr>
            </table>
            <div class="label-foot">Sebelum penyerahan sampel · Kaji ulang oleh Koordinator Teknis</div>
        </div>
    @endforeach
</div>
