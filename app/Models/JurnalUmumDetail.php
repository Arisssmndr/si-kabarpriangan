<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JurnalUmumDetail extends Model
{
    use HasFactory;

    protected $table = 'jurnal_umum_detail';

    protected $fillable = [
        'jurnal_umum_id',
        'akun_perkiraan_id',
        'kode_bidang',
        'kode_perkiraan',
        'nomor_bukti',
        'tanggal_transaksi',
        'nama_perkiraan',
        'partner_nama',
        'debet',
        'kredit',
        'keterangan_baris',
        'urutan',
        'no_jurnal_baris',
        'kode_gab_baris',
        'source_type',
        'source_id',
    ];

    protected $casts = [
        'tanggal_transaksi' => 'date',
        'debet'             => 'decimal:2',
        'kredit'            => 'decimal:2',
        'urutan'            => 'integer',
        'no_jurnal_baris'   => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $detail) {
            $kode = trim((string) $detail->kode_perkiraan);
            if ($kode === '') {
                throw new \RuntimeException('Posting jurnal ditolak: Kode perkiraan wajib diisi dari Master Bagan Akun (COA).');
            }

            if (!\Illuminate\Support\Facades\Schema::hasTable('akun_perkiraan') || !AkunPerkiraan::exists()) {
                return;
            }

            $akun = null;
            if (!empty($detail->kode_bidang)) {
                $akun = AkunPerkiraan::where('kode_perkiraan', $kode)
                    ->where('kode_bidang', $detail->kode_bidang)
                    ->first();
            }
            if (!$akun) {
                $akun = AkunPerkiraan::where('kode_perkiraan', $kode)->first();
            }

            if (!$akun) {
                throw new \RuntimeException("Posting jurnal ditolak: Kode perkiraan [{$kode}] tidak terdaftar pada Master Bagan Akun (COA).");
            }

            if (!$akun->status_aktif) {
                throw new \RuntimeException("Posting jurnal ditolak: Akun perkiraan [{$kode}] {$akun->nama_perkiraan} berstatus nonaktif.");
            }

            if ($akun->is_header) {
                throw new \RuntimeException("Posting jurnal ditolak: Akun perkiraan [{$kode}] {$akun->nama_perkiraan} merupakan akun induk (Header) dan tidak dapat digunakan untuk transaksi.");
            }

            $detail->akun_perkiraan_id = $akun->id;
            if (empty($detail->kode_bidang)) {
                $detail->kode_bidang = $akun->kode_bidang;
            }
            if (empty(trim((string) $detail->nama_perkiraan)) || $detail->nama_perkiraan === 'Akun Perkiraan') {
                $detail->nama_perkiraan = $akun->nama_perkiraan;
            }
        });
    }

    public function jurnal()
    {
        return $this->belongsTo(JurnalUmum::class, 'jurnal_umum_id');
    }

    public function akun()
    {
        return $this->belongsTo(AkunPerkiraan::class, 'akun_perkiraan_id');
    }

    public function akunPerkiraan()
    {
        return $this->belongsTo(AkunPerkiraan::class, 'akun_perkiraan_id');
    }

    public function source()
    {
        return $this->morphTo();
    }

    public function getEffectiveTanggalTransaksiAttribute()
    {
        return $this->tanggal_transaksi ?? $this->jurnal?->tanggal;
    }

    public function getNoJurnalBatchAttribute(): string
    {
        $tgl = $this->effective_tanggal_transaksi;
        return $tgl ? \Carbon\Carbon::parse($tgl)->format('d-m') : '-';
    }

    public function getEffectiveNomorBuktiAttribute(): string
    {
        return (string) ($this->nomor_bukti ?: ($this->jurnal?->referensi ?: ($this->jurnal?->no_jurnal ?? '-')));
    }

    public function getNojrlFormattedAttribute(): string
    {
        $seq = $this->no_jurnal_baris ?: ($this->jurnal?->no_urut_jurnal ?? 0);
        return str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function getEffectiveGabAttribute(): string
    {
        return (string) ($this->kode_gab_baris ?: ($this->jurnal?->kode_jurnal_gab ?: 'TR_L'));
    }

    public function getEffectiveKeteranganAttribute(): string
    {
        return (string) ($this->keterangan_baris ?: ($this->jurnal?->keterangan ?? '-'));
    }

    /**
     * Resolve nama Pemasang / Agen / Pembayar / Vendor (Sub-ledger Partner) secara relasional.
     */
    public function getEffectivePartnerAttribute(): ?string
    {
        if (!empty($this->partner_nama)) {
            return trim((string) $this->partner_nama);
        }

        $src = ($this->source_type && $this->source_id) ? $this->source : null;
        if ($src) {
            $fromSource = match ($this->source_type) {
                Faktur::class                 => $src->customer?->nama_customer,
                TransaksiKoran::class         => $src->nama_pemasangkoran,
                TransaksiOnline::class        => $src->nama_pemasangonline,
                TransaksiPriangan::class      => $src->nama_pemasangpriangan,
                SirkulasiFakturBulanan::class => $src->nama_agen ?: $src->agen?->nama_agen,
                Agen::class                   => $src->nama_agen,
                KasMasuk::class               => $src->terima_dari ?: $src->nama_pembayar,
                KasKeluar::class              => $src->diberikan_kepada ?: $src->nama_penerima,
                VendorTagihan::class          => $src->nama_vendor,
                VendorPembayaran::class       => $src->tagihan?->nama_vendor,
                KoreksiPiutang::class         => $src->pemasang,
                Kasbon::class                 => $src->nama_pemohon,
                default                       => null,
            };

            if (!empty($fromSource)) {
                return trim((string) $fromSource);
            }
        }

        $ket = trim((string) ($this->keterangan_baris ?: ''));
        if ($ket !== '' && !str_starts_with($ket, 'Pembalik:') && !str_contains($ket, 'Jurnal Penutup')) {
            if (preg_match('/^(?:IKL|SIRK|Nota Kredit|Pelunasan AP|BAPR|CN)\b.+?\s-\s(.+)$/u', $ket, $m)) {
                return trim($m[1]);
            }
            if (preg_match('/^BAPR Retur Koran\s+(.+?)\s*\(/u', $ket, $m)) {
                return trim($m[1]);
            }
            if (preg_match('/^Tagihan Vendor\s+(.+?)\s*\(/u', $ket, $m)) {
                return trim($m[1]);
            }
        }

        return null;
    }
}

