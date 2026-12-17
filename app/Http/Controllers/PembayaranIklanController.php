<?php

namespace App\Http\Controllers;

use App\Models\KasMasuk;
use App\Models\KasTransaksi;
use App\Models\PembayaranIklan;
use App\Models\ShiftKasir;
use App\Models\TransaksiKoran;
use App\Services\AccountingService;
use App\Services\FakturSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PembayaranIklanController extends Controller
{
    /**
     * Sinkronisasi pembayaran dari loket/FO Iklan (pembayaran_iklan) ke KasMasuk & Buku Kas
     * agar seluruh uang masuk iklan pasti tertarik ke General Ledger (Prioritas 3.2 plan-accounting).
     */
    protected function syncToKasMasukAndTreasury(
        PembayaranIklan $pembayaran,
        object $transaksi,
        string $mediaType,
        string $nofaktur,
        string $namaPemasang,
        float $nominalKas,
        float $pph23,
        string $metodeRaw,
        string $namaPenyetor,
        ?string $catatan,
        float $totalTagihan,
        float $sisaPiutang
    ): void {
        if (KasMasuk::where('no_kuitansi_sementara', $pembayaran->nokwitansi)->exists()) {
            return;
        }

        $userId = Auth::id() ?? 1;
        $today = Carbon::today()->toDateString();
        $openShift = ShiftKasir::whereDate('tanggal_shift', $today)->whereIn('status', ['open', 'aktif'])->latest('id')->first();

        $metodeMap = match ($metodeRaw) {
            'Transfer_Bank' => 'transfer',
            'Giro', 'Cek'   => 'giro',
            default         => 'tunai',
        };

        $acctService = app(AccountingService::class);
        $isPrepaid = empty($transaksi->is_pulled_akuntansi);
        $akunLawan = $isPrepaid
            ? $acctService->getMappedAccount('uang_muka_iklan')
            : $acctService->getMappedAccount('piutang_iklan');

        $noKuitansi = KasMasuk::generateNoKuitansi('01');
        $grossSettlement = $nominalKas + $pph23;

        $km = KasMasuk::create([
            'no_kuitansi'           => $noKuitansi,
            'no_bkm'                => $noKuitansi,
            'jenis_dokumen'         => $metodeMap === 'tunai' ? 'BKM' : 'BBM',
            'shift_id'              => $openShift?->id,
            'tanggal_terima'        => $today,
            'tgl_transaksi'         => $today,
            'kode_bagian'           => '01',
            'kode_perkiraan'        => $akunLawan['kode'],
            'nama_perkiraan'        => $akunLawan['nama'],
            'terima_dari'           => $namaPenyetor,
            'nama_pembayar'         => $namaPenyetor,
            'no_faktur_ref'         => $nofaktur,
            'tipe_transaksi'        => 'iklan',
            'ref_id'                => $transaksi->id,
            'ref_type'              => get_class($transaksi),
            'metode_bayar'          => $metodeMap,
            'jumlah_tagihan'        => $totalTagihan,
            'total_tagihan'         => $totalTagihan,
            'potongan_pph23'        => $pph23,
            'jumlah_diterima'       => $nominalKas,
            'jumlah_dibayar'        => $grossSettlement,
            'sisa_piutang'          => $sisaPiutang,
            'status_bayar'          => $sisaPiutang <= 0 ? 'lunas' : 'uang_muka',
            'status_pembayaran'     => $sisaPiutang <= 0 ? 'lunas' : 'sebagian',
            'is_cicilan'            => $sisaPiutang > 0,
            'no_kuitansi_sementara' => $pembayaran->nokwitansi,
            'keterangan'            => ($catatan ? $catatan . ' ' : '') . "[Loket Iklan {$pembayaran->nokwitansi}] {$namaPemasang} ({$nofaktur})",
            'kasir_id'              => $userId,
            'user_id'               => $userId,
            'is_closed'             => $openShift === null,
            'is_pulled_accounting'  => false,
            'status_tarik_akunting' => false,
        ]);

        if ($openShift) {
            $openShift->total_ki = (float) $openShift->total_ki + $nominalKas;
            $openShift->total_masuk = (float) $openShift->total_masuk + $nominalKas;
            $openShift->saldo_akhir_teoritis = (float) $openShift->saldo_awal_fisik + (float) $openShift->total_ki - (float) $openShift->total_ko;
            $openShift->save();
        }

        KasTransaksi::catatMutasi(
            'masuk',
            'Pembayaran Iklan Loket',
            $nominalKas,
            "KW {$pembayaran->nokwitansi} / {$noKuitansi} - {$nofaktur} ({$namaPemasang})",
            $km,
            $userId,
            $today
        );

        FakturSyncService::syncFromTransaksi($transaksi, $mediaType, false);
    }
    /**
     * Riwayat pembayaran kasir
     */
    public function index(Request $request)
    {
        $query = PembayaranIklan::with(['kasir', 'transaksiKoran'])->latest();

        if ($request->filled('q')) {
            $keyword = $request->q;
            $query->where(function ($q) use ($keyword) {
                $q->where('nokwitansi', 'like', "%{$keyword}%")
                  ->orWhere('nofaktur', 'like', "%{$keyword}%")
                  ->orWhere('nama_penyetor', 'like', "%{$keyword}%");
            });
        }

        $pembayaran = $query->paginate(15)->withQueryString();

        return view('pages.iklan.transaksi.koran.pembayaran_index', compact('pembayaran'));
    }

    /**
     * Catat pembayaran baru untuk transaksi iklan (CBP Gate / Pelunasan)
     */
    public function store(Request $request)
    {
        $request->validate([
            'transaksi_id'   => 'required|integer',
            'media_type'     => 'required|in:koran,online,priangan,paket',
            'nominal_bayar'  => 'required',
            'potongan_pph23' => 'nullable',
            'metode_bayar'   => 'required|in:Tunai_Kasir,Transfer_Bank,Giro,Cek',
            'nama_penyetor'  => 'nullable|string|max:150',
            'catatan'        => 'nullable|string',
        ]);

        $nominal = (int) str_replace(['.', ','], '', $request->nominal_bayar);
        $pph23   = (int) str_replace(['.', ','], '', $request->potongan_pph23 ?? 0);

        if ($nominal <= 0) {
            return back()->withErrors(['nominal_bayar' => 'Nominal bayar harus lebih dari Rp 0!'])->withInput();
        }

        DB::beginTransaction();
        try {
            if ($request->media_type === 'koran') {
                $transaksi = TransaksiKoran::findOrFail($request->transaksi_id);
                $nofaktur  = $transaksi->nofakturkoran;
                $nokwitansi = PembayaranIklan::createCode('KRN');

                $pembayaran = PembayaranIklan::create([
                    'nokwitansi'     => $nokwitansi,
                    'media_type'     => 'koran',
                    'transaksi_id'   => $transaksi->id,
                    'nofaktur'       => $nofaktur,
                    'tanggal_bayar'  => now()->toDateString(),
                    'nominal_bayar'  => $nominal,
                    'potongan_pph23' => $pph23,
                    'metode_bayar'   => $request->metode_bayar,
                    'nama_penyetor'  => $request->nama_penyetor ?? $transaksi->nama_pemasangkoran,
                    'catatan'        => $request->catatan,
                    'kasir_user_id'  => Auth::id(),
                ]);

                // Update saldo bayar dan piutang di transaksi koran
                $totalBayarBaru = $transaksi->jumlahbayar_transaksikoran + $nominal + $pph23;
                $piutangBaru    = max(0, $transaksi->totaltagihan_transaksikoran - $totalBayarBaru);

                $updateData = [
                    'jumlahbayar_transaksikoran' => $totalBayarBaru,
                    'piutang_transaksikoran'      => $piutangBaru,
                ];

                // Buka gerbang CBP Gate jika sudah lunas
                if ($piutangBaru <= 0) {
                    $updateData['status_order'] = 'Lunas';
                } elseif ($transaksi->status_order === 'Menunggu_Bayar') {
                    // Jika sebelumnya terblokir di CBP gate dan sudah ada pembayaran DP/lunas
                    $updateData['status_order'] = 'Antrean_Pracetak';
                }

                $transaksi->update($updateData);

                $this->syncToKasMasukAndTreasury(
                    $pembayaran,
                    $transaksi,
                    'koran',
                    (string) $nofaktur,
                    (string) $transaksi->nama_pemasangkoran,
                    (float) $nominal,
                    (float) $pph23,
                    (string) $request->metode_bayar,
                    (string) ($request->nama_penyetor ?? $transaksi->nama_pemasangkoran),
                    $request->catatan,
                    (float) $transaksi->totaltagihan_transaksikoran,
                    (float) $piutangBaru
                );

                DB::commit();

                return redirect()->route('pembayaran-iklan.kwitansi', $pembayaran->id)
                    ->with('success', "Pembayaran berhasil dicatat dengan No. Kwitansi {$nokwitansi}!");
            } elseif ($request->media_type === 'paket') {
                $transaksi = \App\Models\PaketIklan::findOrFail($request->transaksi_id);
                $nofaktur  = $transaksi->nofaktur_paket;
                $nokwitansi = PembayaranIklan::createCode('PKT');

                $pembayaran = PembayaranIklan::create([
                    'nokwitansi'     => $nokwitansi,
                    'media_type'     => 'paket',
                    'transaksi_id'   => $transaksi->id,
                    'nofaktur'       => $nofaktur,
                    'tanggal_bayar'  => now()->toDateString(),
                    'nominal_bayar'  => $nominal,
                    'potongan_pph23' => $pph23,
                    'metode_bayar'   => $request->metode_bayar,
                    'nama_penyetor'  => $request->nama_penyetor ?? $transaksi->nama_pemasang,
                    'catatan'        => $request->catatan,
                    'kasir_user_id'  => Auth::id(),
                ]);

                $totalBayarBaru = $transaksi->jumlah_bayar + $nominal + $pph23;
                $piutangBaru    = max(0, $transaksi->total_tagihan - $totalBayarBaru);

                $transaksi->update([
                    'jumlah_bayar' => $totalBayarBaru,
                    'piutang'      => $piutangBaru,
                    'status_order' => $piutangBaru <= 0 ? 'Lunas' : 'Proses',
                ]);

                $this->syncToKasMasukAndTreasury(
                    $pembayaran,
                    $transaksi,
                    'paket',
                    (string) $nofaktur,
                    (string) $transaksi->nama_pemasang,
                    (float) $nominal,
                    (float) $pph23,
                    (string) $request->metode_bayar,
                    (string) ($request->nama_penyetor ?? $transaksi->nama_pemasang),
                    $request->catatan,
                    (float) $transaksi->total_tagihan,
                    (float) $piutangBaru
                );

                $fakturPkt = \App\Services\FakturSyncService::syncFromPaketIklan($transaksi->fresh());
                if ($fakturPkt) {
                    \App\Services\FakturSyncService::syncPaymentBackToSource($fakturPkt);
                }

                DB::commit();

                return redirect()->route('pembayaran-iklan.kwitansi', $pembayaran->id)
                    ->with('success', "Pembayaran Paket Iklan berhasil dicatat dengan No. Kwitansi {$nokwitansi}!");
            } elseif ($request->media_type === 'online') {
                $transaksi = \App\Models\TransaksiOnline::findOrFail($request->transaksi_id);
                $nofaktur  = $transaksi->nofakturonline;
                $nokwitansi = PembayaranIklan::createCode('ONL');

                $pembayaran = PembayaranIklan::create([
                    'nokwitansi'     => $nokwitansi,
                    'media_type'     => 'online',
                    'transaksi_id'   => $transaksi->id,
                    'nofaktur'       => $nofaktur,
                    'tanggal_bayar'  => now()->toDateString(),
                    'nominal_bayar'  => $nominal,
                    'potongan_pph23' => $pph23,
                    'metode_bayar'   => $request->metode_bayar,
                    'nama_penyetor'  => $request->nama_penyetor ?? $transaksi->nama_pemasangonline,
                    'catatan'        => $request->catatan,
                    'kasir_user_id'  => Auth::id(),
                ]);

                $totalBayarBaru = $transaksi->jumlahbayar_transaksionline + $nominal + $pph23;
                $piutangBaru    = max(0, $transaksi->totaltagihan_transaksionline - $totalBayarBaru);

                $transaksi->update([
                    'jumlahbayar_transaksionline' => $totalBayarBaru,
                    'piutang_transaksionline'     => $piutangBaru,
                ]);

                $this->syncToKasMasukAndTreasury(
                    $pembayaran,
                    $transaksi,
                    'online',
                    (string) $nofaktur,
                    (string) $transaksi->nama_pemasangonline,
                    (float) $nominal,
                    (float) $pph23,
                    (string) $request->metode_bayar,
                    (string) ($request->nama_penyetor ?? $transaksi->nama_pemasangonline),
                    $request->catatan,
                    (float) $transaksi->totaltagihan_transaksionline,
                    (float) $piutangBaru
                );

                DB::commit();

                return redirect()->route('pembayaran-iklan.kwitansi', $pembayaran->id)
                    ->with('success', "Pembayaran berhasil dicatat dengan No. Kwitansi {$nokwitansi}!");
            } elseif ($request->media_type === 'paket') {
                $transaksi = \App\Models\PaketIklan::findOrFail($request->transaksi_id);
                $nofaktur  = $transaksi->nofaktur_paket;
                $nokwitansi = PembayaranIklan::createCode('PKT');

                $pembayaran = PembayaranIklan::create([
                    'nokwitansi'     => $nokwitansi,
                    'media_type'     => 'paket',
                    'transaksi_id'   => $transaksi->id,
                    'nofaktur'       => $nofaktur,
                    'tanggal_bayar'  => now()->toDateString(),
                    'nominal_bayar'  => $nominal,
                    'potongan_pph23' => $pph23,
                    'metode_bayar'   => $request->metode_bayar,
                    'nama_penyetor'  => $request->nama_penyetor ?? $transaksi->nama_pemasang,
                    'catatan'        => $request->catatan,
                    'kasir_user_id'  => Auth::id(),
                ]);

                $totalBayarBaru = $transaksi->jumlah_bayar + $nominal + $pph23;
                $piutangBaru    = max(0, $transaksi->total_tagihan - $totalBayarBaru);

                $transaksi->update([
                    'jumlah_bayar' => $totalBayarBaru,
                    'piutang'      => $piutangBaru,
                    'status_order' => $piutangBaru <= 0 ? 'Lunas' : 'Proses',
                ]);

                $this->syncToKasMasukAndTreasury(
                    $pembayaran,
                    $transaksi,
                    'paket',
                    (string) $nofaktur,
                    (string) $transaksi->nama_pemasang,
                    (float) $nominal,
                    (float) $pph23,
                    (string) $request->metode_bayar,
                    (string) ($request->nama_penyetor ?? $transaksi->nama_pemasang),
                    $request->catatan,
                    (float) $transaksi->total_tagihan,
                    (float) $piutangBaru
                );

                $fakturPkt = \App\Services\FakturSyncService::syncFromPaketIklan($transaksi->fresh());
                if ($fakturPkt) {
                    \App\Services\FakturSyncService::syncPaymentBackToSource($fakturPkt);
                }

                DB::commit();

                return redirect()->route('pembayaran-iklan.kwitansi', $pembayaran->id)
                    ->with('success', "Pembayaran Paket Iklan berhasil dicatat dengan No. Kwitansi {$nokwitansi}!");
            } elseif ($request->media_type === 'priangan') {
                $transaksi = \App\Models\TransaksiPriangan::findOrFail($request->transaksi_id);
                $nofaktur  = $transaksi->nofakturpriangan;
                $nokwitansi = PembayaranIklan::createCode('PTV');

                $pembayaran = PembayaranIklan::create([
                    'nokwitansi'     => $nokwitansi,
                    'media_type'     => 'priangan',
                    'transaksi_id'   => $transaksi->id,
                    'nofaktur'       => $nofaktur,
                    'tanggal_bayar'  => now()->toDateString(),
                    'nominal_bayar'  => $nominal,
                    'potongan_pph23' => $pph23,
                    'metode_bayar'   => $request->metode_bayar,
                    'nama_penyetor'  => $request->nama_penyetor ?? $transaksi->nama_pemasangpriangan,
                    'catatan'        => $request->catatan,
                    'kasir_user_id'  => Auth::id(),
                ]);

                $totalBayarBaru = $transaksi->jumlahbayar_transaksipriangan + $nominal + $pph23;
                $piutangBaru    = max(0, $transaksi->totaltagihan_transaksipriangan - $totalBayarBaru);

                $transaksi->update([
                    'jumlahbayar_transaksipriangan' => $totalBayarBaru,
                    'piutang_transaksipriangan'     => $piutangBaru,
                ]);

                $this->syncToKasMasukAndTreasury(
                    $pembayaran,
                    $transaksi,
                    'tv',
                    (string) $nofaktur,
                    (string) $transaksi->nama_pemasangpriangan,
                    (float) $nominal,
                    (float) $pph23,
                    (string) $request->metode_bayar,
                    (string) ($request->nama_penyetor ?? $transaksi->nama_pemasangpriangan),
                    $request->catatan,
                    (float) $transaksi->totaltagihan_transaksipriangan,
                    (float) $piutangBaru
                );

                DB::commit();

                return redirect()->route('pembayaran-iklan.kwitansi', $pembayaran->id)
                    ->with('success', "Pembayaran berhasil dicatat dengan No. Kwitansi {$nokwitansi}!");
            } elseif ($request->media_type === 'paket') {
                $transaksi = \App\Models\PaketIklan::findOrFail($request->transaksi_id);
                $nofaktur  = $transaksi->nofaktur_paket;
                $nokwitansi = PembayaranIklan::createCode('PKT');

                $pembayaran = PembayaranIklan::create([
                    'nokwitansi'     => $nokwitansi,
                    'media_type'     => 'paket',
                    'transaksi_id'   => $transaksi->id,
                    'nofaktur'       => $nofaktur,
                    'tanggal_bayar'  => now()->toDateString(),
                    'nominal_bayar'  => $nominal,
                    'potongan_pph23' => $pph23,
                    'metode_bayar'   => $request->metode_bayar,
                    'nama_penyetor'  => $request->nama_penyetor ?? $transaksi->nama_pemasang,
                    'catatan'        => $request->catatan,
                    'kasir_user_id'  => Auth::id(),
                ]);

                $totalBayarBaru = $transaksi->jumlah_bayar + $nominal + $pph23;
                $piutangBaru    = max(0, $transaksi->total_tagihan - $totalBayarBaru);

                $transaksi->update([
                    'jumlah_bayar' => $totalBayarBaru,
                    'piutang'      => $piutangBaru,
                    'status_order' => $piutangBaru <= 0 ? 'Lunas' : 'Proses',
                ]);

                $this->syncToKasMasukAndTreasury(
                    $pembayaran,
                    $transaksi,
                    'paket',
                    (string) $nofaktur,
                    (string) $transaksi->nama_pemasang,
                    (float) $nominal,
                    (float) $pph23,
                    (string) $request->metode_bayar,
                    (string) ($request->nama_penyetor ?? $transaksi->nama_pemasang),
                    $request->catatan,
                    (float) $transaksi->total_tagihan,
                    (float) $piutangBaru
                );

                $fakturPkt = \App\Services\FakturSyncService::syncFromPaketIklan($transaksi->fresh());
                if ($fakturPkt) {
                    \App\Services\FakturSyncService::syncPaymentBackToSource($fakturPkt);
                }

                DB::commit();

                return redirect()->route('pembayaran-iklan.kwitansi', $pembayaran->id)
                    ->with('success', "Pembayaran Paket Iklan berhasil dicatat dengan No. Kwitansi {$nokwitansi}!");
            }

            DB::commit();
            return back()->with('success', 'Pembayaran berhasil disimpan!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Gagal mencatat pembayaran: ' . $e->getMessage()]);
        }
    }

    /**
     * Tampilan cetak kwitansi resmi Kabar Priangan
     */
    public function kwitansi($id)
    {
        $pembayaran = PembayaranIklan::with([
            'kasir', 
            'transaksiKoran.pelanggan',
            'transaksiKoran.iklankoran',
            'transaksiOnline.iklanonline',
            'transaksiPriangan.iklanpriangan',
            'paketIklan.pelanggan',
        ])->findOrFail($id);

        $transaksi = $pembayaran->transaksi;

        return view('pages.iklan.transaksi.koran.kwitansi', compact('pembayaran', 'transaksi'));
    }
}
