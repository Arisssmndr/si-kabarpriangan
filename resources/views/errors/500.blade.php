@extends('errors.layout')

@section('code', '500')
@section('title', 'Terjadi Gangguan Sistem')
@section('message', 'Maaf, server mengalami kendala saat memproses permintaan Anda. Silakan coba beberapa saat lagi atau hubungi tim IT apabila kendala berlanjut.')

@section('icon')
<svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
</svg>
@endsection

@section('actions')
    <button type="button" onclick="history.back()" class="btn btn-secondary">
        &larr; Kembali Sebelumnya
    </button>
    <a href="{{ auth()->check() ? url('/dashboard') : url('/') }}" class="btn btn-primary">
        {{ auth()->check() ? 'Ke Dashboard Utama' : 'Ke Halaman Beranda' }}
    </a>
@endsection
