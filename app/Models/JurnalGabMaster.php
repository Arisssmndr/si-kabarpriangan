<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class JurnalGabMaster extends Model
{
    use HasFactory;

    protected $table = 'jurnal_gab_masters';

    protected $fillable = [
        'kode_gab',
        'nama_gab',
        'jurnal_id_kode',
        'buku_nama',
        'referensi_prefixes',
        'sumber_default',
        'format_keterangan',
        'format_keterangan_tahunan',
        'is_active',
    ];

    protected $casts = [
        'jurnal_id_kode' => 'integer',
        'is_active'      => 'boolean',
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
            [
                'kode_gab'                  => 'JP_I',
                'nama_gab'                  => 'Jurnal Penjualan Iklan',
                'jurnal_id_kode'            => 4,
                'buku_nama'                 => 'Jurnal Umum Penjualan',
                'referensi_prefixes'        => 'MUAT/',
                'sumber_default'            => 'iklan',
                'format_keterangan'         => 'IKL {dd-mm-yyyy}',
                'format_keterangan_tahunan' => null,
            ],
            [
                'kode_gab'                  => 'JP_S',
                'nama_gab'                  => 'Jurnal Penjualan Sirkulasi',
                'jurnal_id_kode'            => 4,
                'buku_nama'                 => 'Jurnal Umum Penjualan',
                'referensi_prefixes'        => 'SIRK-',
                'sumber_default'            => 'sirkulasi',
                'format_keterangan'         => 'SIRK {BULAN_TAHUN}',
                'format_keterangan_tahunan' => null,
            ],
            [
                'kode_gab'                  => 'BY_I',
                'nama_gab'                  => 'Penerimaan Kas Iklan',
                'jurnal_id_kode'            => 4,
                'buku_nama'                 => 'Jurnal Penerimaan Kas Iklan',
                'referensi_prefixes'        => 'KAS-IKL,KI-01',
                'sumber_default'            => 'kasir',
                'format_keterangan'         => 'BY IKL {dd-mm-yyyy}',
                'format_keterangan_tahunan' => null,
            ],
            [
                'kode_gab'                  => 'BY_S',
                'nama_gab'                  => 'Penerimaan Kas Sirkulasi',
                'jurnal_id_kode'            => 4,
                'buku_nama'                 => 'Jurnal Penerimaan Kas Sirkulasi',
                'referensi_prefixes'        => 'SETOR-SIRK,KI-02',
                'sumber_default'            => 'sirkulasi',
                'format_keterangan'         => 'BY SIRK {dd-mm-yyyy}',
                'format_keterangan_tahunan' => null,
            ],
            [
                'kode_gab'                  => 'TR_B',
                'nama_gab'                  => 'Mutasi Kas & Bank',
                'jurnal_id_kode'            => 4,
                'buku_nama'                 => 'Jurnal Kas & Bank',
                'referensi_prefixes'        => 'REKON-,KI-09,KO-09,MUTASI-KASBANK',
                'sumber_default'            => 'kasir',
                'format_keterangan'         => 'BANK {dd-mm-yyyy}',
                'format_keterangan_tahunan' => null,
            ],
            [
                'kode_gab'                  => 'TR_L',
                'nama_gab'                  => 'Transaksi Kas & Beban',
                'jurnal_id_kode'            => 4,
                'buku_nama'                 => 'Jurnal Pengeluaran & Lainnya',
                'referensi_prefixes'        => 'KI-14,KO-',
                'sumber_default'            => 'kasir',
                'format_keterangan'         => 'KAS {dd-mm-yyyy}',
                'format_keterangan_tahunan' => null,
            ],
            [
                'kode_gab'                  => 'CN_I',
                'nama_gab'                  => 'Nota Kredit Iklan',
                'jurnal_id_kode'            => 4,
                'buku_nama'                 => 'Jurnal Umum Penyesuaian',
                'referensi_prefixes'        => 'CN-IKL',
                'sumber_default'            => 'iklan',
                'format_keterangan'         => 'CN IKL {PERIODE}',
                'format_keterangan_tahunan' => null,
            ],
            [
                'kode_gab'                  => 'CN_S',
                'nama_gab'                  => 'Retur / CN Sirkulasi',
                'jurnal_id_kode'            => 4,
                'buku_nama'                 => 'Jurnal Umum Penyesuaian',
                'referensi_prefixes'        => 'CN-SIR,BAPR-',
                'sumber_default'            => 'sirkulasi',
                'format_keterangan'         => 'CN SIRK {BULAN_TAHUN}',
                'format_keterangan_tahunan' => null,
            ],
            [
                'kode_gab'                  => 'MEM',
                'nama_gab'                  => 'Jurnal Memorial',
                'jurnal_id_kode'            => 4,
                'buku_nama'                 => 'Jurnal Umum Memorial',
                'referensi_prefixes'        => 'MEM-',
                'sumber_default'            => 'manual',
                'format_keterangan'         => 'MEM {dd-mm-yyyy}',
                'format_keterangan_tahunan' => null,
            ],
            [
                'kode_gab'                  => 'CLS',
                'nama_gab'                  => 'Jurnal Penutup',
                'jurnal_id_kode'            => 4,
                'buku_nama'                 => 'Jurnal Umum Penutup',
                'referensi_prefixes'        => 'CLOSE-',
                'sumber_default'            => 'manual',
                'format_keterangan'         => 'TUTUP BLN {MMM_YYYY}',
                'format_keterangan_tahunan' => 'TUTUP THN {YYYY}',
            ],
            [
                'kode_gab'                  => 'REV',
                'nama_gab'                  => 'Jurnal Pembalik',
                'jurnal_id_kode'            => 4,
                'buku_nama'                 => 'Jurnal Umum Pembalik',
                'referensi_prefixes'        => 'REV-',
                'sumber_default'            => 'manual',
                'format_keterangan'         => 'BALIK {no_jurnal}',
                'format_keterangan_tahunan' => null,
            ],
        ];
    }

    public static function ensureSeeded(): void
    {
        if (!Schema::hasTable('jurnal_gab_masters')) {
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

        if (!Schema::hasTable('jurnal_gab_masters')) {
            self::$runtimeRows = collect(self::defaultDefinitions())
                ->keyBy('kode_gab')
                ->all();
            return self::$runtimeRows;
        }

        self::ensureSeeded();

        self::$runtimeRows = self::where('is_active', true)
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (self $row) => [strtoupper($row->kode_gab) => $row->toArray()])
            ->all();

        return self::$runtimeRows;
    }

    public static function resolveByKode(?string $kodeGab): ?array
    {
        if (empty($kodeGab)) {
            return null;
        }
        $rows = self::cachedAll();
        return $rows[strtoupper(trim($kodeGab))] ?? null;
    }

    public static function resolveFromReferensi(?string $referensi, ?string $kodeBagian = null): ?string
    {
        $refUpper = strtoupper(trim((string) $referensi));
        if ($refUpper !== '') {
            foreach (self::cachedAll() as $kodeGab => $row) {
                $prefixes = array_filter(array_map('trim', explode(',', strtoupper((string) ($row['referensi_prefixes'] ?? '')))));
                foreach ($prefixes as $prefix) {
                    if ($prefix !== '' && str_starts_with($refUpper, $prefix)) {
                        return $kodeGab;
                    }
                }
            }
        }

        if (!empty($kodeBagian)) {
            $bagian = KasBagianMaster::resolveByKode($kodeBagian);
            if ($bagian && !empty($bagian['kode_gab_ki']) && str_starts_with($refUpper, 'KI')) {
                return $bagian['kode_gab_ki'];
            }
            if ($bagian && !empty($bagian['kode_gab_ko']) && str_starts_with($refUpper, 'KO')) {
                return $bagian['kode_gab_ko'];
            }
        }

        return null;
    }
}
