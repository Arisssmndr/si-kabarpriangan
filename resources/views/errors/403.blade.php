@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses Tidak Diizinkan')
@section('message', 'Anda tidak memiliki hak akses untuk membuka halaman atau melakukan tindakan pada modul ini. Hubungi Administrator jika Anda memerlukan akses.')

@section('icon')
<svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
</svg>
@endsection

@section('actions')
    <button type="button" onclick="history.back()" class="btn btn-secondary">
        &larr; Kembali Sebelumnya
    </button>
    <a href="{{ auth()->check() ? url('/dashboard') : route('login') }}" class="btn btn-primary">
        {{ auth()->check() ? 'Ke Dashboard Utama' : 'Masuk ke Akun' }}
    </a>
@endsection
