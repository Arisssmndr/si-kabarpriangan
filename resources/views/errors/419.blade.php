@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Halaman Berakhir')
@section('message', 'Halaman formulir sudah tidak aktif karena terlalu lama dibiarkan terbuka. Silakan muat ulang atau masuk kembali untuk melanjutkan.')

@section('icon')
<svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
</svg>
@endsection

@section('actions')
    <a href="{{ url()->current() }}" class="btn btn-secondary">
        Muat Ulang Halaman
    </a>
    <a href="{{ route('login') }}" class="btn btn-primary">
        Masuk Kembali
    </a>
@endsection
