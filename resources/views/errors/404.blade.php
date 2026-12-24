@extends('errors.layout')

@section('code', '404')
@section('title', 'Halaman Tidak Ditemukan')
@section('message', 'Maaf, halaman atau tautan yang Anda tuju tidak ditemukan, sudah dipindahkan, atau alamat URL yang dimasukkan kurang tepat.')

@section('icon')
<svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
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
