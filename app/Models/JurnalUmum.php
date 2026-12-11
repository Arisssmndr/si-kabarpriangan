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
        $refUpper = strtoupper((string) $referensi);
        if ($tipe === 'pembalik' || str_starts_with($refUpper, 'REV-')) {
            return 'REV';
        }
        if (str_starts_with($refUpper, 'CLOSE-')) {
            return 'CLS';
        }
        if (str_starts_with($refUpper, 'CN-IKL')) {
            return 'CN_I';
        }
        if (str_starts_with($refUpper, 'CN-SIR') || str_starts_with($refUpper, 'BAPR-')) {
            return 'CN_S';
        }
        if (str_starts_with($refUpper, 'MUAT/')) {
            return 'JP_I';
        }
        if (str_starts_with($refUpper, 'SIRK-')) {
            return 'JP_S';
        }
        if (str_starts_with($refUpper, 'KAS-IKL') || str_starts_with($refUpper, 'KI-01') || $kodeBagian === '01') {
            return 'BY_I';
        }
        if (str_starts_with($refUpper, 'SETOR-SIRK') || str_starts_with($refUpper, 'KI-02') || $kodeBagian === '02') {
            return 'BY_S';
        }
        if (str_starts_with($refUpper, 'REKON-') || str_starts_with($refUpper, 'KI-09') || str_starts_with($refUpper, 'KO-09') || $kodeBagian === '09') {
            return 'TR_B';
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
        return [
            'JP_I' => ['label' => 'Jurnal Penjualan Iklan', 'jurnal_id' => 4, 'buku' => 'Jurnal Umum Penjualan'],
            'JP_S' => ['label' => 'Jurnal Penjualan Sirkulasi', 'jurnal_id' => 4, 'buku' => 'Jurnal Umum Penjualan'],
            'BY_I' => ['label' => 'Penerimaan Kas Iklan', 'jurnal_id' => 1, 'buku' => 'Buku Kas Masuk'],
            'BY_S' => ['label' => 'Penerimaan Kas Sirkulasi', 'jurnal_id' => 1, 'buku' => 'Buku Kas Masuk'],
            'TR_B' => ['label' => 'Mutasi Kas & Bank', 'jurnal_id' => 3, 'buku' => 'Buku Bank'],
            'TR_L' => ['label' => 'Transaksi Kas & Beban', 'jurnal_id' => 2, 'buku' => 'Buku Kas Keluar'],
            'CN_I' => ['label' => 'Nota Kredit Iklan', 'jurnal_id' => 4, 'buku' => 'Jurnal Umum Penyesuaian'],
            'CN_S' => ['label' => 'Retur / CN Sirkulasi', 'jurnal_id' => 4, 'buku' => 'Jurnal Umum Penyesuaian'],
            'MEM'  => ['label' => 'Jurnal Memorial', 'jurnal_id' => 4, 'buku' => 'Jurnal Umum Memorial'],
            'CLS'  => ['label' => 'Jurnal Penutup', 'jurnal_id' => 4, 'buku' => 'Jurnal Umum Penutup'],
            'REV'  => ['label' => 'Jurnal Pembalik', 'jurnal_id' => 4, 'buku' => 'Jurnal Umum Pembalik'],
        ];
    }

    public static function gabLabelMap(): array
    {
        return array_map(static fn (array $cfg) => $cfg['label'], static::gabCatalog());
    }

    public static function resolveJurnalIdFromGab(?string $gab): int
    {
        $catalog = static::gabCatalog();
        $code = strtoupper((string) $gab);
        return (int) ($catalog[$code]['jurnal_id'] ?? 4);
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
     * Generate Nomor Jurnal Urut Standar (Race-Safe): JU/YYYY/MM/XXXX
     */
    public static function generateNomorJurnal(?string $date = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $prefix = 'JU/' . $d->format('Y/m') . '/';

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

