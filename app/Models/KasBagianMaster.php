<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class KasBagianMaster extends Model
{
    use HasFactory;

    protected $table = 'kas_bagian_masters';

    protected $fillable = [
        'kode_bagian',
        'nama_bagian',
        'nama_divisi',
        'divisi_aliases',
        'arah',
        'kode_gab_ki',
        'kode_gab_ko',
        'default_coa_kode',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    private static ?array $runtimeRows = null;

    protected static function booted(): void
    {
        static::saved(fn () => self::clearRuntimeCache());
        static::deleted(fn () => self::clearRuntimeCache());
    }

    public static function clearRuntimeCache(): void
    {
        self::$runtimeRows = null;
    }

    public static function defaultDefinitions(): array
    {
        return [
            ['kode_bagian' => '01', 'nama_bagian' => 'Pembayaran & Beban Iklan', 'nama_divisi' => 'Divisi Iklan', 'divisi_aliases' => 'iklan,pemasaran iklan', 'arah' => 'BOTH', 'kode_gab_ki' => 'BY_I', 'kode_gab_ko' => 'TR_L', 'default_coa_kode' => '1.00.04.01.01.01'],
            ['kode_bagian' => '02', 'nama_bagian' => 'Setoran & Ongkos Sirkulasi', 'nama_divisi' => 'Divisi Sirkulasi', 'divisi_aliases' => 'sirkulasi,koran,distribusi', 'arah' => 'BOTH', 'kode_gab_ki' => 'BY_S', 'kode_gab_ko' => 'TR_L', 'default_coa_kode' => '1.00.04.01.01.00'],
            ['kode_bagian' => '03', 'nama_bagian' => 'Umum & Sarana / Prasarana', 'nama_divisi' => 'Divisi Umum', 'divisi_aliases' => 'umum,sdm,sarana,prasarana', 'arah' => 'KO', 'kode_gab_ki' => 'TR_L', 'kode_gab_ko' => 'TR_L', 'default_coa_kode' => null],
            ['kode_bagian' => '04', 'nama_bagian' => 'Akuntansi & Audit GL', 'nama_divisi' => 'Divisi Akuntansi', 'divisi_aliases' => 'akuntansi,accounting', 'arah' => 'KO', 'kode_gab_ki' => 'TR_L', 'kode_gab_ko' => 'TR_L', 'default_coa_kode' => null],
            ['kode_bagian' => '05', 'nama_bagian' => 'Keuangan & Pajak PPh 23', 'nama_divisi' => 'Bidang Keuangan', 'divisi_aliases' => 'keuangan,pajak,pph23', 'arah' => 'BOTH', 'kode_gab_ki' => 'TR_L', 'kode_gab_ko' => 'TR_L', 'default_coa_kode' => null],
            ['kode_bagian' => '06', 'nama_bagian' => 'Redaksi & Liputan Dinas', 'nama_divisi' => 'Divisi Redaksi', 'divisi_aliases' => 'redaksi,wartawan,peliputan', 'arah' => 'KO', 'kode_gab_ki' => 'TR_L', 'kode_gab_ko' => 'TR_L', 'default_coa_kode' => null],
            ['kode_bagian' => '07', 'nama_bagian' => 'Pimpinan & Direksi', 'nama_divisi' => 'Divisi Pimpinan', 'divisi_aliases' => 'pimpinan,direksi', 'arah' => 'KO', 'kode_gab_ki' => 'TR_L', 'kode_gab_ko' => 'TR_L', 'default_coa_kode' => null],
            ['kode_bagian' => '09', 'nama_bagian' => 'Mutasi Kas & Bank (Tarik/Setor)', 'nama_divisi' => 'Bidang Keuangan', 'divisi_aliases' => 'bank,setor bank,tarik bank,kas bank', 'arah' => 'BOTH', 'kode_gab_ki' => 'TR_B', 'kode_gab_ko' => 'TR_B', 'default_coa_kode' => '1.00.01.01.01.00'],
            ['kode_bagian' => '14', 'nama_bagian' => 'Penerimaan & Pengeluaran Lainnya', 'nama_divisi' => 'Lainnya & Koran Sisa', 'divisi_aliases' => 'lainnya,koran sisa,cashback,insidentil', 'arah' => 'BOTH', 'kode_gab_ki' => 'TR_L', 'kode_gab_ko' => 'TR_L', 'default_coa_kode' => '7.00.01.01.02'],
            ['kode_bagian' => '17', 'nama_bagian' => 'Pembayaran Hutang Pajak (PPN)', 'nama_divisi' => 'Pajak Negara (PPN)', 'divisi_aliases' => 'ppn,pajak ppn,wapu,faktur pajak', 'arah' => 'KO', 'kode_gab_ki' => 'TR_L', 'kode_gab_ko' => 'TR_L', 'default_coa_kode' => '2.00.03.01.01.00.01'],
            ['kode_bagian' => '18', 'nama_bagian' => 'Hubungan Usaha & Ongkos Cetak', 'nama_divisi' => 'Hubungan Usaha', 'divisi_aliases' => 'cetak,percetakan,hubungan usaha', 'arah' => 'KO', 'kode_gab_ki' => 'TR_L', 'kode_gab_ko' => 'TR_L', 'default_coa_kode' => '5.00.01.01.01'],
        ];
    }

    public static function ensureSeeded(): void
    {
        if (!Schema::hasTable('kas_bagian_masters')) {
            return;
        }

        if (self::count() > 0) {
            return;
        }

        $now = now();
        $rows = [];
        foreach (self::defaultDefinitions() as $def) {
            $rows[] = array_merge($def, [
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        self::insert($rows);
        self::clearRuntimeCache();
    }

    public static function cachedAll(): array
    {
        if (self::$runtimeRows !== null) {
            return self::$runtimeRows;
        }

        if (!Schema::hasTable('kas_bagian_masters')) {
            self::$runtimeRows = collect(self::defaultDefinitions())
                ->keyBy('kode_bagian')
                ->all();
            return self::$runtimeRows;
        }

        self::ensureSeeded();

        self::$runtimeRows = self::where('is_active', true)
            ->orderBy('kode_bagian')
            ->get()
            ->mapWithKeys(fn (self $row) => [$row->kode_bagian => $row->toArray()])
            ->all();

        return self::$runtimeRows;
    }

    public static function resolveByKode(?string $kodeBagian): ?array
    {
        $clean = str_pad(trim((string) $kodeBagian), 2, '0', STR_PAD_LEFT);
        $rows = self::cachedAll();
        return $rows[$clean] ?? ($rows[trim((string) $kodeBagian)] ?? null);
    }

    public static function resolveNamaDivisi(?string $kodeBagian): string
    {
        $found = self::resolveByKode($kodeBagian);
        if ($found && !empty($found['nama_divisi'])) {
            return (string) $found['nama_divisi'];
        }
        if (!empty($kodeBagian) && !is_numeric($kodeBagian)) {
            return 'Divisi ' . $kodeBagian;
        }
        return 'Divisi Umum';
    }

    public static function resolveKodeByDivisi(?string $divisi, string $fallback = '03'): string
    {
        $needle = strtolower(trim((string) $divisi));
        if ($needle === '') {
            return $fallback;
        }

        foreach (self::cachedAll() as $kode => $row) {
            $aliases = array_filter(array_map('trim', explode(',', strtolower((string) ($row['divisi_aliases'] ?? '')))));
            foreach ($aliases as $alias) {
                if ($needle === $alias || str_contains($needle, $alias)) {
                    return (string) $kode;
                }
            }
        }

        return $fallback;
    }
}
