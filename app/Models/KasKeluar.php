<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KasKeluar extends Model
{
    use HasFactory;

    protected $table = 'kas_keluars';

    protected $fillable = [
        'no_bkk',
        'jenis_dokumen',
        'shift_id',
        'tanggal_keluar',
        'tgl_transaksi',
        'no_bp_ref',
        'no_register_anggaran',
        'no_dp',
        'no_pr',
        'no_po',
        'no_pum',
        'kode_bagian',
        'kode_perkiraan',
        'nama_perkiraan',
        'diberikan_kepada',
        'nama_penerima',
        'kategori_beban',
        'kategori',
        'jumlah_keluar',
        'nominal_keluar',
        'metode_bayar',
        'no_cek',
        'is_tax_offset',
        'is_kasbon',
        'bp_id',
        'keterangan',
        'catatan_penolakan',
        'kasir_id',
        'user_id',
        'is_closed',
        'is_pulled_accounting',
        'status_tarik_akunting',
        'status_void',
        'void_by',
        'void_at',
        'alasan_void',
    ];

    protected $casts = [
        'tanggal_keluar'        => 'date',
        'tgl_transaksi'         => 'date',
        'jumlah_keluar'         => 'decimal:2',
        'nominal_keluar'        => 'decimal:2',
        'is_tax_offset'         => 'boolean',
        'is_kasbon'             => 'boolean',
        'is_closed'             => 'boolean',
        'is_pulled_accounting'  => 'boolean',
        'status_tarik_akunting' => 'boolean',
        'void_at'               => 'datetime',
    ];

    /**
     * User kasir pencatat realisasi pengeluaran
     */
    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id')->withDefault(function ($user, $kasKeluar) {
            return User::find($kasKeluar->user_id);
        });
    }

    /**
     * Shift kasir saat pengeluaran dicairkan
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(ShiftKasir::class, 'shift_id');
    }

    /**
     * Bukti Pengeluaran (BP) yang dicairkan
     */
    public function buktiPengeluaran(): BelongsTo
    {
        return $this->belongsTo(BuktiPengeluaran::class, 'bp_id');
    }

    protected static function booted()
    {
        static::saving(function ($model) {
            if (empty($model->nama_penerima) && !empty($model->diberikan_kepada)) {
                $model->nama_penerima = $model->diberikan_kepada;
            }
            if (empty($model->diberikan_kepada) && !empty($model->nama_penerima)) {
                $model->diberikan_kepada = $model->nama_penerima;
            }
            if (empty($model->nominal_keluar) && !empty($model->jumlah_keluar)) {
                $model->nominal_keluar = $model->jumlah_keluar;
            }
            if (empty($model->jumlah_keluar) && !empty($model->nominal_keluar)) {
                $model->jumlah_keluar = $model->nominal_keluar;
            }
            if (empty($model->tgl_transaksi) && !empty($model->tanggal_keluar)) {
                $model->tgl_transaksi = $model->tanggal_keluar;
            }
            if (empty($model->tanggal_keluar) && !empty($model->tgl_transaksi)) {
                $model->tanggal_keluar = $model->tgl_transaksi;
            }
            if (empty($model->user_id) && !empty($model->kasir_id)) {
                $model->user_id = $model->kasir_id;
            }
            if (empty($model->kasir_id) && !empty($model->user_id)) {
                $model->kasir_id = $model->user_id;
            }
            if (empty($model->kategori_beban) && !empty($model->kategori)) {
                $model->kategori_beban = $model->kategori;
            }
            if (empty($model->kategori) && !empty($model->kategori_beban)) {
                $model->kategori = match ($model->kategori_beban) {
                    'komisi_kh', 'insentif_ae', 'komisi_kh_insentif' => 'komisi_kh_insentif',
                    'bbm_armada', 'operasional_bbm' => 'operasional_bbm',
                    'redaksi' => 'redaksi',
                    default => 'umum',
                };
            }
        });
    }

    /**
     * Generator Nomor Bukti Kas Keluar (KO) Format DOS KAS.EXE
     * Format: KO-[TahunBulan][NoUrut]
     * Contoh: KO-2026100001 / KO-2026091551
     */
    public static function generateNoBkk(?string $kodeBagian = null, ?string $tanggal = null): string
    {
        $date = $tanggal ? Carbon::parse($tanggal) : Carbon::today();
        $year = $date->format('Y');
        $ym = $date->format('Ym');
        $cleanBagian = $kodeBagian !== null && trim($kodeBagian) !== ''
            ? str_pad(trim($kodeBagian), 2, '0', STR_PAD_LEFT)
            : null;
        $prefix = $cleanBagian ? "KO-{$cleanBagian}-{$ym}" : "KO-{$ym}";

        $existing = self::where(function ($q) use ($year, $prefix) {
                $q->where('no_bkk', 'like', "KO-%-{$year}%")
                  ->orWhere('no_bkk', 'like', "{$prefix}%")
                  ->orWhere('no_bkk', 'like', "BKK-{$prefix}%");
            })
            ->pluck('no_bkk');

        $maxSeq = 0;
        foreach ($existing as $no) {
            if (!$no) {
                continue;
            }
            if (preg_match('/^KO-(?:[0-9A-Z]+-)?' . $year . '\d{2}(\d{4,})$/', (string) $no, $m)) {
                $seq = (int) $m[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        return $prefix . sprintf('%04d', $maxSeq + 1);
    }

    /**
     * Get nama divisi resmi secara dinamis dari Master Kode Bagian Kas.
     */
    public function getNamaDivisiAttribute(): string
    {
        return KasBagianMaster::resolveNamaDivisi($this->kode_bagian);
    }
}

