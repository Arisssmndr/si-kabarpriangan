<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Faktur;
use App\Models\PaketIklan;
use App\Models\Pelanggan;
use App\Models\PembayaranFaktur;
use App\Models\SirkulasiFakturBulanan;
use App\Models\TransaksiKoran;
use App\Models\TransaksiOnline;
use App\Models\TransaksiPriangan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class FakturSyncService
{
    /**
     * Sinkronisasi Transaksi Iklan (Koran / Online / TV) ke Buku Faktur Keuangan
     * Menjamin 1 Transaksi = 1 Nomor Faktur Resmi di seluruh sistem.
     */
    public static function syncFromTransaksi(object $transaksi, string $mediaType, ?bool $markPulled = null): ?Faktur
    {
        $userId = Auth::id() ?? 1;

        // 1. Ekstraksi Field Berdasarkan Tipe Media
        if ($mediaType === 'koran') {
            $noFaktur       = $transaksi->nofakturkoran;
            $namaPelanggan  = $transaksi->nama_pemasangkoran;
            $alamat         = $transaksi->alamat_pemasangkoran ?? '-';
            $telp           = $transaksi->pelanggan?->no_telp ?? '-';
            $tanggalFaktur  = $transaksi->tanggal_transaksikoran;
            $jatuhTempo     = $transaksi->jatuh_tempo_pembayaran ?: $transaksi->tanggal_transaksikoran;
            $salesNama      = $transaksi->sales_iklankoran;
            $totalTagihan   = (float) $transaksi->totaltagihan_transaksikoran;
            $totalTerbayar  = (float) $transaksi->jumlahbayar_transaksikoran;
            $sisaPiutang    = (float) $transaksi->piutang_transaksikoran;
            $kategoriForm   = $transaksi->kategori_form ?? 'Display';
            $catatan        = "Order Iklan Koran ({$kategoriForm}) - Edisi: " . ($transaksi->tanggal_muatkoran ?? '-');
        } elseif ($mediaType === 'online') {
            $noFaktur       = $transaksi->nofakturonline;
            $namaPelanggan  = $transaksi->nama_pemasangonline;
            $alamat         = $transaksi->alamat_pemasangonline ?? '-';
            $telp           = $transaksi->pelanggan?->no_telp ?? $transaksi->no_telp ?? '-';
            $tanggalFaktur  = $transaksi->tanggal_transaksionline;
            $jatuhTempo     = $transaksi->tanggal_transaksionline;
            $salesNama      = $transaksi->sales_iklanonline;
            $totalTagihan   = (float) $transaksi->totaltagihan_transaksionline;
            $totalTerbayar  = (float) $transaksi->jumlahbayar_transaksionline;
            $sisaPiutang    = (float) $transaksi->piutang_transaksionline;
            $platform       = is_array($transaksi->platforms_publikasi) ? implode(', ', $transaksi->platforms_publikasi) : ($transaksi->portal_iklanonline ?? 'Online');
            $catatan        = "Order Iklan Online ({$platform}) - Materi: " . ($transaksi->materi_iklan ?? '-');
        } elseif ($mediaType === 'paket') {
            $noFaktur       = $transaksi->nofaktur_paket;
            $namaPelanggan  = $transaksi->nama_pemasang;
            $alamat         = $transaksi->alamat_pemasang ?? '-';
            $telp           = $transaksi->pelanggan?->no_telp ?? $transaksi->telepon_pemasang ?? '-';
            $tanggalFaktur  = $transaksi->tanggal_transaksi;
            $jatuhTempo     = $transaksi->jatuh_tempo ?: $transaksi->tanggal_transaksi;
            $salesNama      = $transaksi->sales_nama;
            $totalTagihan   = (float) $transaksi->total_tagihan;
            $totalTerbayar  = (float) $transaksi->jumlah_bayar;
            $sisaPiutang    = (float) $transaksi->piutang;
            $mediaStr       = is_array($transaksi->media_terpilih) ? implode(' + ', $transaksi->media_terpilih) : 'Lintas Media';
            $catatan        = "Order Paket Iklan ({$mediaStr}) - " . ($transaksi->nama_paket ?: 'Paket Bundling');
        } else { // Priangan TV
            $noFaktur       = $transaksi->nofakturpriangan;
            $namaPelanggan  = $transaksi->nama_pemasangpriangan;
            $alamat         = $transaksi->alamat_pemasangpriangan ?? '-';
            $telp           = $transaksi->pelanggan?->no_telp ?? $transaksi->no_telp ?? '-';
            $tanggalFaktur  = $transaksi->tanggal_transaksipriangan;
            $jatuhTempo     = $transaksi->tanggal_transaksipriangan;
            $salesNama      = $transaksi->sales_iklanpriangan;
            $totalTagihan   = (float) $transaksi->totaltagihan_transaksipriangan;
            $totalTerbayar  = (float) $transaksi->jumlahbayar_transaksipriangan;
            $sisaPiutang    = (float) $transaksi->piutang_transaksipriangan;
            $catatan        = "Order Iklan Priangan TV - Materi: " . ($transaksi->materi_iklan ?? '-');
        }

        if (empty($noFaktur)) {
            return null;
        }

        // 2. Hubungkan atau Buat Master Customer di Keuangan (Sync dengan Pelanggan)
        $customer = Customer::where('nama_customer', $namaPelanggan)->first();
        if (!$customer) {
            $customer = Customer::create([
                'nama_customer' => $namaPelanggan,
                'no_telepon'    => $telp,
                'alamat'        => $alamat,
                'tipe'          => 'iklan',
            ]);
        }

        // 3. Status Pelunasan & Deteksi Faktur Susulan (Jika Terbit dari Memo Unlock Pasca Cut-Off)
        $status = ($sisaPiutang <= 0) ? 'lunas' : (($totalTerbayar > 0) ? 'cicilan' : 'belum_bayar');

        $tipeFaktur = 'reguler';
        if ($mediaType === 'koran' && !empty($transaksi->tanggal_muatkoran)) {
            $hasMemoSusulan = \App\Models\MemoUnlock::whereDate('tanggal_target', $transaksi->tanggal_muatkoran)
                ->whereIn('status_akuntansi', \App\Models\MemoUnlock::approvedAccountingStatuses())
                ->forDivision('iklan')
                ->exists();
            if ($hasMemoSusulan) {
                $tipeFaktur = 'susulan';
            }
        }
        if (($transaksi->kategori_form ?? '') === 'BONUS') {
            $tipeFaktur = 'bonus';
        }

        // 4. Update atau Create Faktur Resmi Keuangan
        $fakturPayload = [
            'customer_id'    => $customer->id,
            'kategori'       => 'iklan',
            'tipe_faktur'    => $tipeFaktur,
            'tanggal_faktur' => $tanggalFaktur,
            'jatuh_tempo'    => $jatuhTempo,
            'total_tagihan'  => $totalTagihan,
            'total_terbayar' => $totalTerbayar,
            'sisa_piutang'   => $sisaPiutang,
            'status'         => $status,
            'created_by'     => $userId,
            'catatan'        => $catatan,
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('faktur', 'sales_nama')) {
            $fakturPayload['sales_nama'] = $salesNama;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('faktur', 'status_bayar')) {
            $fakturPayload['status_bayar'] = ($status === 'lunas') ? 'lunas' : 'belum';
        }
        if ($markPulled !== null && \Illuminate\Support\Facades\Schema::hasColumn('faktur', 'is_pulled_akuntansi')) {
            $fakturPayload['is_pulled_akuntansi'] = $markPulled;
            $fakturPayload['pulled_at'] = $markPulled ? Carbon::now() : null;
        }

        $faktur = Faktur::updateOrCreate(
            ['no_faktur' => $noFaktur],
            $fakturPayload
        );

        // 5. Catat atau perbarui Pembayaran ke tabel pembayaran_faktur
        if ($faktur) {
            $pembayaran = PembayaranFaktur::where('faktur_id', $faktur->id)->first();
            if ($totalTerbayar > 0) {
                if (!$pembayaran) {
                    $kwitansiNo = 'KW-' . date('Ym') . '-' . str_pad($faktur->id, 4, '0', STR_PAD_LEFT);
                    PembayaranFaktur::create([
                        'no_kwitansi'         => $kwitansiNo,
                        'faktur_id'           => $faktur->id,
                        'penugasan_inkaso_id' => null,
                        'tanggal_bayar'       => $tanggalFaktur,
                        'nominal_bayar'       => $totalTerbayar,
                        'metode_bayar'        => 'tunai',
                        'tipe_bayar'          => ($status === 'lunas') ? 'lunas_langsung' : 'dp_titipan',
                        'diterima_oleh'       => $userId,
                        'catatan'             => 'Penerimaan awal order di loket iklan',
                    ]);
                } else {
                    $pembayaran->update([
                        'nominal_bayar' => $totalTerbayar,
                        'tipe_bayar'    => ($status === 'lunas') ? 'lunas_langsung' : 'dp_titipan',
                    ]);
                }
            } elseif ($pembayaran && $totalTerbayar == 0) {
                $pembayaran->delete();
            }
        }

        // 6. Sinkronisasi QR Code Pembayaran di Muka (Koran / Online / Priangan TV)
        FakturQrService::generate($transaksi, $mediaType, $userId);

        return $faktur;
    }

    public static function syncFromPaketIklan(object $paket, ?bool $markPulled = null): ?Faktur
    {
        return static::syncFromTransaksi($paket, 'paket', $markPulled);
    }

    /**
     * Sinkronisasi pembatalan transaksi ke Buku Faktur Keuangan
     */
    public static function cancelFaktur(string $noFaktur, string $alasan = ''): bool
    {
        FakturQrService::batalkanByNoFaktur($noFaktur, "Transaksi dibatalkan: {$alasan}");

        $faktur = Faktur::where('no_faktur', $noFaktur)->first();
        if (!$faktur) {
            return false;
        }

        $faktur->update([
            'status'       => 'batal',
            'status_bayar' => 'batal',
            'sisa_piutang' => 0,
            'catatan'      => trim($faktur->catatan . " [DIBATALKAN: {$alasan}]"),
        ]);

        return true;
    }

    /**
     * Hapus faktur draft jika transaksi belum memiliki pembayaran dan dihapus
     */
    public static function deleteFaktur(string $noFaktur): bool
    {
        FakturQrService::batalkanByNoFaktur($noFaktur, 'Faktur dihapus');

        $faktur = Faktur::where('no_faktur', $noFaktur)->first();
        if ($faktur && $faktur->total_terbayar <= 0) {
            $faktur->pembayaran()->delete();
            return (bool) $faktur->delete();
        }

        return false;
    }

    /**
     * Sinkronisasi balik pelunasan/cicilan dari Faktur (Kasir/Faktur/Inkaso) ke tabel sumber transaksi
     * agar saat Akuntansi menarik pembayaran (`syncFakturFromLatestSource`), angka Faktur tidak tertimpa nilai lama.
     */
    public static function syncPaymentBackToSource(Faktur $faktur): void
    {
        $noFaktur = (string) $faktur->no_faktur;
        if ($noFaktur === '') {
            return;
        }

        $terbayar = (float) $faktur->total_terbayar;
        $sisa     = (float) $faktur->sisa_piutang;
        $isLunas  = $sisa <= 0 || strtolower((string) $faktur->status) === 'lunas';

        if ($koran = TransaksiKoran::where('nofakturkoran', $noFaktur)->first()) {
            $tagihanKoran = (float) ($koran->totaltagihan_transaksikoran ?: $faktur->total_tagihan);
            $koran->jumlahbayar_transaksikoran = $terbayar;
            $koran->piutang_transaksikoran     = max(0, $tagihanKoran - $terbayar);
            $koran->status_order               = $koran->piutang_transaksikoran <= 0 ? 'Lunas' : 'Menunggu_Bayar';
            if (Schema::hasColumn($koran->getTable(), 'siap_cair_kh_insentif')) {
                $koran->siap_cair_kh_insentif = $koran->piutang_transaksikoran <= 0;
            }
            $koran->save();
            return;
        }

        if ($online = TransaksiOnline::where('nofakturonline', $noFaktur)->first()) {
            $tagihanOnl = (float) ($online->totaltagihan_transaksionline ?: $faktur->total_tagihan);
            $online->jumlahbayar_transaksionline = $terbayar;
            $online->piutang_transaksionline     = max(0, $tagihanOnl - $terbayar);
            if (Schema::hasColumn($online->getTable(), 'siap_cair_kh_insentif')) {
                $online->siap_cair_kh_insentif = $online->piutang_transaksionline <= 0;
            }
            $online->save();
            return;
        }

        if ($tv = TransaksiPriangan::where('nofakturpriangan', $noFaktur)->first()) {
            $tagihanTv = (float) ($tv->totaltagihan_transaksipriangan ?: $faktur->total_tagihan);
            $tv->jumlahbayar_transaksipriangan = $terbayar;
            $tv->piutang_transaksipriangan     = max(0, $tagihanTv - $terbayar);
            if (Schema::hasColumn($tv->getTable(), 'siap_cair_kh_insentif')) {
                $tv->siap_cair_kh_insentif = $tv->piutang_transaksipriangan <= 0;
            }
            $tv->save();
            return;
        }

        if ($paket = PaketIklan::where('nofaktur_paket', $noFaktur)->first()) {
            $tagihanPkt = (float) ($paket->total_tagihan ?: $faktur->total_tagihan);
            $paket->jumlah_bayar = (int) round($terbayar);
            $paket->piutang      = (int) max(0, round($tagihanPkt - $terbayar));
            $paket->status_order = $paket->piutang <= 0 ? 'Lunas' : 'Proses';
            $paket->save();
            return;
        }

        if ($fBulanan = SirkulasiFakturBulanan::where('no_faktur', $noFaktur)->first()) {
            $tagihanSirk = (float) ($fBulanan->total_tagihan_bersih ?: $faktur->total_tagihan);
            $sisaSirk    = max(0, $tagihanSirk - $terbayar);
            $fBulanan->update([
                'total_terbayar'    => $terbayar,
                'sisa_piutang'      => $sisaSirk,
                'status_pembayaran' => $isLunas ? 'lunas' : ($terbayar > 0 ? 'sebagian' : 'belum_lunas'),
                'tanggal_lunas'     => $isLunas ? ($fBulanan->tanggal_lunas ?: Carbon::now()) : null,
            ]);
        }
    }
}
