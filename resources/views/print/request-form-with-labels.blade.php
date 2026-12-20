@extends('print.layout', ['title' => 'Formulir Permohonan dan Label Sampel'])

@section('content')
    @include('print.partials.request-form-body')

    <div style="page-break-before: always;"></div>

    @include('print.partials.sample-labels-body', [
        'labelNote' => $testRequest->status === \App\Models\IsoTestRequest::STATUS_PENDING_REVIEW
            ? 'Formulir permohonan ini disertai label berikut. Tempelkan satu label pada setiap sampel yang diserahkan pelanggan sebelum sampel fisik diserahkan kepada Koordinator Teknis untuk kaji ulang. Pelayanan Konsumen: '.($testRequest->receivedBy?->name ?: '-').'.'
            : 'Formulir permohonan yang telah disetujui disertai label berikut. Tempelkan satu label pada setiap sampel yang diserahkan pelanggan. Pelayanan Konsumen: '.($testRequest->receivedBy?->name ?: '-').'.',
    ])
@endsection
