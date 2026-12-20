@extends('print.layout', ['title' => 'Rencana Pengadaan Barang'])

@section('content')
    <h2 class="judul">RENCANA PENGADAAN BARANG</h2>
    <p class="nomor">Nomor: {{ $procurement->number }} · Tanggal: {{ $procurement->date?->format('d-m-Y') }}</p>

    <table class="meta">
        <tr><td class="label">Rencana Kebutuhan</td><td class="sep">:</td><td>{{ $procurement->requirement ?: '-' }}</td></tr>
        <tr><td class="label">Sumber Dana / Keterangan</td><td class="sep">:</td><td>{{ $procurement->source ?: '-' }}</td></tr>
        <tr><td class="label">Nama Penyedia</td><td class="sep">:</td><td>{{ $procurement->supplier ?: '-' }}</td></tr>
        <tr><td class="label">Nomor Dokumen</td><td class="sep">:</td><td>{{ $procurement->document_number ?: '-' }}</td></tr>
        <tr><td class="label">Pagu Anggaran</td><td class="sep">:</td><td>Rp {{ number_format((float) $procurement->budget_amount, 0, ',', '.') }}</td></tr>
        <tr><td class="label">Status</td><td class="sep">:</td><td><span class="badge">{{ $procurement->status_label }}</span></td></tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:34px">No</th>
                <th>Nama Barang</th>
                <th class="right">Volume Rencana</th>
                <th>Satuan</th>
                <th class="right">Harga Satuan</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($procurement->details as $index => $detail)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $detail->pesticide?->trade_name }}</td>
                    <td class="right">{{ number_format((float) $detail->quantity, 2, ',', '.') }}</td>
                    <td>{{ $detail->unit }}</td>
                    <td class="right">Rp {{ number_format((float) $detail->unit_price, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format((float) $detail->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="right">Total Estimasi</td>
                <td class="right">Rp {{ number_format((float) $procurement->details->sum('subtotal'), 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    @if ($procurement->notes)
        <div class="note"><strong>Catatan:</strong> {{ $procurement->notes }}</div>
    @endif

    <div class="sign">
        <div class="box">
            <div>Pengusul,</div>
            <div class="space"></div>
            <div class="name">{{ $procurement->creator?->name ?? '................................' }}</div>
        </div>
        <div class="box">
            <div>Persetujuan,</div>
            <div class="space"></div>
            <div class="name">{{ $procurement->verifier?->name ?? '................................' }}</div>
        </div>
    </div>
@endsection
