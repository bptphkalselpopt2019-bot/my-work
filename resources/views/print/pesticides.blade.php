@extends('print.layout', ['title' => 'Daftar Barang Stok'])

@section('content')
    <style>
        @page { size: A4 landscape; margin: 8mm; }
        .sheet { width: 297mm; min-height: 210mm; padding: 12mm 10mm; }
        table.data th, table.data td { padding: 4px 5px; font-size: 10px; }
        @media print {
            .sheet { width: auto; min-height: auto; padding: 0; }
        }
    </style>

    <h2 class="judul">DAFTAR MASTER BARANG STOK</h2>
    <p class="nomor">Dicetak: {{ now()->format('d-m-Y H:i') }} · Total: {{ $pesticides->count() }} produk</p>

    <table class="data">
        <thead>
            <tr>
                <th style="width:28px">No</th>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th>Jenis Barang</th>
                <th>Bahan Aktif &amp; Konsentrasi</th>
                <th>Komoditas Sasaran</th>
                <th>OPT Sasaran</th>
                <th>Golongan</th>
                <th>Formulasi</th>
                <th>Produsen</th>
                <th>No. Daftar</th>
                <th>Satuan</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($pesticides as $index => $pesticide)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $pesticide->code }}</td>
                    <td>{{ $pesticide->trade_name }}</td>
                    <td>{{ $pesticide->inventoryTypeLabel() }}</td>
                    <td>
                        {{ $pesticide->activeIngredients->map(fn ($ingredient) => $ingredient->name.($ingredient->concentration ? ' ('.$ingredient->concentration.')' : ''))->implode('; ') }}
                    </td>
                    <td>{{ $pesticide->commodities->pluck('name')->implode(', ') ?: '-' }}</td>
                    <td>{{ $pesticide->optTargets->pluck('name')->implode(', ') ?: '-' }}</td>
                    <td>{{ $pesticide->category?->name }}</td>
                    <td>{{ $pesticide->formulation }}</td>
                    <td>{{ $pesticide->manufacturer }}</td>
                    <td>{{ $pesticide->registration_number }}</td>
                    <td>{{ $pesticide->unit }}</td>
                    <td>{{ $pesticide->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
