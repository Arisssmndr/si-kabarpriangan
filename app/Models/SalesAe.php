<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesAe extends Model
{
    use HasFactory;

    protected $table = 'sales_ae';

    protected $fillable = [
        'kode_ae',
        'nama_ae',
        'jenis_kode',
        'user_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function transaksis()
    {
        return $this->hasMany(TransaksiKoran::class, 'sales_ae_id');
    }

    /**
     * Generate kode unik standar DBMS untuk Sales/AE (AE0001, AE0002, ...)
     */
    public static function generateNextCode(): string
    {
        $maxNum = 0;
        foreach (self::pluck('kode_ae') as $existing) {
            if (preg_match('/^AE(\d+)$/i', (string) $existing, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $nextNum = max($maxNum + 1, self::count() + 1);
        $candidate = 'AE' . sprintf('%04d', $nextNum);

        while (self::where('kode_ae', $candidate)->exists()) {
            $nextNum++;
            $candidate = 'AE' . sprintf('%04d', $nextNum);
        }

        return $candidate;
    }
}
