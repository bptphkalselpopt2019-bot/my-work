@extends('print.layout', ['title' => $title ?? 'Laporan'])

@section('content')
    <h2 class="judul">{{ strtoupper($title ?? 'LAPORAN') }}</h2>
    <p class="nomor">
        @if (! empty($filters['from']) || ! empty($filters['to']))
            Periode: {{ $filters['from'] ?? '...' }} s.d. {{ $filters['to'] ?? '...' }} ·
        @endif
        Dicetak: {{ now()->format('d-m-Y H:i') }}
    </p>

    <table class="data">
        <thead>
            <tr>
                <th style="width:30px">No</th>
                @foreach ($columns as $column)
                    <th>{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    @foreach ($columns as $column)
                        <td>{{ $row[$column['key']] ?? '-' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) + 1 }}" class="center muted">Tidak ada data pada periode/filter yang dipilih.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if (! empty($summary))
        <div class="note">
            @foreach ($summary as $key => $value)
                <strong>{{ $key }}:</strong> {{ $value }} &nbsp;
            @endforeach
        </div>
    @endif

    <div class="sign">
        <div class="box">
            <div>Mengetahui,</div>
            <div>Kepala Brigade Perlindungan Tanaman</div>
            <div class="space"></div>
            <div class="name">................................</div>
        </div>
    </div>
@endsection
