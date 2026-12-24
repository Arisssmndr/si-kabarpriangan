<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KopKota extends Model
{
    use HasFactory;

    protected $table = 'kop_kota';

    protected $fillable = [
        'kode',
        'nomor_halaman',
        'nama_penempatan',
        'wilayah_biro',
        'surcharge_persen',
        'is_active',
    ];

    protected $casts = [
        'nomor_halaman'    => 'integer',
        'surcharge_persen' => 'decimal:2',
        'is_active'        => 'boolean',
    ];

    public function transaksis()
    {
        return $this->hasMany(TransaksiKoran::class, 'kop_kota_id');
    }

    /**
     * Generate kode unik standar DBMS untuk Kop Kota (KOP001, KOP002, ...)
     */
    public static function generateNextCode(): string
    {
        $maxNum = 0;
        foreach (self::pluck('kode') as $existing) {
            if (preg_match('/^KOP(\d+)$/i', (string) $existing, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $nextNum = max($maxNum + 1, self::count() + 1);
        $candidate = 'KOP' . sprintf('%03d', $nextNum);

        while (self::where('kode', $candidate)->exists()) {
            $nextNum++;
            $candidate = 'KOP' . sprintf('%03d', $nextNum);
        }

        return $candidate;
    }
}
