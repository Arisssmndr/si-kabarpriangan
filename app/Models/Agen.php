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
        'induk_agen',
        'rute_kode',
        'wilayah',
        'alamat',
        'telepon',
        'jatah_default',
        'plafon_piutang',
        'saldo_piutang',
        'kode_coa_piutang',
        'kode_coa_uang_muka',
        'status',
    ];

    protected $casts = [
        'jatah_default'  => 'integer',
        'plafon_piutang' => 'decimal:2',
        'saldo_piutang'  => 'decimal:2',
    ];

    /**
     * Seluruh setoran kasir dari agen ini
     */
    public function kasMasuks(): HasMany
    {
        return $this->hasMany(KasMasuk::class, 'ref_id')->where('tipe_transaksi', 'sirkulasi');
    }

    /**
     * Menghasilkan kode agen 4 digit berurutan dimulai dari 0001, 0002, dst.
     */
    public static function generateNextKodeAgen(): string
    {
        $maxSeq = 0;

        foreach (self::pluck('kode_agen') as $kode) {
            $clean = trim((string) $kode);
            if (preg_match('/^\d{4}$/', $clean)) {
                $num = (int) $clean;
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        $next = $maxSeq + 1;
        do {
            $candidate = str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (self::where('kode_agen', $candidate)->exists());

        return $candidate;
    }

    /**
     * Normalisasi input kode agen: kosong -> generate 4 digit berurutan, angka < 4 digit -> zero-pad 4 digit.
     */
    public static function resolveKodeAgen(?string $rawInput): string
    {
        $clean = trim((string) $rawInput);
        if ($clean === '') {
            return self::generateNextKodeAgen();
        }
        if (preg_match('/^\d{1,3}$/', $clean)) {
            return str_pad($clean, 4, '0', STR_PAD_LEFT);
        }

        return $clean;
    }
}
