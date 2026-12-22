<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agen extends Model
{
    use HasFactory;

    protected $table = 'agens';

    protected $fillable = [
        'kode_agen',
        'nama_agen',
        'kategori',
        'rute_kode',
        'wilayah',
        'kota',
        'alamat',
        'telepon',
        'saldo_piutang',
        'kode_coa_piutang',
        'kode_coa_uang_muka',
        'status',
    ];

    protected $casts = [
        'saldo_piutang' => 'decimal:2',
    ];

    /**
     * Seluruh setoran kasir dari agen ini
     */
    public function kasMasuks(): HasMany
    {
        return $this->hasMany(KasMasuk::class, 'ref_id')->where('tipe_transaksi', 'sirkulasi');
    }

    /**
     * Menghasilkan kode agen format AGN{YY}{0001} (contoh: AGN260001) yang reset ke 0001 setiap pergantian tahun.
     */
    public static function generateNextKodeAgen(?string $tahunDuaDigit = null): string
    {
        $yy = $tahunDuaDigit ?? now('Asia/Jakarta')->format('y');
        $prefix = 'AGN' . $yy;
        $maxSeq = 0;

        foreach (self::where('kode_agen', 'like', $prefix . '%')->pluck('kode_agen') as $kode) {
            $clean = trim((string) $kode);
            if (preg_match('/^' . preg_quote($prefix, '/') . '(\d{4})$/', $clean, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        $next = $maxSeq + 1;
        do {
            $candidate = $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (self::where('kode_agen', $candidate)->exists());

        return $candidate;
    }

    /**
     * Normalisasi input kode agen: kosong -> generate AGN{YY}{0001}, angka 1-4 digit -> AGN{YY}{zero-pad 4 digit}.
     */
    public static function resolveKodeAgen(?string $rawInput, ?string $tahunDuaDigit = null): string
    {
        $clean = strtoupper(trim((string) $rawInput));
        if ($clean === '') {
            return self::generateNextKodeAgen($tahunDuaDigit);
        }
        if (preg_match('/^\d{1,4}$/', $clean)) {
            $yy = $tahunDuaDigit ?? now('Asia/Jakarta')->format('y');
            return 'AGN' . $yy . str_pad($clean, 4, '0', STR_PAD_LEFT);
        }

        return $clean;
    }
}
