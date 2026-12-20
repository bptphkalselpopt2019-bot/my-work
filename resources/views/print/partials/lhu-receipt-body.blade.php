    <h2 class="judul">TANDA TERIMA LAPORAN HASIL UJI</h2>
    <p class="nomor">Nomor LHU: {{ $testRequest->lhu_number }} · Nomor Permohonan: {{ $testRequest->request_number }}</p>

    <table class="meta">
        <tr><td class="label">Pelanggan</td><td class="sep">:</td><td><strong>{{ $testRequest->customer_name }}</strong></td></tr>
        <tr><td class="label">Alamat Pelanggan</td><td class="sep">:</td><td>{{ $testRequest->customer_address ?: '-' }}</td></tr>
        <tr><td class="label">Nomor LHU</td><td class="sep">:</td><td>{{ $testRequest->lhu_number }}</td></tr>
        <tr><td class="label">Tanggal Terbit LHU</td><td class="sep">:</td><td>{{ $testRequest->lhu_issued_on?->format('d-m-Y') }}</td></tr>
        <tr><td class="label">Tanggal Penyerahan</td><td class="sep">:</td><td>{{ $testRequest->handover_on?->format('d-m-Y') ?: '....-..-....' }}</td></tr>
        <tr><td class="label">Penerima LHU</td><td class="sep">:</td><td>{{ $testRequest->handover_recipient ?: '................................' }}</td></tr>
        <tr><td class="label">Petugas Penyerah</td><td class="sep">:</td><td>{{ $testRequest->handoverBy?->name ?: '................................' }}</td></tr>
        <tr><td class="label">Koordinator Administrasi</td><td class="sep">:</td><td>{{ $testRequest->lhuPreparedBy?->name ?: '................................' }}</td></tr>
    </table>

    <p>Dengan ini penerima menyatakan bahwa Laporan Hasil Uji (LHU) beserta lampiran sampel di bawah ini telah diterima dalam keadaan lengkap dan dapat digunakan sebagaimana mestinya.</p>

    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Sampel</th>
                <th>Nama / Jenis Sampel</th>
                <th>Jumlah Unit</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($testRequest->samples as $index => $sample)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $sample->sample_code }}</td>
                    <td>{{ $sample->sample_name }}<br>{{ $sample->sample_type ?: '-' }}</td>
                    <td>{{ $sample->sample_count }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="center">Tidak ada sampel yang tercatat pada permohonan ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="note">
        Tanda terima ini ditandatangani oleh penerima pada saat LHU diserahkan. Kolom kosong diisi manual
        apabila penyerahan fisik belum dicatat dalam sistem.
    </div>

    <div class="sign">
        <div class="box">
            <div>Penerima Laporan Hasil Uji,</div>
            <div class="space"></div>
            <div class="name">{{ $testRequest->handover_recipient ?: '................................' }}</div>
            <div>Pelanggan / Wakil Pelanggan</div>
        </div>
        <div class="box">
            <div>Petugas Penyerah,</div>
            <div class="space"></div>
            <div class="name">{{ $testRequest->handoverBy?->name ?: '................................' }}</div>
            <div>{{ $testRequest->handoverBy?->position_label ?: 'Pelayanan Konsumen' }}</div>
        </div>
    </div>
