<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KategoriMedia extends Model
{
    use HasFactory;

    protected $table = 'kategori_media';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke paket-paket jenis iklan dalam kategori ini
     */
    public function jenisIklan()
    {
        return $this->hasMany(JenisIklan::class, 'kategori_media_id');
    }

    /**
     * Prefix standar 3 huruf untuk kode jenis iklan:
     * KRN -> CTK, ONL -> ONL, PTV -> PTV
     */
    public function getJenisPrefix(): string
    {
        $kode = strtoupper(trim((string) $this->kode));

        return match (true) {
            in_array($kode, ['KRN', 'CTK', 'KORAN', 'CETAK'], true) || str_contains($kode, 'KORAN') => 'CTK',
            in_array($kode, ['ONL', 'ONLINE'], true) || str_contains($kode, 'ONLINE') => 'ONL',
            in_array($kode, ['PTV', 'TV'], true) || str_contains($kode, 'TV') => 'PTV',
            default => str_pad(substr($kode, 0, 3), 3, 'X'),
        };
    }

    /**
     * Otomatis membuat kode jenis iklan baru berurutan secara global (tidak reset per saluran)
     * Contoh: CTK001, ONL002, PTV003, dst. (panjang seragam 6 karakter)
     */
    public function generateNextJenisCode(): string
    {
        $prefix = $this->getJenisPrefix();

        $maxNum = 0;
        foreach (JenisIklan::pluck('kode_jenis') as $existingCode) {
            if (preg_match('/^(?:CTK|ONL|PTV|KRN)(\d+)$/i', (string) $existingCode, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $nextNum = max($maxNum + 1, JenisIklan::count() + 1);
        $candidate = $prefix . sprintf('%03d', $nextNum);

        while (JenisIklan::where('kode_jenis', $candidate)->exists()) {
            $nextNum++;
            $candidate = $prefix . sprintf('%03d', $nextNum);
        }

        return $candidate;
    }
}
