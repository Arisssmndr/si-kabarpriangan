<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AkunPerkiraan extends Model
{
    use HasFactory;

    protected $table = 'akun_perkiraan';

    protected $fillable = [
        'kode_bidang',
        'nama_bidang',
        'kode_perkiraan',
        'kode_induk',
        'nama_perkiraan',
        'kepala',
        'level',
        'kategori',
        'saldo_normal',
        'saldo_awal',
        'saldo_awal_tanggal',
        'rab',
        'realisasi',
        'sisa_rab',
        'entitas',
        'status_aktif',
        'is_header',
        'deskripsi',
    ];

    protected $casts = [
        'kepala'             => 'integer',
        'level'              => 'integer',
        'saldo_awal'         => 'decimal:2',
        'saldo_awal_tanggal' => 'date',
        'rab'                => 'decimal:2',
        'realisasi'          => 'decimal:2',
        'sisa_rab'           => 'decimal:2',
        'status_aktif'       => 'boolean',
        'is_header'          => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $akun) {
            $kode = trim((string) $akun->kode_perkiraan);
            if ($kode !== '') {
                if (empty($akun->level) || $akun->isDirty('kode_perkiraan')) {
                    $akun->level = static::deriveLevelFromKode($kode);
                }
                if ($akun->kode_induk === null || $akun->isDirty('kode_perkiraan')) {
                    $akun->kode_induk = static::deriveParentKodeFromKode($kode);
                }
                if (!array_key_exists('is_header', $akun->getAttributes()) || $akun->getAttribute('is_header') === null) {
                    $akun->is_header = static::deriveIsHeaderFromKode($kode, $akun->nama_perkiraan);
                }
            }
        });
    }

    public static function deriveLevelFromKode(string $kode): int
    {
        $clean = trim($kode, ". \t\n\r\0\x0B");
        if ($clean === '') {
            return 1;
        }
        $segments = array_values(array_filter(explode('.', $clean), static fn ($s) => $s !== ''));
        return max(1, min(9, count($segments) ?: 1));
    }

    public static function deriveDotCountFromKode(string $kode): int
    {
        return max(0, static::deriveLevelFromKode($kode) - 1);
    }

    public static function deriveParentKodeFromKode(string $kode): ?string
    {
        $clean = trim($kode, ". \t\n\r\0\x0B");
        $segments = array_values(array_filter(explode('.', $clean), static fn ($s) => $s !== ''));
        if (count($segments) <= 1) {
            return null;
        }
        array_pop($segments);
        return implode('.', $segments);
    }

    public static function deriveIsHeaderFromKode(string $kode, ?string $nama = null): bool
    {
        $clean = trim($kode, ". \t\n\r\0\x0B");
        if ($clean === '99') {
            return false;
        }
        $level = static::deriveLevelFromKode($clean);
        return $level <= 4 || trim((string) $nama) === '-';
    }

    public static function levelRoleMap(): array
    {
        return [
            1 => 'Kelompok Utama (Header)',
            2 => 'Golongan Akun (Header)',
            3 => 'Sub-Golongan (Header)',
            4 => 'Pos Bidang / Jenis (Header)',
            5 => 'Kontrol Umum (Kas / Beban)',
            6 => 'Akun Bank / Layanan / Media',
            7 => 'Sub-Ledger Entitas / Pajak',
            8 => 'Rincian Operasional Bidang',
            9 => 'Sub-Rincian Komponen Detail',
        ];
    }

    public function getLevelRoleLabelAttribute(): string
    {
        $lvl = (int) ($this->level ?: static::deriveLevelFromKode((string) $this->kode_perkiraan));
        return static::levelRoleMap()[$lvl] ?? 'Akun Detail';
    }

    public function getTipePostableLabelAttribute(): string
    {
        return $this->is_header ? 'Header (Ringkasan)' : 'Detail (Transaksi)';
    }

    public static function deriveKepalaFromKode(string $kode): int
    {
        $first = (int) substr(trim($kode), 0, 1);
        return ($first >= 1 && $first <= 9) ? $first : 6;
    }

    public static function deriveSaldoNormalFromKode(string $kode): string
    {
        $clean = trim($kode);
        if (str_starts_with($clean, '1.00.11') || str_starts_with($clean, '1.00.04.09')) {
            return 'kredit'; // Kontra-aset (Akumulasi Penyusutan & Penyisihan Piutang)
        }
        if (str_starts_with($clean, '4.00.05')) {
            return 'debet'; // Kontra-pendapatan (Retur / Diskon Penjualan)
        }

        $kepala = static::deriveKepalaFromKode($clean);
        return in_array($kepala, [2, 3, 4, 7], true) ? 'kredit' : 'debet';
    }

    public function getBidangSingkatAttribute(): string
    {
        $nama = trim((string) ($this->nama_bidang ?? ''));
        if ($nama === '') {
            return '-';
        }

        return trim((string) preg_replace('/^BIDANG\s+\d+\s*[-:]?\s*/i', '', $nama)) ?: $nama;
    }

    /**
     * Ambil daftar bidang unik per kode_bidang (1 entri per kode_bidang meski variasi nama_bidang berbeda).
     */
    public static function getDistinctBidang()
    {
        return static::query()
            ->whereNotNull('kode_bidang')
            ->orderBy('kode_bidang')
            ->orderBy('id')
            ->get(['kode_bidang', 'nama_bidang'])
            ->unique('kode_bidang')
            ->values();
    }

    public function getTipeAkunLabelAttribute(): string
    {
        $kode = (string) $this->kode_perkiraan;
        if (str_starts_with($kode, '1.00.00')) {
            return 'Kas';
        }
        if (str_starts_with($kode, '1.00.01')) {
            return 'Kas & Bank';
        }
        if (str_starts_with($kode, '1.00.04')) {
            return 'Piutang Usaha';
        }
        if (str_starts_with($kode, '1.')) {
            return 'Aset';
        }
        if (str_starts_with($kode, '2.00.03')) {
            return 'Utang Pajak';
        }
        if (str_starts_with($kode, '2.')) {
            return 'Kewajiban / Utang';
        }
        if (str_starts_with($kode, '3.')) {
            return 'Ekuitas / Modal';
        }
        if (str_starts_with($kode, '4.')) {
            return 'Pendapatan Usaha';
        }
        if (str_starts_with($kode, '5.')) {
            return 'Beban Pokok & Redaksi';
        }
        if (str_starts_with($kode, '6.')) {
            return 'Beban Operasional';
        }
        if (str_starts_with($kode, '7.')) {
            return 'Pendapatan Lain-lain';
        }
        if (str_starts_with($kode, '8.')) {
            return 'Beban Lain-lain';
        }
        if ($kode === '99' || str_starts_with($kode, '9')) {
            return 'Koreksi / Penyesuaian';
        }

        return 'Akun Umum';
    }

    public function jurnalDetails()
    {
        return $this->hasMany(JurnalUmumDetail::class, 'akun_perkiraan_id');
    }

    /**
     * Scope akun khusus entitas Kabar Priangan (memfilter Mitra Dialog/Cirebon)
     */
    public function scopeKabarPriangan($query)
    {
        return $query->where('entitas', 'Kabar Priangan');
    }

    public function scopeAktif($query)
    {
        return $query->where('status_aktif', true);
    }

    public function scopeDetailPostable($query)
    {
        return $query->where('is_header', false);
    }

    public function scopeHeader($query)
    {
        return $query->where('is_header', true);
    }
}

