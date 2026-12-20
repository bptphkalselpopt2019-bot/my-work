@extends('print.layout', ['title' => 'LHU dan Tanda Terima'])

@section('content')
    @include('print.partials.lhu-body')

    <div style="page-break-before: always;"></div>

    @include('print.partials.lhu-receipt-body')
@endsection
