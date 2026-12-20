@extends('errors.layout')

@section('title', 'Sesi berakhir')
@section('code', '419')
@section('heading', 'Sesi berakhir')

@section('content')
    Sesi keamanan Anda sudah berakhir. Silakan masuk kembali untuk melanjutkan.
@endsection

@section('actions')
    <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow-xs transition hover:bg-primary/90 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none">
        Masuk Kembali
    </a>
@endsection
