<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JurnalUmum extends Model
{
    use HasFactory;

    protected $table = 'jurnal_umum';

    protected $fillable = [
        'no_jurnal',
        'no_urut_jurnal',
        'tanggal',
        'tanggal_entry',
        'tipe',
        'sumber',
        'kode_jurnal_gab',
        'jurnal_id_kode',
        'referensi',
        'source_type',
        'source_id',
        'keterangan',
        'total_debet',
        'total_kredit',
        'is_balanced',
        'status',
        'user_id',
        'reversed_by_jurnal_id',
        'reversal_of_jurnal_id',
        'approved_by',
        'approved_at',
        'approval_notes',
    ];

    protected $casts = [
        'tanggal'        => 'date',
        'tanggal_entry'  => 'date',
        'no_urut_jurnal' => 'integer',
        'jurnal_id_kode' => 'integer',
        'total_debet'    => 'decimal:2',
        'total_kredit'   => 'decimal:2',
        'is_balanced'    => 'boolean',
        'approved_at'    => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $jurnal) {
            if (empty($jurnal->tanggal_entry)) {
                if ($jurnal->status === 'posted') {
                    $jurnal->tanggal_entry = $jurnal->approved_at
                        ? \Carbon\Carbon::parse($jurnal->approved_at)->toDateString()
                        : now()->toDateString();
                } else {
                    $jurnal->tanggal_entry = $jurnal->created_at
                        ? \Carbon\Carbon::parse($jurnal->created_at)->toDateString()
                        : now()->toDateString();
                }
            }

            if (empty($jurnal->no_urut_jurnal) && !empty($jurnal->no_jurnal)) {
                $jurnal->no_urut_jurnal = static::extractNoUrutFromNoJurnal($jurnal->no_jurnal);
            }

            if (empty($jurnal->kode_jurnal_gab)) {
                $jurnal->kode_jurnal_gab = static::deriveKodeGab(
                    $jurnal->sumber,
                    $jurnal->tipe,
                    $jurnal->referensi
                );
            }

            if (empty($jurnal->jurnal_id_kode)) {
                $jurnal->jurnal_id_kode = static::resolveJurnalIdFromGab($jurnal->kode_jurnal_gab);
            }
        });
    }

    public static function extractNoUrutFromNoJurnal(?string $noJurnal): ?int
    {
        if (!empty($noJurnal) && preg_match('/(\d+)$/', (string) $noJurnal, $m)) {
            return (int) $m[1];
        }
        return null;
    }

    public static function deriveKodeGab(?string $sumber, ?string $tipe, ?string $referensi, ?string $kodeBagian = null): string
    {
        if ($tipe === 'pembalik') {
            return 'REV';
        }

        $fromMaster = JurnalGabMaster::resolveFromReferensi($referensi, $kodeBagian);
        if ($fromMaster !== null) {
            return $fromMaster;
        }

        if ($sumber === 'iklan') {
            return 'JP_I';
        }
        if ($sumber === 'sirkulasi') {
            return 'JP_S';
        }
        if ($tipe === 'memorial') {
            return 'MEM';
        }
        return 'TR_L';
    }

    public static function gabCatalog(): array
    {
        $result = [];
        foreach (JurnalGabMaster::cachedAll() as $kode => $row) {
            $result[$kode] = [
                'label'                     => $row['nama_gab'] ?? $kode,
                'jurnal_id'                 => (int) ($row['jurnal_id_kode'] ?? 4),
                'buku'                      => $row['buku_nama'] ?: 'Jurnal Umum',
                'referensi_prefixes'        => $row['referensi_prefixes'] ?? '',
                'format_keterangan'         => $row['format_keterangan'] ?? '',
                'format_keterangan_tahunan' => $row['format_keterangan_tahunan'] ?? '',
            ];
        }
        return $result;
    }

    public static function gabLabelMap(): array
    {
        return array_map(static fn (array $cfg) => $cfg['label'], static::gabCatalog());
    }

    public static function resolveJurnalIdFromGab(?string $gab): int
    {
        $row = JurnalGabMaster::resolveByKode($gab);
        return (int) ($row['jurnal_id_kode'] ?? 4);
    }

    /**
     * Format keterangan ringkas jurnal berdasarkan template di Master GAB (tanpa hardcode kalimat panjang).
     */
    public static function formatKeteranganStandar(string $kodeGab, array $vars = [], bool $isTahunan = false): string
    {
        $row = JurnalGabMaster::resolveByKode($kodeGab);
        $template = $isTahunan
            ? ($row['format_keterangan_tahunan'] ?? $row['format_keterangan'] ?? '')
            : ($row['format_keterangan'] ?? '');

        if (trim((string) $template) === '') {
            $template = strtoupper($kodeGab) . ' {dd-mm-yyyy}';
        }

        $tgl = !empty($vars['tanggal']) ? \Carbon\Carbon::parse($vars['tanggal']) : now();
        $periodeYm = (string) ($vars['periode'] ?? $tgl->format('Y-m'));
        $bulanSingkatMap = [
            1 => 'JAN', 2 => 'FEB', 3 => 'MAR', 4 => 'APR',
            5 => 'MEI', 6 => 'JUN', 7 => 'JUL', 8 => 'AGU',
            9 => 'SEP', 10 => 'OKT', 11 => 'NOV', 12 => 'DES',
        ];
        try {
            $dtPeriode = preg_match('/^\d{4}-\d{2}$/', $periodeYm)
                ? \Carbon\Carbon::parse($periodeYm . '-01')
                : $tgl;
        } catch (\Throwable) {
            $dtPeriode = $tgl;
        }

        $replacements = [
            '{dd-mm-yyyy}' => $tgl->format('d-m-Y'),
            '{dd/mm/yy}'   => $tgl->format('d/m/y'),
            '{YYYY}'       => (string) ($vars['tahun'] ?? $dtPeriode->format('Y')),
            '{PERIODE}'    => $periodeYm,
            '{BULAN_TAHUN}' => static::formatBulanTahunId($dtPeriode->format('Y-m')),
            '{MMM_YYYY}'   => ($bulanSingkatMap[(int) $dtPeriode->month] ?? strtoupper($dtPeriode->format('M'))) . ' ' . $dtPeriode->format('Y'),
            '{no_jurnal}'  => (string) ($vars['no_jurnal'] ?? ''),
            '{ref}'        => (string) ($vars['ref'] ?? ''),
            '{pihak}'      => (string) ($vars['pihak'] ?? ''),
        ];

        return trim((string) preg_replace('/\s+/', ' ', strtr($template, $replacements)));
    }

    public static function formatBulanTahunId(string $periodeYm): string
    {
        $bulanMap = [
            1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL',
            5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS',
            9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER',
        ];
        try {
            $dt = \Carbon\Carbon::parse($periodeYm . '-01');
            return ($bulanMap[(int) $dt->month] ?? strtoupper($dt->format('F'))) . ' ' . $dt->format('Y');
        } catch (\Throwable) {
            return strtoupper($periodeYm);
        }
    }

    public function source()
    {
        return $this->morphTo();
    }

    public function getNoJurnalBatchAttribute(): string
    {
        return $this->tanggal ? $this->tanggal->format('d-m') : '-';
    }

    public function getNojrlFormattedAttribute(): string
    {
        $seq = $this->no_urut_jurnal ?: (static::extractNoUrutFromNoJurnal($this->no_jurnal) ?? 0);
        return str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function getEffectiveTanggalEntryAttribute()
    {
        return $this->tanggal_entry ?? ($this->approved_at ? $this->approved_at->toDateString() : ($this->created_at ? $this->created_at->toDateString() : $this->tanggal));
    }

    public function details()
    {
        return $this->hasMany(JurnalUmumDetail::class, 'jurnal_umum_id')->orderBy('urutan');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reversedBy()
    {
        return $this->belongsTo(self::class, 'reversed_by_jurnal_id');
    }

    public function reversalOf()
    {
        return $this->belongsTo(self::class, 'reversal_of_jurnal_id');
    }

    /**
     * Generate Nomor Jurnal Urut Standar berbasis Master GAB (Race-Safe): {KODE_GAB}/YYYY/MM/XXXX
     * Reset nomor urut ke 0001 setiap pergantian bulan per masing-masing GAB.
     */
    public static function generateNomorJurnal(?string $date = null, ?string $kodeGab = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $gabRow = JurnalGabMaster::resolveByKode($kodeGab ?: 'TR_L');
        $gabPrefix = strtoupper(trim((string) ($gabRow['kode_gab'] ?? ($kodeGab ?: 'TR_L'))));
        $prefix = $gabPrefix . '/' . $d->format('Y/m') . '/';

        $last = self::where('no_jurnal', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('no_jurnal')
            ->orderByDesc('id')
            ->first();

        $seq = 1;
        if ($last && preg_match('/(\d+)$/', $last->no_jurnal, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}

