<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ========================================================
// STANDAR KEAMANAN AREA 1: JADWAL PENCADANGAN OTOMATIS
// ========================================================
// Backup Harian Pkl 00:00 WIB
Schedule::command('backup:database --frequency=daily')
    ->dailyAt('00:00')
    ->name('sikapri_backup_daily') 
    ->withoutOverlapping();

// Backup Mingguan Setiap Minggu Pkl 01:00 WIB
Schedule::command('backup:database --frequency=weekly')
    ->weeklyOn(0, '01:00')
    ->name('sikapri_backup_weekly')
    ->withoutOverlapping();

// Backup Bulanan Setiap Awal Bulan Pkl 02:00 WIB
Schedule::command('backup:database --frequency=monthly')
    ->monthlyOn(1, '02:00')
    ->name('sikapri_backup_monthly')
    ->withoutOverlapping();

// ========================================================
// DIVISI SIRKULASI: TUTUP DATA PENJUALAN HARIAN OTOMATIS
// ========================================================
// Auto-Cutoff Harian Berjalan Dinamis Mengecek Jam Cut-Off yang Diatur Admin di Sistem
Schedule::command('sirkulasi:auto-tutup-harian')
    ->everyFiveMinutes()
    ->name('sikapri_sirkulasi_auto_tutup_harian')
    ->withoutOverlapping();

// ========================================================
// AKUNTANSI: AUTO-TARIK PENJUALAN IKLAN KE GL (HYBRID ENTERPRISE)
// ========================================================
// Auto-tarik berjalan berkala mengecek jam cutoff dinamis yang diatur Admin Iklan
Schedule::command('accounting:auto-tarik-penjualan-iklan')
    ->everyFiveMinutes()
    ->name('sikapri_accounting_auto_tarik_penjualan_iklan')
    ->withoutOverlapping();

// ========================================================
// AKUNTANSI: AUTO-TARIK PEMBAYARAN KASIR KE GL (HYBRID ENTERPRISE)
// ========================================================
// Berjalan berkala untuk shift kasir yang sudah Tutup Kas (Closing) & tidak sedang Buka Data
Schedule::command('accounting:auto-tarik-pembayaran-kasir')
    ->everyFiveMinutes()
    ->name('sikapri_accounting_auto_tarik_pembayaran_kasir')
    ->withoutOverlapping();
