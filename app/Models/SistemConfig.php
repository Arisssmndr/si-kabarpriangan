<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SistemConfig extends Model
{
    use HasFactory;

    protected $table = 'sistem_configs';

    protected $fillable = [
        'key',
        'value',
        'keterangan',
    ];

    /**
     * Ambil nilai config berdasarkan key dengan fallback default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $config = self::where('key', $key)->first();
        return $config !== null ? $config->value : $default;
    }

    /**
     * Simpan atau update konfigurasi.
     */
    public static function set(string $key, mixed $value, ?string $keterangan = null): self
    {
        return self::updateOrCreate(
            ['key' => $key],
            [
                'value' => (string) $value,
                'keterangan' => $keterangan ?? self::where('key', $key)->value('keterangan'),
            ]
        );
    }

    /**
     * Helper untuk mendapatkan PPN persen (default 12%).
     */
    public static function getPpnPersen(): float
    {
        return (float) self::get('ppn_persen', 12);
    }

    /**
     * Helper untuk jam cutoff harian koran (default 14:00).
     */
    public static function getJamCutoff(): string
    {
        return (string) self::get('jam_cutoff_iklan', '14:00');
    }

    /**
     * Cek apakah jam saat ini (Asia/Jakarta) sudah melewati jam cut-off.
     * Catatan: '00:00' atau '24:00' dimaknai sebagai batas akhir hari ini (jam 12 malam),
     * sehingga selama tanggal hari ini belum berganti, tidak dianggap lewat cut-off.
     */
    public static function hasTimePassed(string $cutoffTime, ?string $nowHm = null): bool
    {
        $cutoffTime = trim($cutoffTime);
        if ($cutoffTime === '' || $cutoffTime === '00:00' || $cutoffTime === '24:00') {
            return false;
        }
        $now = $nowHm ?? now('Asia/Jakarta')->format('H:i');
        return $now >= $cutoffTime;
    }

    /**
     * Cek apakah saat ini sudah melewati jam cutoff iklan harian.
     */
    public static function isPastCutoff(): bool
    {
        return self::hasTimePassed(self::getJamCutoff());
    }

    /**
     * Helper untuk jam cutoff harian sirkulasi koran (default 17:00 / jam 5 sore).
     */
    public static function getJamCutoffSirkulasi(): string
    {
        return (string) (self::get('sirkulasi_jam_cutoff') ?? self::get('jam_cutoff_sirkulasi', '17:00'));
    }

    /**
     * Helper untuk jam cutoff tutup kas harian Kasir (default 17:00).
     */
    public static function getJamCutoffKasir(): string
    {
        return (string) self::get('kasir_jam_cutoff', '17:00');
    }

    public static function isPastCutoffKasir(): bool
    {
        return self::hasTimePassed(self::getJamCutoffKasir());
    }

    /**
     * Cek apakah saat ini sudah melewati jam cutoff sirkulasi harian.
     */
    public static function isPastCutoffSirkulasi(): bool
    {
        return self::hasTimePassed(self::getJamCutoffSirkulasi());
    }
}
