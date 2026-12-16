<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KoreksiPiutang extends Model
{
    use HasFactory;

    protected $table = 'koreksi_piutang';

    protected $fillable = [
        'no_bukti',
        'jenis',
        'media_type',
        'kategori_alasan',
        'tanggal_koreksi',
        'periode_tagihan',
        'faktur_id',
        'no_faktur',
        'no_order',
        'kode_perkiraan',
        'nama_entitas',
        'alamat',
        'nilai_penjualan',
        'jumlah_koreksi',
        'dpp_koreksi',
        'ppn_koreksi',
        'saldo_setelah_koreksi',
        'kirim_langganan_eks',
        'terjual_langganan_eks',
        'harga_langganan',
        'nominal_koreksi_langganan',
        'eksemplar_langganan',
        'kirim_eceran_eks',
        'terjual_eceran_eks',
        'harga_eceran',
        'nominal_koreksi_eceran',
        'eksemplar_eceran',
        'harga_koran',
        'keterangan',
        'jurnal_umum_id',
        'user_id',
    ];

    protected $casts = [
        'tanggal_koreksi'           => 'date',
        'nilai_penjualan'           => 'decimal:2',
        'jumlah_koreksi'            => 'decimal:2',
        'dpp_koreksi'               => 'decimal:2',
        'ppn_koreksi'               => 'decimal:2',
        'saldo_setelah_koreksi'     => 'decimal:2',
        'kirim_langganan_eks'       => 'integer',
        'terjual_langganan_eks'     => 'integer',
        'harga_langganan'           => 'decimal:2',
        'nominal_koreksi_langganan' => 'decimal:2',
        'eksemplar_langganan'       => 'integer',
        'kirim_eceran_eks'          => 'integer',
        'terjual_eceran_eks'        => 'integer',
        'harga_eceran'              => 'decimal:2',
        'nominal_koreksi_eceran'    => 'decimal:2',
        'eksemplar_eceran'          => 'integer',
        'harga_koran'               => 'decimal:2',
    ];

    public function jurnal()
    {
        return $this->belongsTo(JurnalUmum::class, 'jurnal_umum_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Compatibility accessors
    public function getNomorBuktiAttribute(): ?string
    {
        return $this->no_bukti;
    }

    public function getNoReferensiAttribute(): ?string
    {
        return $this->no_faktur;
    }

    public function getTanggalAttribute(): ?string
    {
        return $this->tanggal_koreksi?->format('Y-m-d');
    }

    public function getNominalKoreksiAttribute(): float
    {
        return (float) ($this->jumlah_koreksi ?? 0);
    }

    public function getAlasanAttribute(): ?string
    {
        return $this->keterangan;
    }

    public function getMediaLabelAttribute(): string
    {
        return match (strtolower((string) ($this->media_type ?? ''))) {
            'koran'  => 'Koran Cetak',
            'online' => 'Iklan Online',
            'tv'     => 'Priangan TV',
            'paket'  => 'Paket Lintas Media',
            default  => ($this->jenis === 'sirkulasi' ? 'Sirkulasi Koran' : 'Iklan Umum'),
        };
    }

    public function getKategoriAlasanLabelAttribute(): string
    {
        return match ((string) ($this->kategori_alasan ?? '')) {
            'KOMPLAIN_CETAK' => 'Komplain Kualitas Cetak / Naskah',
            'GAGAL_TAYANG'   => 'Gagal Tayang / Batal Sebagian',
            'DISKON_SUSULAN' => 'Diskon Khusus Kebijakan Direksi',
            'REVISI_TARIF'   => 'Koreksi Perhitungan Tarif',
            'HAPUS_PIUTANG'  => 'Pemutihan Piutang Macet (Bad Debt)',
            default          => $this->kategori_alasan ?: 'Penyesuaian Operasional',
        };
    }

    public function fakturUniversal()
    {
        return $this->belongsTo(Faktur::class, 'no_faktur', 'no_faktur');
    }

    public function getKodeAkunDebetAttribute(): string
    {
        $acct = app(\App\Services\AccountingService::class);
        $key = ($this->jenis === 'sirkulasi') ? 'retur_sirkulasi' : 'retur_iklan';

        return $acct->getMappedAccount($key)['kode'];
    }

    public function getKodeAkunKreditAttribute(): string
    {
        if (!empty($this->kode_perkiraan)) {
            return $this->kode_perkiraan;
        }

        $acct = app(\App\Services\AccountingService::class);
        $key = ($this->jenis === 'sirkulasi') ? 'piutang_sirkulasi' : 'piutang_iklan';

        return $acct->getMappedAccount($key)['kode'];
    }

    public function fakturIklan()
    {
        return $this->belongsTo(TransaksiKoran::class, 'faktur_id');
    }

    public function fakturKoran()
    {
        return $this->belongsTo(TransaksiKoran::class, 'faktur_id');
    }

    /**
     * Generate No Bukti Urut: CN-IKL-YYYYXXXX atau CN-SIR-YYYYXXXX
     */
    public static function generateNoBukti(string $jenis, ?string $date = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $year = $d->format('Y');
        $tag = ($jenis === 'sirkulasi') ? 'SIR' : 'IKL';
        $prefix = "CN-{$tag}-{$year}";

        $last = self::where('no_bukti', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $seq = 1;
        if ($last && preg_match('/(\d{4})$/', $last->no_bukti, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}

