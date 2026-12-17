<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AkunPerkiraan;
use App\Models\AuditLogAkuntansi;
use App\Models\BuktiPengeluaran;
use App\Models\JurnalUmum;
use App\Models\JurnalUmumDetail;
use App\Models\KasKeluar;
use App\Models\KasTransaksi;
use App\Models\PeriodeAkuntansi;
use App\Models\VendorPembayaran;
use App\Models\VendorTagihan;
use App\Services\AccountingService;
use App\Services\AnggaranPengajuanService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HutangVendorController extends Controller
{
    public function __construct(protected AccountingService $accountingService)
    {
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $status = $request->input('status', 'all');

        $query = VendorTagihan::with(['pembayarans', 'jurnalAkui']);

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('no_tagihan', 'like', "%{$q}%")
                    ->orWhere('no_invoice_vendor', 'like', "%{$q}%")
                    ->orWhere('nama_vendor', 'like', "%{$q}%")
                    ->orWhere('kategori_beban', 'like', "%{$q}%");
            });
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $tagihans = $query->latest('tanggal_tagihan')->latest('id')->paginate(15)->withQueryString();

        $stats = [
            'total_utang_aktif' => (float) VendorTagihan::whereNotIn('status', ['lunas', 'batal', 'draft'])->sum('sisa_utang'),
            'jatuh_tempo_dekat' => VendorTagihan::whereNotIn('status', ['lunas', 'batal', 'draft'])
                ->whereNotNull('jatuh_tempo')
                ->whereDate('jatuh_tempo', '<=', Carbon::today()->addDays(7))
                ->count(),
            'total_terbayar'    => (float) VendorTagihan::where('status', '!=', 'batal')->sum('total_terbayar'),
            'count_tercatat'    => VendorTagihan::whereNotIn('status', ['lunas', 'batal', 'draft'])->count(),
        ];

        $daftarAkunBeban = AkunPerkiraan::whereIn('kepala', [1, 5, 6])
            ->where(function ($sub) {
                $sub->whereIn('kepala', [5, 6])
                    ->orWhere('kode_perkiraan', 'like', '1.00.07%'); // Persediaan Kertas Koran & Tinta
            })
            ->aktif()
            ->orderBy('kode_perkiraan')
            ->get();

        $akunUtangDefault = $this->accountingService->getMappedAccount('utang_usaha_ap');
        $akunKas = $this->accountingService->getMappedAccount('kas_operasional');
        $akunBca = $this->accountingService->getMappedAccount('bank_bca');
        $akunBjb = $this->accountingService->getMappedAccount('bank_bjb');

        $akunPembayaran = [
            $akunBca['kode'] => $akunBca['nama'],
            $akunBjb['kode'] => $akunBjb['nama'],
            $akunKas['kode'] => $akunKas['nama'],
        ];
        $daftarBidang = BuktiPengeluaran::getMaster21Bidang();

        return view('pages.accounting.beban.hutang_vendor', compact(
            'tagihans',
            'stats',
            'daftarAkunBeban',
            'akunUtangDefault',
            'akunPembayaran',
            'daftarBidang',
            'q',
            'status'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_vendor'          => 'required|string|max:150',
            'no_invoice_vendor'    => 'nullable|string|max:80',
            'kategori_beban'       => 'required|string|max:80',
            'tanggal_tagihan'      => 'required|date',
            'jatuh_tempo'          => 'nullable|date',
            'kode_bidang'          => 'nullable|string|max:10',
            'kode_perkiraan_beban' => 'required|string|max:60',
            'dpp'                  => 'required|numeric|min:1',
            'ppn'                  => 'nullable|numeric|min:0',
            'pph23'                => 'nullable|numeric|min:0',
            'keterangan'           => 'nullable|string|max:255',
            'post_gl_now'          => 'nullable|boolean',
        ]);

        $periodeKey = Carbon::parse($request->tanggal_tagihan)->format('Y-m');
        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->with('error', "Periode {$periodeKey} sudah terkunci.");
        }

        $dpp = (float) $request->dpp;
        $ppn = (float) $request->input('ppn', 0);
        $pph23 = (float) $request->input('pph23', 0);
        $brutoTagihan = $dpp + $ppn;
        if ($pph23 > $brutoTagihan) {
            return redirect()->back()->withInput()->with('error', 'Potongan PPh 23 tidak boleh melebihi total tagihan bruto (DPP + PPN).');
        }
        $totalTagihan = max(0, $brutoTagihan - $pph23);

        $akunUtang = $this->accountingService->getMappedAccount('utang_usaha_ap');
        $akunUtangModel = AkunPerkiraan::where('kode_perkiraan', $akunUtang['kode'])->first();
        $akunBeban = AkunPerkiraan::where('kode_perkiraan', $request->kode_perkiraan_beban)->first();
        $kodeBidangFinal = trim((string) $request->input('kode_bidang', '')) ?: ($akunBeban?->kode_bidang ?? '05');

        if ($request->boolean('enforce_rab')) {
            $budget = app(AnggaranPengajuanService::class)->computeBidangBudgetSummary($kodeBidangFinal, $periodeKey);
            if ($dpp > (float) $budget['sisa']) {
                return redirect()->back()->withInput()->with('error', "Nominal tagihan DPP (Rp " . number_format($dpp, 0, ',', '.') . ") melebihi sisa pagu RAB Bidang {$kodeBidangFinal} (Sisa: Rp " . number_format(max(0, (float) $budget['sisa']), 0, ',', '.') . ").");
            }
        }
        $akunPph23 = $this->accountingService->getMappedAccount('utang_pph23');
        $akunPph23Model = AkunPerkiraan::where('kode_perkiraan', $akunPph23['kode'])->first();
        $akunPpnMasukan = $this->accountingService->getMappedAccount('ppn_masukan');
        $akunPpnMasukanModel = AkunPerkiraan::where('kode_perkiraan', $akunPpnMasukan['kode'])->first();

        $postNow = $request->boolean('post_gl_now', true);
        $kreditkanPpn = $request->boolean('kreditkan_ppn', true);
        $keteranganFinal = trim((string) $request->input('keterangan', ''));
        if ($ppn > 0 && !$kreditkanPpn && !str_contains($keteranganFinal, '[PPN Non-Kreditable]')) {
            $keteranganFinal = trim($keteranganFinal . ' [PPN Non-Kreditable]');
        }

        DB::transaction(function () use (
            $request, $dpp, $ppn, $pph23, $totalTagihan, $kodeBidangFinal,
            $akunUtang, $akunUtangModel, $akunBeban, $akunPph23, $akunPph23Model,
            $akunPpnMasukan, $akunPpnMasukanModel, $postNow, $kreditkanPpn, $keteranganFinal
        ) {
            $noTagihan = VendorTagihan::generateNoTagihan($request->tanggal_tagihan);
            $jurnalId = null;

            if ($postNow) {
                $gabAp = JurnalUmum::deriveKodeGab('manual', 'auto', $noTagihan);
                $noJurnal = JurnalUmum::generateNomorJurnal($request->tanggal_tagihan, $gabAp);
                $bruto = $dpp + $ppn;
                $debetBeban = ($ppn > 0 && $kreditkanPpn) ? $dpp : $bruto;

                $jurnal = JurnalUmum::create([
                    'no_jurnal'    => $noJurnal,
                    'tanggal'      => $request->tanggal_tagihan,
                    'tipe'         => 'auto',
                    'sumber'       => 'manual',
                    'referensi'    => $noTagihan,
                    'keterangan'   => "Tagihan Vendor {$request->nama_vendor} ({$request->kategori_beban})",
                    'total_debet'  => $bruto,
                    'total_kredit' => $bruto,
                    'is_balanced'  => true,
                    'status'       => 'posted',
                    'user_id'      => auth()->id() ?? 1,
                    'approved_by'  => auth()->id() ?? 1,
                    'approved_at'  => now(),
                ]);

                $urutan = 1;
                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $jurnal->id,
                    'akun_perkiraan_id' => $akunBeban?->id,
                    'kode_bidang'       => $kodeBidangFinal,
                    'kode_perkiraan'    => $request->kode_perkiraan_beban,
                    'nama_perkiraan'    => $akunBeban?->nama_perkiraan ?? 'Beban / Persediaan Vendor',
                    'partner_nama'      => trim($request->nama_vendor),
                    'nomor_bukti'       => $noTagihan,
                    'debet'             => $debetBeban,
                    'kredit'            => 0,
                    'urutan'            => $urutan++,
                ]);

                if ($ppn > 0 && $kreditkanPpn) {
                    JurnalUmumDetail::create([
                        'jurnal_umum_id'    => $jurnal->id,
                        'akun_perkiraan_id' => $akunPpnMasukanModel?->id,
                        'kode_bidang'       => $akunPpnMasukanModel?->kode_bidang ?? '05',
                        'kode_perkiraan'    => $akunPpnMasukan['kode'],
                        'nama_perkiraan'    => $akunPpnMasukan['nama'],
                        'partner_nama'      => trim($request->nama_vendor),
                        'nomor_bukti'       => $noTagihan,
                        'debet'             => $ppn,
                        'kredit'            => 0,
                        'urutan'            => $urutan++,
                    ]);
                }

                if ($pph23 > 0) {
                    JurnalUmumDetail::create([
                        'jurnal_umum_id'    => $jurnal->id,
                        'akun_perkiraan_id' => $akunPph23Model?->id,
                        'kode_bidang'       => $akunPph23Model?->kode_bidang ?? '05',
                        'kode_perkiraan'    => $akunPph23['kode'],
                        'nama_perkiraan'    => $akunPph23['nama'],
                        'partner_nama'      => trim($request->nama_vendor),
                        'nomor_bukti'       => $noTagihan,
                        'debet'             => 0,
                        'kredit'            => $pph23,
                        'urutan'            => $urutan++,
                    ]);
                }

                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $jurnal->id,
                    'akun_perkiraan_id' => $akunUtangModel?->id,
                    'kode_bidang'       => $akunUtangModel?->kode_bidang ?? '05',
                    'kode_perkiraan'    => $akunUtang['kode'],
                    'nama_perkiraan'    => $akunUtang['nama'],
                    'partner_nama'      => trim($request->nama_vendor),
                    'nomor_bukti'       => $noTagihan,
                    'debet'             => 0,
                    'kredit'            => $totalTagihan,
                    'urutan'            => $urutan++,
                ]);

                $jurnalId = $jurnal->id;
            }

            $payloadTagihan = [
                'no_tagihan'           => $noTagihan,
                'no_invoice_vendor'    => $request->no_invoice_vendor,
                'nama_vendor'          => trim($request->nama_vendor),
                'kategori_beban'       => $request->kategori_beban,
                'tanggal_tagihan'      => $request->tanggal_tagihan,
                'jatuh_tempo'          => $request->jatuh_tempo,
                'kode_perkiraan_beban' => $request->kode_perkiraan_beban,
                'kode_perkiraan_utang' => $akunUtang['kode'],
                'dpp'                  => $dpp,
                'ppn'                  => $ppn,
                'pph23'                => $pph23,
                'total_tagihan'        => $totalTagihan,
                'total_terbayar'       => 0,
                'sisa_utang'           => $totalTagihan,
                'status'               => $postNow ? 'tercatat' : 'draft',
                'keterangan'           => $keteranganFinal ?: null,
                'jurnal_akui_id'       => $jurnalId,
                'user_id'              => auth()->id() ?? 1,
            ];
            if (Schema::hasColumn('vendor_tagihans', 'kode_bidang')) {
                $payloadTagihan['kode_bidang'] = $kodeBidangFinal;
            }
            VendorTagihan::create($payloadTagihan);

            AuditLogAkuntansi::catat('CATAT_AP', 'AP_VENDOR', "Mencatat tagihan vendor {$noTagihan} ({$request->nama_vendor}) senilai Rp " . number_format($totalTagihan, 0, ',', '.'));
        });

        return redirect()->back()->with('success', $postNow ? 'Tagihan vendor (AP) berhasil dicatat dan dijurnal ke GL.' : 'Draft tagihan vendor (AP) berhasil disimpan. Klik "Posting ke GL" saat siap disetujui.');
    }

    public function postGlDraft(int $id)
    {
        $tagihan = VendorTagihan::findOrFail($id);
        if ($tagihan->status !== 'draft') {
            return redirect()->back()->with('error', 'Hanya tagihan berstatus Draft yang perlu diposting ke GL.');
        }

        $periodeKey = Carbon::parse($tagihan->tanggal_tagihan)->format('Y-m');
        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->with('error', "Periode {$periodeKey} sudah terkunci.");
        }

        DB::transaction(function () use ($tagihan) {
            $locked = VendorTagihan::lockForUpdate()->findOrFail($tagihan->id);
            if ($locked->status !== 'draft') {
                return;
            }

            $akunUtang = $this->accountingService->getMappedAccount('utang_usaha_ap');
            $akunUtangModel = AkunPerkiraan::where('kode_perkiraan', $locked->kode_perkiraan_utang ?: $akunUtang['kode'])->first();
            $akunBeban = AkunPerkiraan::where('kode_perkiraan', $locked->kode_perkiraan_beban)->first();
            $akunPph23 = $this->accountingService->getMappedAccount('utang_pph23');
            $akunPph23Model = AkunPerkiraan::where('kode_perkiraan', $akunPph23['kode'])->first();
            $akunPpnMasukan = $this->accountingService->getMappedAccount('ppn_masukan');
            $akunPpnMasukanModel = AkunPerkiraan::where('kode_perkiraan', $akunPpnMasukan['kode'])->first();

            $dppVal = (float) $locked->dpp;
            $ppnVal = (float) $locked->ppn;
            $bruto = $dppVal + $ppnVal;
            $kreditkanPpn = !str_contains((string) ($locked->keterangan ?? ''), '[PPN Non-Kreditable]');
            $debetBeban = ($ppnVal > 0 && $kreditkanPpn) ? $dppVal : $bruto;

            $gabApDraft = JurnalUmum::deriveKodeGab('manual', 'auto', $locked->no_tagihan);
            $noJurnal = JurnalUmum::generateNomorJurnal($locked->tanggal_tagihan, $gabApDraft);

            $jurnal = JurnalUmum::create([
                'no_jurnal'    => $noJurnal,
                'tanggal'      => $locked->tanggal_tagihan,
                'tipe'         => 'auto',
                'sumber'       => 'manual',
                'referensi'    => $locked->no_tagihan,
                'keterangan'   => "Tagihan Vendor {$locked->nama_vendor} ({$locked->kategori_beban})",
                'total_debet'  => $bruto,
                'total_kredit' => $bruto,
                'is_balanced'  => true,
                'status'       => 'posted',
                'user_id'      => auth()->id() ?? 1,
                'approved_by'  => auth()->id() ?? 1,
                'approved_at'  => now(),
            ]);

            $urutan = 1;
            JurnalUmumDetail::create([
                'jurnal_umum_id'    => $jurnal->id,
                'akun_perkiraan_id' => $akunBeban?->id,
                'kode_bidang'       => ($locked->kode_bidang ?: null) ?? ($akunBeban?->kode_bidang ?? '05'),
                'kode_perkiraan'    => $locked->kode_perkiraan_beban,
                'nama_perkiraan'    => $akunBeban?->nama_perkiraan ?? 'Beban / Persediaan Vendor',
                'partner_nama'      => $locked->nama_vendor,
                'nomor_bukti'       => $locked->no_tagihan,
                'debet'             => $debetBeban,
                'kredit'            => 0,
                'urutan'            => $urutan++,
            ]);

            if ($ppnVal > 0 && $kreditkanPpn) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $jurnal->id,
                    'akun_perkiraan_id' => $akunPpnMasukanModel?->id,
                    'kode_bidang'       => $akunPpnMasukanModel?->kode_bidang ?? '05',
                    'kode_perkiraan'    => $akunPpnMasukan['kode'],
                    'nama_perkiraan'    => $akunPpnMasukan['nama'],
                    'partner_nama'      => $locked->nama_vendor,
                    'nomor_bukti'       => $locked->no_tagihan,
                    'debet'             => $ppnVal,
                    'kredit'            => 0,
                    'urutan'            => $urutan++,
                ]);
            }

            if ((float) $locked->pph23 > 0) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $jurnal->id,
                    'akun_perkiraan_id' => $akunPph23Model?->id,
                    'kode_bidang'       => $akunPph23Model?->kode_bidang ?? '05',
                    'kode_perkiraan'    => $akunPph23['kode'],
                    'nama_perkiraan'    => $akunPph23['nama'],
                    'partner_nama'      => $locked->nama_vendor,
                    'nomor_bukti'       => $locked->no_tagihan,
                    'debet'             => 0,
                    'kredit'            => (float) $locked->pph23,
                    'urutan'            => $urutan++,
                ]);
            }

            JurnalUmumDetail::create([
                'jurnal_umum_id'    => $jurnal->id,
                'akun_perkiraan_id' => $akunUtangModel?->id,
                'kode_bidang'       => $akunUtangModel?->kode_bidang ?? '05',
                'kode_perkiraan'    => $locked->kode_perkiraan_utang ?: $akunUtang['kode'],
                'nama_perkiraan'    => $akunUtang['nama'],
                'partner_nama'      => $locked->nama_vendor,
                'nomor_bukti'       => $locked->no_tagihan,
                'debet'             => 0,
                'kredit'            => (float) $locked->total_tagihan,
                'urutan'            => $urutan++,
            ]);

            $locked->update([
                'status'         => 'tercatat',
                'jurnal_akui_id' => $jurnal->id,
            ]);

            AuditLogAkuntansi::catat('POST_AP_DRAFT', 'AP_VENDOR', "Menyetujui & memposting tagihan draft {$locked->no_tagihan} ke GL ({$noJurnal}).");
        });

        return redirect()->back()->with('success', "Draft tagihan {$tagihan->no_tagihan} resmi diposting ke GL dan siap dibayar.");
    }

    public function bayar(Request $request, int $id)
    {
        $tagihan = VendorTagihan::findOrFail($id);
        if (in_array($tagihan->status, ['draft', 'batal'], true)) {
            return redirect()->back()->with('error', "Tagihan vendor berstatus '{$tagihan->status}' tidak dapat dibayar sebelum disetujui/tercatat.");
        }
        if ($tagihan->status === 'lunas' || (float) $tagihan->sisa_utang <= 0) {
            return redirect()->back()->with('error', 'Tagihan vendor ini sudah berstatus LUNAS.');
        }

        $request->validate([
            'tanggal_bayar'           => 'required|date',
            'nominal_bayar'           => 'required|numeric|min:1',
            'kode_perkiraan_kas_bank' => 'required|string|max:60',
            'metode_bayar'            => 'required|string|max:30',
            'keterangan'              => 'nullable|string|max:255',
        ]);

        $nominal = (float) $request->nominal_bayar;
        if ($nominal > (float) $tagihan->sisa_utang) {
            return redirect()->back()->with('error', 'Nominal pembayaran melebihi sisa utang vendor.');
        }

        $periodeKey = Carbon::parse($request->tanggal_bayar)->format('Y-m');
        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->with('error', "Periode {$periodeKey} sudah terkunci.");
        }

        $akunKasBank = AkunPerkiraan::where('kode_perkiraan', $request->kode_perkiraan_kas_bank)->first();
        $akunUtang = AkunPerkiraan::where('kode_perkiraan', $tagihan->kode_perkiraan_utang)->first();

        DB::transaction(function () use ($request, $tagihan, $nominal, $akunKasBank, $akunUtang) {
            $lockedTagihan = VendorTagihan::lockForUpdate()->findOrFail($tagihan->id);
            if (in_array($lockedTagihan->status, ['draft', 'batal', 'lunas'], true) || $nominal > (float) $lockedTagihan->sisa_utang) {
                throw new \RuntimeException('Status atau sisa utang vendor telah berubah. Muat ulang halaman dan coba lagi.');
            }

            $noBukti = VendorPembayaran::generateNoBukti($request->tanggal_bayar);
            $gabApBayar = JurnalUmum::deriveKodeGab('manual', 'auto', $noBukti);
            $noJurnal = JurnalUmum::generateNomorJurnal($request->tanggal_bayar, $gabApBayar);

            $jurnal = JurnalUmum::create([
                'no_jurnal'    => $noJurnal,
                'tanggal'      => $request->tanggal_bayar,
                'tipe'         => 'auto',
                'sumber'       => 'manual',
                'referensi'    => $noBukti,
                'keterangan'   => "Pelunasan AP {$lockedTagihan->no_tagihan} - {$lockedTagihan->nama_vendor}",
                'total_debet'  => $nominal,
                'total_kredit' => $nominal,
                'is_balanced'  => true,
                'status'       => 'posted',
                'user_id'      => auth()->id() ?? 1,
                'approved_by'  => auth()->id() ?? 1,
                'approved_at'  => now(),
            ]);

            JurnalUmumDetail::create([
                'jurnal_umum_id'    => $jurnal->id,
                'akun_perkiraan_id' => $akunUtang?->id,
                'kode_bidang'       => $akunUtang?->kode_bidang ?? '05',
                'kode_perkiraan'    => $lockedTagihan->kode_perkiraan_utang,
                'nama_perkiraan'    => $akunUtang?->nama_perkiraan ?? 'Utang Usaha Vendor',
                'partner_nama'      => $lockedTagihan->nama_vendor,
                'nomor_bukti'       => $noBukti,
                'debet'             => $nominal,
                'kredit'            => 0,
                'urutan'            => 1,
            ]);

            JurnalUmumDetail::create([
                'jurnal_umum_id'    => $jurnal->id,
                'akun_perkiraan_id' => $akunKasBank?->id,
                'kode_bidang'       => $akunKasBank?->kode_bidang ?? '05',
                'kode_perkiraan'    => $request->kode_perkiraan_kas_bank,
                'nama_perkiraan'    => $akunKasBank?->nama_perkiraan ?? 'Kas / Bank Pembayar',
                'partner_nama'      => $lockedTagihan->nama_vendor,
                'nomor_bukti'       => $noBukti,
                'debet'             => 0,
                'kredit'            => $nominal,
                'urutan'            => 2,
            ]);

            $vp = VendorPembayaran::create([
                'vendor_tagihan_id'       => $lockedTagihan->id,
                'no_bukti_bayar'          => $noBukti,
                'tanggal_bayar'           => $request->tanggal_bayar,
                'metode_bayar'            => $request->metode_bayar,
                'kode_perkiraan_kas_bank' => $request->kode_perkiraan_kas_bank,
                'nominal_bayar'           => $nominal,
                'keterangan'              => $request->keterangan,
                'jurnal_bayar_id'         => $jurnal->id,
                'user_id'                 => auth()->id() ?? 1,
            ]);

            // Sinkronkan mutasi kas keluar (sudah berstatus posted GL agar tidak ditarik ulang di verifikasi beban)
            $kodeKasTunai = $this->accountingService->getMappedAccount('kas_operasional')['kode'];
            $isTunaiAp = ($request->kode_perkiraan_kas_bank === $kodeKasTunai || strtolower((string) $request->metode_bayar) === 'tunai');
            $noBkkAp = KasKeluar::generateNoBkk();
            KasKeluar::create([
                'no_bkk'                => $noBkkAp,
                'jenis_dokumen'         => $isTunaiAp ? 'BKK' : 'BBK',
                'tanggal_keluar'        => $request->tanggal_bayar,
                'tgl_transaksi'         => $request->tanggal_bayar,
                'no_bp_ref'             => $lockedTagihan->no_tagihan,
                'no_register_anggaran'  => $noBukti,
                'kode_bagian'           => '05',
                'kode_perkiraan'        => $lockedTagihan->kode_perkiraan_utang,
                'nama_perkiraan'        => $akunUtang?->nama_perkiraan ?? 'Utang Usaha Vendor',
                'diberikan_kepada'      => $lockedTagihan->nama_vendor,
                'nama_penerima'         => $lockedTagihan->nama_vendor,
                'kategori_beban'        => 'pelunasan_ap',
                'kategori'              => 'umum',
                'jumlah_keluar'         => $nominal,
                'nominal_keluar'        => $nominal,
                'metode_bayar'          => $isTunaiAp ? 'tunai' : 'transfer',
                'keterangan'            => "Pelunasan AP {$lockedTagihan->no_tagihan} ({$noBukti}) - {$lockedTagihan->nama_vendor}",
                'kasir_id'              => auth()->id() ?? 1,
                'user_id'               => auth()->id() ?? 1,
                'is_closed'             => true,
                'is_pulled_accounting'  => true,
                'status_tarik_akunting' => true,
            ]);

            KasTransaksi::catatMutasi(
                'keluar',
                'Pelunasan Hutang Vendor (AP)',
                $nominal,
                "AP {$noBukti} ({$noBkkAp}) - {$lockedTagihan->nama_vendor} [{$lockedTagihan->no_tagihan}]",
                $vp,
                auth()->id() ?? 1,
                Carbon::parse($request->tanggal_bayar)->toDateString()
            );

            $terbayarBaru = (float) $lockedTagihan->total_terbayar + $nominal;
            $sisaBaru = max(0, (float) $lockedTagihan->total_tagihan - $terbayarBaru);
            $lockedTagihan->update([
                'total_terbayar' => $terbayarBaru,
                'sisa_utang'     => $sisaBaru,
                'status'         => $sisaBaru <= 0 ? 'lunas' : 'dibayar_sebagian',
            ]);

            AuditLogAkuntansi::catat('BAYAR_AP', 'AP_VENDOR', "Pelunasan tagihan vendor {$lockedTagihan->no_tagihan} ({$noBukti}) sebesar Rp " . number_format($nominal, 0, ',', '.'));
        });

        return redirect()->back()->with('success', "Pembayaran utang vendor {$tagihan->no_tagihan} berhasil diposting ke GL.");
    }
}
