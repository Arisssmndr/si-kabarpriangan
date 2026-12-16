<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Faktur;
use App\Models\KasMasuk;
use App\Models\PaketIklan;
use App\Models\Pelanggan;
use App\Models\PembayaranFaktur;
use App\Models\SistemConfig;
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
     * Sinkronisasi Transaksi Iklan (Koran / Online / TV / Paket) ke Buku Faktur Keuangan.
     * Menjamin 1 Transaksi Mandiri = 1 Faktur Resmi, dan 1 Paket Multi-Kanal = 1 Induk Faktur Paket
     * yang menampung rincian faktur Koran, Online, dan Priangan TV beserta bonus multi-terbit.
     */
    public static function syncFromTransaksi(object $transaksi, string $mediaType, ?bool $markPulled = null): ?Faktur
    {
        $userId = Auth::id() ?? 1;

        // Jika transaksi anak merupakan bagian dari PaketIklan (nomor faktur anak berbeda dari faktur induk paket),
        // arahkan sinkronisasi ke Induk PaketIklan agar Keuangan menagih 1 Faktur Paket terpadu.
        if (in_array($mediaType, ['koran', 'online', 'tv', 'priangan'], true) && !empty($transaksi->paket_id)) {
            $parentPaket = PaketIklan::find($transaksi->paket_id);
            $childFakturNo = $mediaType === 'koran'
                ? ($transaksi->nofakturkoran ?? null)
                : ($mediaType === 'online' ? ($transaksi->nofakturonline ?? null) : ($transaksi->nofakturpriangan ?? null));
            if ($parentPaket && !empty($parentPaket->nofaktur_paket) && $parentPaket->nofaktur_paket !== $childFakturNo) {
                return static::syncFromTransaksi($parentPaket, 'paket', $markPulled);
            }
        }

        $defaultDueDays = max(1, (int) SistemConfig::get('iklan_jatuh_tempo_hari', 14));
        $brutto = 0.0;
        $diskonPersen = 0.0;
        $diskonNominal = 0.0;
        $netto = 0.0;
        $ppnNominal = 0.0;
        $materaiNominal = 0.0;
        $rincianBiaya = [];

        // 1. Ekstraksi Field Berdasarkan Tipe Media
        if ($mediaType === 'koran') {
            $noFaktur       = $transaksi->nofakturkoran;
            $namaPelanggan  = $transaksi->nama_pemasangkoran;
            $alamat         = $transaksi->alamat_pemasangkoran ?? '-';
            $telp           = $transaksi->pelanggan?->no_telp ?? '-';
            $tanggalFaktur  = $transaksi->tanggal_transaksikoran;
            $jatuhTempo     = $transaksi->jatuh_tempo_pembayaran
                ?: ($tanggalFaktur ? Carbon::parse($tanggalFaktur)->addDays($defaultDueDays)->toDateString() : now()->addDays($defaultDueDays)->toDateString());
            $salesNama      = $transaksi->sales_iklankoran;
            $totalTagihan   = (float) $transaksi->totaltagihan_transaksikoran;
            $totalTerbayar  = (float) $transaksi->jumlahbayar_transaksikoran;
            $sisaPiutang    = (float) $transaksi->piutang_transaksikoran;
            $kategoriForm   = $transaksi->kategori_form ?? 'Display';
            $qtyCtk         = max(1, (int) ($transaksi->total_muatkoran ?? 1));
            $hargaDasar     = (float) ($transaksi->harga_transaksikoran ?? 0);
            $brutto         = $hargaDasar > 0 ? $hargaDasar : $totalTagihan;
            $diskonNominal  = (float) ($transaksi->diskon_transaksikoran ?? 0);
            $diskonPersen   = (float) ($transaksi->diskon_persen ?? ($brutto > 0 ? round(($diskonNominal / $brutto) * 100, 2) : 0));
            $ppnNominal     = (float) ($transaksi->ppn_transaksikoran ?? 0);
            $materaiNominal = (float) ($transaksi->materai ?? 0);
            $netto          = max(0.0, $totalTagihan - $ppnNominal - $materaiNominal);
            $bonusLabel     = $qtyCtk > 1 ? " ({$qtyCtk}x Terbit: 1 Bernilai + " . ($qtyCtk - 1) . " Bonus Terpadu)" : '';
            $catatan        = "Order Iklan Koran ({$kategoriForm}){$bonusLabel} - Edisi: " . ($transaksi->tanggal_muatkoran ?? '-');
            $rincianBiaya[] = [
                'item'     => trim(($transaksi->produk_jasa ? $transaksi->produk_jasa . ' - ' : '') . "Iklan Koran ({$kategoriForm}){$bonusLabel}"),
                'qty'      => $qtyCtk,
                'harga'    => $brutto,
                'subtotal' => $totalTagihan,
                'no_faktur_kanal' => $noFaktur,
            ];
        } elseif ($mediaType === 'online') {
            $noFaktur       = $transaksi->nofakturonline;
            $namaPelanggan  = $transaksi->nama_pemasangonline;
            $alamat         = $transaksi->alamat_pemasangonline ?? '-';
            $telp           = $transaksi->pelanggan?->no_telp ?? $transaksi->no_telp ?? '-';
            $tanggalFaktur  = $transaksi->tanggal_transaksionline;
            $jatuhTempo     = $tanggalFaktur ? Carbon::parse($tanggalFaktur)->addDays($defaultDueDays)->toDateString() : now()->addDays($defaultDueDays)->toDateString();
            $salesNama      = $transaksi->sales_iklanonline;
            $totalTagihan   = (float) $transaksi->totaltagihan_transaksionline;
            $totalTerbayar  = (float) $transaksi->jumlahbayar_transaksionline;
            $sisaPiutang    = (float) $transaksi->piutang_transaksionline;
            $qtyOnl         = max(1, (int) ($transaksi->total_muatiklanonline ?? 1));
            $brutto         = (float) ($transaksi->nilai_brutto ?? ($transaksi->harga_transaksionline * $qtyOnl));
            $diskonNominal  = (float) ($transaksi->diskon_transaksionline ?? 0);
            $diskonPersen   = $brutto > 0 ? round(($diskonNominal / $brutto) * 100, 2) : 0.0;
            $ppnNominal     = (float) ($transaksi->ppn_transaksionline ?? 0);
            $netto          = max(0.0, $totalTagihan - $ppnNominal);
            $platform       = is_array($transaksi->platforms_publikasi) ? implode(', ', $transaksi->platforms_publikasi) : ($transaksi->portal_iklanonline ?? 'Online');
            $catatan        = "Order Iklan Online ({$platform}) - Materi: " . ($transaksi->materi_iklan ?? '-');
            $rincianBiaya[] = [
                'item'     => "Iklan Online ({$platform})",
                'qty'      => $qtyOnl,
                'harga'    => (float) ($transaksi->harga_transaksionline ?? 0),
                'subtotal' => $totalTagihan,
                'no_faktur_kanal' => $noFaktur,
            ];
        } elseif ($mediaType === 'paket') {
            $transaksi->loadMissing(['transaksiCetak', 'transaksiOnline', 'transaksiTv', 'pelanggan']);
            $noFaktur       = $transaksi->nofaktur_paket;
            $namaPelanggan  = $transaksi->nama_pemasang;
            $alamat         = $transaksi->alamat_pemasang ?? '-';
            $telp           = $transaksi->pelanggan?->no_telp ?? $transaksi->telepon_pemasang ?? '-';
            $tanggalFaktur  = $transaksi->tanggal_transaksi;
            $jatuhTempo     = $transaksi->jatuh_tempo
                ?: ($tanggalFaktur ? Carbon::parse($tanggalFaktur)->addDays($defaultDueDays)->toDateString() : now()->addDays($defaultDueDays)->toDateString());
            $salesNama      = $transaksi->sales_nama;
            $totalTagihan   = (float) $transaksi->total_tagihan;
            $totalTerbayar  = (float) $transaksi->jumlah_bayar;
            $sisaPiutang    = (float) $transaksi->piutang;
            $brutto         = (float) ($transaksi->nilai_brutto ?? $totalTagihan);
            $diskonPersen   = (float) ($transaksi->diskon_persen ?? 0);
            $diskonNominal  = (float) ($transaksi->nilai_diskon ?? 0);
            $netto          = (float) ($transaksi->nilai_netto ?? max(0.0, $brutto - $diskonNominal));
            $ppnNominal     = (float) ($transaksi->nilai_ppn ?? 0);

            $childRefs = [];
            if ($c = $transaksi->transaksiCetak) {
                $qtyC = max(1, (int) ($c->total_muatkoran ?? 1));
                $bonusInfo = $qtyC > 1 ? " ({$qtyC}x Terbit: 1 Bernilai + " . ($qtyC - 1) . " Bonus Terpadu)" : '';
                $childRefs[] = "Cetak: {$c->nofakturkoran}{$bonusInfo}";
                $rincianBiaya[] = [
                    'kanal'           => 'koran',
                    'no_faktur_kanal' => $c->nofakturkoran,
                    'item'            => "Iklan Koran ({$c->kategori_form}){$bonusInfo}",
                    'qty'             => $qtyC,
                    'harga'           => (float) $c->harga_transaksikoran,
                    'subtotal'        => (float) $c->totaltagihan_transaksikoran,
                ];
            }
            if ($o = $transaksi->transaksiOnline) {
                $qtyO = max(1, (int) ($o->total_muatiklanonline ?? 1));
                $childRefs[] = "Online: {$o->nofakturonline}";
                $rincianBiaya[] = [
                    'kanal'           => 'online',
                    'no_faktur_kanal' => $o->nofakturonline,
                    'item'            => "Iklan Online (" . ($o->portal_iklanonline ?? 'Portal') . ")",
                    'qty'             => $qtyO,
                    'harga'           => (float) $o->harga_transaksionline,
                    'subtotal'        => (float) $o->totaltagihan_transaksionline,
                ];
            }
            if ($tv = $transaksi->transaksiTv) {
                $qtyT = max(1, (int) ($tv->total_muatiklanpriangan ?? 1));
                $childRefs[] = "Priangan TV: {$tv->nofakturpriangan}";
                $rincianBiaya[] = [
                    'kanal'           => 'tv',
                    'no_faktur_kanal' => $tv->nofakturpriangan,
                    'item'            => "Iklan Priangan TV ({$qtyT}x Tayang)",
                    'qty'             => $qtyT,
                    'harga'           => (float) $tv->harga_transaksipriangan,
                    'subtotal'        => (float) $tv->totaltagihan_transaksipriangan,
                ];
            }

            $mediaStr = is_array($transaksi->media_terpilih) ? implode(' + ', $transaksi->media_terpilih) : 'Lintas Media';
            $catatan  = "Order Paket Iklan ({$mediaStr}) - " . ($transaksi->nama_paket ?: 'Paket Bundling')
                . (!empty($childRefs) ? ' [' . implode(' | ', $childRefs) . ']' : '');
        } else { // Priangan TV
            $noFaktur       = $transaksi->nofakturpriangan;
            $namaPelanggan  = $transaksi->nama_pemasangpriangan;
            $alamat         = $transaksi->alamat_pemasangpriangan ?? '-';
            $telp           = $transaksi->pelanggan?->no_telp ?? $transaksi->no_telp ?? '-';
            $tanggalFaktur  = $transaksi->tanggal_transaksipriangan;
            $jatuhTempo     = $tanggalFaktur ? Carbon::parse($tanggalFaktur)->addDays($defaultDueDays)->toDateString() : now()->addDays($defaultDueDays)->toDateString();
            $salesNama      = $transaksi->sales_iklanpriangan;
            $totalTagihan   = (float) $transaksi->totaltagihan_transaksipriangan;
            $totalTerbayar  = (float) $transaksi->jumlahbayar_transaksipriangan;
            $sisaPiutang    = (float) $transaksi->piutang_transaksipriangan;
            $qtyTv          = max(1, (int) ($transaksi->total_muatiklanpriangan ?? 1));
            $brutto         = (float) (($transaksi->harga_transaksipriangan ?? 0) * $qtyTv);
            $diskonNominal  = (float) ($transaksi->diskon_transaksipriangan ?? 0);
            $diskonPersen   = $brutto > 0 ? round(($diskonNominal / $brutto) * 100, 2) : 0.0;
            $ppnNominal     = (float) ($transaksi->ppn_transaksipriangan ?? 0);
            $netto          = max(0.0, $totalTagihan - $ppnNominal);
            $catatan        = "Order Iklan Priangan TV - Materi: " . ($transaksi->materi_iklan ?? '-');
            $rincianBiaya[] = [
                'item'     => "Iklan Priangan TV ({$qtyTv}x Tayang)",
                'qty'      => $qtyTv,
                'harga'    => (float) ($transaksi->harga_transaksipriangan ?? 0),
                'subtotal' => $totalTagihan,
                'no_faktur_kanal' => $noFaktur,
            ];
        }

        if (empty($noFaktur)) {
            return null;
        }

        // Perhitungkan potongan WAPU (potongan_ppn + potongan_pph23) dari Pembayaran / KasMasuk aktif jika pelunasan melewati jalur pajak instansi
        $wapuTerbayar = 0.0;
        if (Schema::hasTable('kas_masuks')) {
            $kmSum = (float) KasMasuk::where('no_faktur_ref', $noFaktur)
                ->where(fn ($q) => $q->whereNull('status_void')->orWhere('status_void', false))
                ->selectRaw('COALESCE(SUM(CASE WHEN COALESCE(jumlah_dibayar, 0) > 0 THEN jumlah_dibayar ELSE COALESCE(jumlah_diterima, 0) + COALESCE(potongan_ppn, 0) + COALESCE(potongan_pph23, 0) + COALESCE(potongan_pajak, 0) END), 0) as gross_setor')
                ->value('gross_setor');
            $wapuTerbayar = max($wapuTerbayar, $kmSum);
        }
        if ($wapuTerbayar > $totalTerbayar) {
            $totalTerbayar = min($totalTagihan, $wapuTerbayar);
            $sisaPiutang   = max(0.0, $totalTagihan - $totalTerbayar);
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
            'brutto'         => $brutto,
            'diskon_persen'  => $diskonPersen,
            'diskon_nominal' => $diskonNominal,
            'netto'          => $netto,
            'ppn_nominal'    => $ppnNominal,
            'materai'        => $materaiNominal,
            'rincian_biaya'  => $rincianBiaya,
            'total_tagihan'  => $totalTagihan,
            'total_terbayar' => $totalTerbayar,
            'sisa_piutang'   => $sisaPiutang,
            'status'         => $status,
            'created_by'     => $userId,
            'catatan'        => $catatan,
        ];

        if (Schema::hasColumn('faktur', 'sales_nama')) {
            $fakturPayload['sales_nama'] = $salesNama;
        }
        if (Schema::hasColumn('faktur', 'status_bayar')) {
            $fakturPayload['status_bayar'] = ($status === 'lunas') ? 'lunas' : 'belum';
        }
        if ($markPulled !== null && Schema::hasColumn('faktur', 'is_pulled_akuntansi')) {
            $fakturPayload['is_pulled_akuntansi'] = $markPulled;
            $fakturPayload['pulled_at'] = $markPulled ? Carbon::now() : null;
        }

        $faktur = Faktur::updateOrCreate(
            ['no_faktur' => $noFaktur],
            $fakturPayload
        );

        // 5. Catat atau perbarui Pembayaran awal loket (tanpa menimpa cicilan Inkaso/BKM jika sudah ada)
        if ($faktur) {
            $hasInstallments = PembayaranFaktur::where('faktur_id', $faktur->id)
                ->where('tipe_bayar', 'cicilan_inkaso')
                ->exists();
            $pembayaranAwal = PembayaranFaktur::where('faktur_id', $faktur->id)
                ->whereIn('tipe_bayar', ['lunas_langsung', 'dp_titipan'])
                ->first();

            if (!$hasInstallments) {
                if ($totalTerbayar > 0) {
                    if (!$pembayaranAwal) {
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
                        $pembayaranAwal->update([
                            'nominal_bayar' => $totalTerbayar,
                            'tipe_bayar'    => ($status === 'lunas') ? 'lunas_langsung' : 'dp_titipan',
                        ]);
                    }
                } elseif ($pembayaranAwal && $totalTerbayar == 0) {
                    $pembayaranAwal->delete();
                }
            }
        }

        // 6. Sinkronisasi QR Code Pembayaran di Muka (hanya jika belum DISETOR agar tidak menimpa/menduplikasi status setoran)
        $hasQrDisetor = FakturQrService::getDisetorRecord((int) ($transaksi->id ?? 0), match ($mediaType) {
            'koran'         => \App\Models\FakturQrPembayaran::KATEGORI_KORAN,
            'online'        => \App\Models\FakturQrPembayaran::KATEGORI_ONLINE,
            'tv', 'priangan'=> \App\Models\FakturQrPembayaran::KATEGORI_TV,
            'paket'         => \App\Models\FakturQrPembayaran::KATEGORI_PAKET,
            default         => \App\Models\FakturQrPembayaran::KATEGORI_KORAN,
        });
        if (!$hasQrDisetor) {
            FakturQrService::generate($transaksi, $mediaType, $userId);
        }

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

        if ($paket = PaketIklan::with(['transaksiCetak', 'transaksiOnline', 'transaksiTv'])->where('nofaktur_paket', $noFaktur)->first()) {
            $tagihanPkt = (float) ($paket->total_tagihan ?: $faktur->total_tagihan);
            $paket->jumlah_bayar = (int) round($terbayar);
            $paket->piutang      = (int) max(0, round($tagihanPkt - $terbayar));
            $paket->status_order = $paket->piutang <= 0 ? 'Lunas' : 'Proses';
            $paket->save();

            // Sinkronisasi proporsional ke anak-anak kanal dalam paket (Koran, Online, Priangan TV)
            $children = array_values(array_filter([
                ['type' => 'koran', 'model' => $paket->transaksiCetak, 'col_tot' => 'totaltagihan_transaksikoran', 'col_bayar' => 'jumlahbayar_transaksikoran', 'col_piutang' => 'piutang_transaksikoran'],
                ['type' => 'online', 'model' => $paket->transaksiOnline, 'col_tot' => 'totaltagihan_transaksionline', 'col_bayar' => 'jumlahbayar_transaksionline', 'col_piutang' => 'piutang_transaksionline'],
                ['type' => 'tv', 'model' => $paket->transaksiTv, 'col_tot' => 'totaltagihan_transaksipriangan', 'col_bayar' => 'jumlahbayar_transaksipriangan', 'col_piutang' => 'piutang_transaksipriangan'],
            ], fn ($c) => $c['model'] !== null));

            $sumChild = array_sum(array_map(fn ($c) => (float) ($c['model']->{$c['col_tot']} ?? 0), $children));
            $sisaBayarChild = $terbayar;
            $lastIdx = count($children) - 1;
            foreach ($children as $idx => $c) {
                $m = $c['model'];
                $totC = (float) ($m->{$c['col_tot']} ?? 0);
                if ($idx === $lastIdx) {
                    $bayarC = max(0.0, min($totC, $sisaBayarChild));
                } else {
                    $bayarC = $sumChild > 0 ? round($terbayar * ($totC / $sumChild), 2) : 0.0;
                    $bayarC = max(0.0, min($totC, $bayarC));
                    $sisaBayarChild = max(0.0, $sisaBayarChild - $bayarC);
                }
                $piutangC = max(0.0, $totC - $bayarC);
                $m->{$c['col_bayar']} = $bayarC;
                $m->{$c['col_piutang']} = $piutangC;
                if ($c['type'] === 'koran') {
                    $m->status_order = $piutangC <= 0 ? 'Lunas' : 'Menunggu_Bayar';
                }
                if (Schema::hasColumn($m->getTable(), 'siap_cair_kh_insentif')) {
                    $m->siap_cair_kh_insentif = $piutangC <= 0;
                }
                $m->save();
            }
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
