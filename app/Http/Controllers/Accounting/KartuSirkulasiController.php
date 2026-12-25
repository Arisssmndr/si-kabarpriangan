<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Agen;
use App\Models\AkunPerkiraan;
use App\Models\AuditLogAkuntansi;
use App\Models\DailyCutoff;
use App\Models\Faktur;
use App\Models\JurnalUmum;
use App\Models\JurnalUmumDetail;
use App\Models\KoreksiPiutang;
use App\Models\LogHitungAkuntansi;
use App\Models\MemoUnlock;
use App\Models\PeriodeAkuntansi;
use App\Models\ShiftKasir;
use App\Models\SirkulasiFakturBulanan;
use App\Models\SirkulasiRetur;
use App\Services\AccountingService;
use App\Services\SirkulasiDataService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KartuSirkulasiController extends Controller
{
    public function __construct(protected AccountingService $accountingService)
    {
    }

    private function getPostedDailySirkulasiDates(string $bulan): array
    {
        $bulanInt = (int) substr($bulan, 5, 2);
        $tahunInt = (int) substr($bulan, 0, 4);

        return LogHitungAkuntansi::where('jenis', 'penjualan_sirkulasi_harian')
            ->where('bulan_periode', $bulanInt)
            ->where('tahun_periode', $tahunInt)
            ->where('status', 'sukses')
            ->pluck('tanggal_transaksi')
            ->filter()
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Kumpulan tanggal dalam bulan terpilih yang harus dikecualikan dari penarikan/posting bulanan:
     * (1) tanggal yang sudah diposting harian (anti-double counting), dan
     * (2) tanggal yang belum ditutup / melewati cut-off Sirkulasi.
     */
    private function getExcludedDatesForMonthlySirkulasi(string $bulan): array
    {
        $posted = array_flip($this->getPostedDailySirkulasiDates($bulan));
        $start = Carbon::parse($bulan . '-01')->startOfMonth();
        $end = Carbon::parse($bulan . '-01')->endOfMonth();
        $excluded = [];

        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $tglStr = $cursor->toDateString();
            if (isset($posted[$tglStr]) || !SirkulasiDataService::isTanggalClosedForAccounting($tglStr)) {
                $excluded[] = $tglStr;
            }
            $cursor->addDay();
        }

        return $excluded;
    }

    public function sirkulasiHitungPenjualan(Request $request)
    {
        $defaultMode = $request->filled('bulan') && !$request->filled('mode') ? 'bulanan' : 'harian';
        $mode = $request->input('mode', $defaultMode) === 'bulanan' ? 'bulanan' : 'harian';
        $tanggalPilihan = $request->input('tanggal', Carbon::now('Asia/Jakarta')->toDateString());
        $bulanPilihan = $mode === 'harian'
            ? substr($tanggalPilihan, 0, 7)
            : $request->input('bulan', Carbon::now()->format('Y-m'));

        $bulanInt = (int) substr($bulanPilihan, 5, 2);
        $tahunInt = (int) substr($bulanPilihan, 0, 4);
        $startMonth = Carbon::parse($bulanPilihan . '-01')->startOfMonth()->toDateString();
        $endMonth = Carbon::parse($bulanPilihan . '-01')->endOfMonth()->toDateString();

        $sudahDihitungBulan = LogHitungAkuntansi::where('jenis', 'penjualan_sirkulasi')
            ->where('bulan_periode', $bulanInt)
            ->where('tahun_periode', $tahunInt)
            ->where('status', 'sukses')
            ->exists();

        $postedDailyDates = $this->getPostedDailySirkulasiDates($bulanPilihan);

        if ($mode === 'harian') {
            $logHitung = LogHitungAkuntansi::where('jenis', 'penjualan_sirkulasi_harian')
                ->whereDate('tanggal_transaksi', $tanggalPilihan)
                ->where('status', 'sukses')
                ->latest('id')
                ->first();
            $sudahDihitung = (bool) $logHitung || $sudahDihitungBulan;

            $logTarik = LogHitungAkuntansi::where('jenis', 'tarik_penjualan_sirkulasi_harian')
                ->whereDate('tanggal_transaksi', $tanggalPilihan)
                ->where('status', 'sukses')
                ->latest('id')
                ->first();
            $sudahDitarik = (bool) $logTarik || $sudahDihitung;
            $isFutureMonth = ($tanggalPilihan > Carbon::now('Asia/Jakarta')->toDateString());
            $isNotClosed = !$isFutureMonth && !SirkulasiDataService::isTanggalClosedForAccounting($tanggalPilihan);
            $calc = $this->accountingService->hitungOmsetSirkulasiRange($tanggalPilihan, $tanggalPilihan);
        } else {
            $logHitung = LogHitungAkuntansi::where('jenis', 'penjualan_sirkulasi')
                ->where('bulan_periode', $bulanInt)
                ->where('tahun_periode', $tahunInt)
                ->where('status', 'sukses')
                ->latest('id')
                ->first();
            $sudahDihitung = $sudahDihitungBulan;

            $logTarik = LogHitungAkuntansi::where('jenis', 'tarik_penjualan_sirkulasi')
                ->where('bulan_periode', $bulanInt)
                ->where('tahun_periode', $tahunInt)
                ->where('status', 'sukses')
                ->latest('id')
                ->first();
            $sudahDitarik = (bool) $logTarik || $sudahDihitung;
            $isFutureMonth = ($bulanPilihan > Carbon::now('Asia/Jakarta')->format('Y-m'));
            $isNotClosed = false;
            $excludedMonthlyDates = $this->getExcludedDatesForMonthlySirkulasi($bulanPilihan);
            $calc = $this->accountingService->hitungOmsetSirkulasiRange($startMonth, $endMonth, $excludedMonthlyDates);
        }

        $hargaKoran = $calc['harga_rata'];
        $estimasiHari = $calc['hari'];
        $pricing = $calc['pricing'];

        if ($sudahDitarik) {
            $daftarAgenAll = $calc['daftar_agen'];
            $perAgenCalc = $calc['per_agen'];
            $totalJatah = 0;
            $totalOmset = (float) $calc['total_nominal'];
        } else {
            $daftarAgenAll = collect();
            $perAgenCalc = [];
            $totalJatah = 0;
            $totalOmset = 0.0;
        }

        $q = trim((string) $request->input('q', ''));
        $wilayah = $request->input('wilayah', 'all');

        $filteredAgen = $daftarAgenAll;
        if ($q !== '') {
            $filteredAgen = $filteredAgen->filter(function ($a) use ($q) {
                return str_contains(strtolower($a->nama_agen), strtolower($q))
                    || str_contains(strtolower($a->kode_agen), strtolower($q));
            });
        }
        if ($wilayah !== 'all') {
            $filteredAgen = $filteredAgen->filter(fn ($a) => $a->wilayah === $wilayah);
        }

        $daftarAgen = $filteredAgen;
        $filteredAgenIds = $daftarAgen->pluck('id')->flip()->all();
        $rincianHarian = $sudahDitarik
            ? collect($calc['rincian_harian'] ?? [])
                ->filter(fn ($row) => isset($filteredAgenIds[$row['agen_id']]))
                ->values()
                ->all()
            : [];
        $daftarWilayah = Agen::whereNotNull('wilayah')->where('wilayah', '!=', '')->distinct()->pluck('wilayah');

        return view('pages.accounting.sirkulasi.hitung_penjualan', compact(
            'mode',
            'tanggalPilihan',
            'bulanPilihan',
            'sudahDihitung',
            'sudahDihitungBulan',
            'sudahDitarik',
            'isFutureMonth',
            'isNotClosed',
            'postedDailyDates',
            'logHitung',
            'logTarik',
            'daftarAgen',
            'perAgenCalc',
            'rincianHarian',
            'totalJatah',
            'hargaKoran',
            'totalOmset',
            'estimasiHari',
            'pricing',
            'daftarWilayah',
            'q',
            'wilayah'
        ));
    }

    public function tarikSirkulasiPenjualan(Request $request)
    {
        $mode = $request->input('mode', 'bulanan') === 'harian' ? 'harian' : 'bulanan';
        $tanggal = $request->input('tanggal', Carbon::now('Asia/Jakarta')->toDateString());
        $bulan = $mode === 'harian'
            ? substr($tanggal, 0, 7)
            : $request->input('bulan', Carbon::now()->format('Y-m'));

        $bulanInt = (int) substr($bulan, 5, 2);
        $tahunInt = (int) substr($bulan, 0, 4);
        $startMonth = Carbon::parse($bulan . '-01')->startOfMonth()->toDateString();
        $endMonth = Carbon::parse($bulan . '-01')->endOfMonth()->toDateString();
        $routeParams = $mode === 'harian' ? ['mode' => 'harian', 'tanggal' => $tanggal] : ['mode' => 'bulanan', 'bulan' => $bulan];

        if ($mode === 'harian' && $tanggal > Carbon::now('Asia/Jakarta')->toDateString()) {
            $tglLabel = Carbon::parse($tanggal)->format('d/m/Y');
            return redirect()->route('accounting.sirkulasi.hitung-penjualan', $routeParams)
                ->with('error', "Tanggal {$tglLabel} belum masuk masa penarikan data.");
        }

        if ($mode === 'bulanan' && $bulan > Carbon::now('Asia/Jakarta')->format('Y-m')) {
            $bulanLabel = Carbon::parse($bulan . '-01')->isoFormat('MMMM Y');
            return redirect()->route('accounting.sirkulasi.hitung-penjualan', $routeParams)
                ->with('error', "Periode {$bulanLabel} belum masuk masa penarikan data.");
        }

        if (PeriodeAkuntansi::isPeriodeLocked($bulan)) {
            return redirect()->route('accounting.sirkulasi.hitung-penjualan', $routeParams)
                ->with('error', "Periode {$bulan} sudah ditutup (terkunci). Penarikan data ditolak.");
        }

        $activeOpenMemo = Schema::hasTable('memo_unlocks')
            ? MemoUnlock::forDivision('sirkulasi')
                ->approvedOpen()
                ->where(function ($q) use ($mode, $tanggal, $startMonth, $endMonth) {
                    if ($mode === 'harian') {
                        $q->whereDate('tanggal_target', $tanggal);
                    } else {
                        $q->whereBetween('tanggal_target', [$startMonth, $endMonth]);
                    }
                })
                ->first()
            : null;

        if ($activeOpenMemo) {
            return redirect()->route('accounting.sirkulasi.hitung-penjualan', $routeParams)
                ->with('error', "Periode {$bulan} masih memiliki Memo Buka Kunci aktif ({$activeOpenMemo->nomor_memo}). Tutup memo sebelum menarik data.");
        }

        $sudahPostingBulan = LogHitungAkuntansi::where('jenis', 'penjualan_sirkulasi')
            ->where('bulan_periode', $bulanInt)
            ->where('tahun_periode', $tahunInt)
            ->where('status', 'sukses')
            ->exists();

        if ($sudahPostingBulan) {
            return redirect()->route('accounting.sirkulasi.hitung-penjualan', $routeParams)
                ->with('error', "Penjualan sirkulasi bulan {$bulan} sudah diposting ke GL.");
        }

        if ($mode === 'harian') {
            if (!SirkulasiDataService::isTanggalClosedForAccounting($tanggal)) {
                $jamCutoff = class_exists(SistemConfig::class) ? SistemConfig::getJamCutoffSirkulasi() : '17:00';
                $tglLabel = Carbon::parse($tanggal)->format('d/m/Y');
                return redirect()->route('accounting.sirkulasi.hitung-penjualan', $routeParams)
                    ->with('error', "Data sirkulasi tanggal {$tglLabel} belum ditutup (cut-off pukul {$jamCutoff} WIB). Tutup data harian terlebih dahulu sebelum ditarik Akuntansi.");
            }
            $sudahPostingHarian = LogHitungAkuntansi::where('jenis', 'penjualan_sirkulasi_harian')
                ->whereDate('tanggal_transaksi', $tanggal)
                ->where('status', 'sukses')
                ->exists();
            if ($sudahPostingHarian) {
                return redirect()->route('accounting.sirkulasi.hitung-penjualan', $routeParams)
                    ->with('error', "Penjualan sirkulasi tanggal {$tanggal} sudah diposting ke GL.");
            }
            $calc = $this->accountingService->hitungOmsetSirkulasiRange($tanggal, $tanggal);
        } else {
            $excludedMonthlyDates = $this->getExcludedDatesForMonthlySirkulasi($bulan);
            $calc = $this->accountingService->hitungOmsetSirkulasiRange($startMonth, $endMonth, $excludedMonthlyDates);
        }

        $daftarAgen = $calc['daftar_agen'];
        $totalOmset = (float) $calc['total_nominal'];
        $hariTarik = (int) $calc['hari'];

        if ($daftarAgen->isEmpty() || $totalOmset <= 0 || $hariTarik <= 0) {
            $labelErr = $mode === 'harian' ? "tanggal {$tanggal}" : "bulan {$bulan} (sisa hari belum diposting)";
            return redirect()->route('accounting.sirkulasi.hitung-penjualan', $routeParams)
                ->with('error', "Belum ada data penjualan sirkulasi pada {$labelErr} untuk ditarik.");
        }

        if ($mode === 'harian') {
            LogHitungAkuntansi::updateOrCreate(
                [
                    'jenis'             => 'tarik_penjualan_sirkulasi_harian',
                    'tanggal_transaksi' => $tanggal,
                ],
                [
                    'bulan_periode' => $bulanInt,
                    'tahun_periode' => $tahunInt,
                    'total_faktur'  => $daftarAgen->count(),
                    'total_nominal' => $totalOmset,
                    'status'        => 'sukses',
                    'user_id'       => auth()->id() ?? 1,
                    'catatan'       => "Tarik data penjualan sirkulasi harian {$tanggal} ({$daftarAgen->count()} agen).",
                ]
            );

            AuditLogAkuntansi::catat(
                'TARIK_DATA',
                'SIRKULASI',
                "Tarik data penjualan sirkulasi harian {$tanggal} ({$daftarAgen->count()} agen, Rp " . number_format($totalOmset, 0, ',', '.') . ")."
            );

            $tglLabel = Carbon::parse($tanggal)->format('d/m/Y');
            return redirect()->route('accounting.sirkulasi.hitung-penjualan', $routeParams)
                ->with('success', "Berhasil menarik data sirkulasi tanggal {$tglLabel} ({$daftarAgen->count()} agen, Rp " . number_format($totalOmset, 0, ',', '.') . "). Silakan lanjutkan Hitung & Posting GL.");
        }

        LogHitungAkuntansi::updateOrCreate(
            [
                'jenis'         => 'tarik_penjualan_sirkulasi',
                'bulan_periode' => $bulanInt,
                'tahun_periode' => $tahunInt,
            ],
            [
                'tanggal_transaksi' => $endMonth,
                'total_faktur'      => $daftarAgen->count(),
                'total_nominal'     => $totalOmset,
                'status'            => 'sukses',
                'user_id'           => auth()->id() ?? 1,
                'catatan'           => "Tarik data penjualan sirkulasi {$bulan} ({$hariTarik} hari, {$daftarAgen->count()} agen).",
            ]
        );

        AuditLogAkuntansi::catat(
            'TARIK_DATA',
            'SIRKULASI',
            "Tarik data penjualan sirkulasi bulan {$bulan} ({$hariTarik} hari, {$daftarAgen->count()} agen, Rp " . number_format($totalOmset, 0, ',', '.') . ")."
        );

        $bulanLabel = Carbon::parse($bulan . '-01')->isoFormat('MMMM Y');

        return redirect()->route('accounting.sirkulasi.hitung-penjualan', $routeParams)
            ->with('success', "Berhasil menarik data sirkulasi {$bulanLabel} ({$hariTarik} hari, {$daftarAgen->count()} agen, Rp " . number_format($totalOmset, 0, ',', '.') . "). Silakan lanjutkan Hitung & Posting GL.");
    }

    public function prosesSirkulasiHitungPenjualan(Request $request)
    {
        $mode = $request->input('mode', 'bulanan') === 'harian' ? 'harian' : 'bulanan';
        $tanggal = $request->input('tanggal', Carbon::now('Asia/Jakarta')->toDateString());
        $bulan = $mode === 'harian'
            ? substr($tanggal, 0, 7)
            : $request->input('bulan', Carbon::now()->format('Y-m'));

        $bulanInt = (int) substr($bulan, 5, 2);
        $tahunInt = (int) substr($bulan, 0, 4);
        $startMonth = Carbon::parse($bulan . '-01')->startOfMonth()->toDateString();
        $endMonth = Carbon::parse($bulan . '-01')->endOfMonth()->toDateString();

        if ($mode === 'harian' && $tanggal > Carbon::now('Asia/Jakarta')->toDateString()) {
            return redirect()->back()->with('error', "Tanggal {$tanggal} belum masuk masa penarikan dan posting GL.");
        }

        if ($mode === 'bulanan' && $bulan > Carbon::now('Asia/Jakarta')->format('Y-m')) {
            return redirect()->back()->with('error', "Periode {$bulan} belum masuk masa penarikan dan posting GL.");
        }

        if (PeriodeAkuntansi::isPeriodeLocked($bulan)) {
            return redirect()->back()->with('error', "Periode {$bulan} sudah ditutup (terkunci). Pembentukan omset sirkulasi ditolak.");
        }

        $activeOpenMemo = Schema::hasTable('memo_unlocks')
            ? MemoUnlock::forDivision('sirkulasi')
                ->approvedOpen()
                ->where(function ($q) use ($mode, $tanggal, $startMonth, $endMonth) {
                    if ($mode === 'harian') {
                        $q->whereDate('tanggal_target', $tanggal);
                    } else {
                        $q->whereBetween('tanggal_target', [$startMonth, $endMonth]);
                    }
                })
                ->first()
            : null;

        if ($activeOpenMemo) {
            return redirect()->back()->with('error', "Penjualan sirkulasi {$bulan} masih memiliki memo buka cut-off aktif ({$activeOpenMemo->nomor_memo}). Tutup dan kunci kembali memo di menu Buka Kunci Sirkulasi sebelum menarik omset ke GL.");
        }

        $sudahBulanan = LogHitungAkuntansi::where('jenis', 'penjualan_sirkulasi')
            ->where('bulan_periode', $bulanInt)
            ->where('tahun_periode', $tahunInt)
            ->where('status', 'sukses')
            ->exists();

        if ($sudahBulanan) {
            return redirect()->back()->with('error', "Penjualan sirkulasi bulan {$bulan} sudah pernah diposting.");
        }

        if ($mode === 'harian') {
            if (!SirkulasiDataService::isTanggalClosedForAccounting($tanggal)) {
                $jamCutoff = class_exists(SistemConfig::class) ? SistemConfig::getJamCutoffSirkulasi() : '17:00';
                $tglLabel = Carbon::parse($tanggal)->format('d/m/Y');
                return redirect()->back()->with('error', "Data sirkulasi tanggal {$tglLabel} belum ditutup (cut-off pukul {$jamCutoff} WIB). Posting GL ditolak.");
            }
            $sudahHarian = LogHitungAkuntansi::where('jenis', 'penjualan_sirkulasi_harian')
                ->whereDate('tanggal_transaksi', $tanggal)
                ->where('status', 'sukses')
                ->exists();
            if ($sudahHarian) {
                return redirect()->back()->with('error', "Penjualan sirkulasi tanggal {$tanggal} sudah pernah diposting.");
            }

            $sudahDitarik = LogHitungAkuntansi::where('jenis', 'tarik_penjualan_sirkulasi_harian')
                ->whereDate('tanggal_transaksi', $tanggal)
                ->where('status', 'sukses')
                ->exists();
            if (!$sudahDitarik) {
                return redirect()->back()->with('error', "Data sirkulasi tanggal {$tanggal} belum ditarik. Klik Tarik Data terlebih dahulu.");
            }

            $calc = $this->accountingService->hitungOmsetSirkulasiRange($tanggal, $tanggal);
            $tglPosting = $tanggal;
            $refSirk = "SIRK-{$tanggal}";
            $logJenis = 'penjualan_sirkulasi_harian';
        } else {
            $sudahDitarik = LogHitungAkuntansi::where('jenis', 'tarik_penjualan_sirkulasi')
                ->where('bulan_periode', $bulanInt)
                ->where('tahun_periode', $tahunInt)
                ->where('status', 'sukses')
                ->exists();
            if (!$sudahDitarik) {
                return redirect()->back()->with('error', "Data sirkulasi bulan {$bulan} belum ditarik. Klik Tarik Data terlebih dahulu.");
            }

            $excludedMonthlyDates = $this->getExcludedDatesForMonthlySirkulasi($bulan);
            $calc = $this->accountingService->hitungOmsetSirkulasiRange($startMonth, $endMonth, $excludedMonthlyDates);
            $tglPosting = $endMonth;
            $refSirk = "SIRK-{$bulan}";
            $logJenis = 'penjualan_sirkulasi';
        }

        $daftarAgen = $calc['daftar_agen'];
        $perAgenCalc = $calc['per_agen'];
        $daysInMonth = $calc['hari'];
        $totalOmset = (float) $calc['total_nominal'];

        if ($daftarAgen->isEmpty() || $totalOmset <= 0 || $daysInMonth <= 0) {
            return redirect()->back()->with('error', "Tidak ada omset sirkulasi yang dapat diposting (atau seluruh hari sudah diposting harian).");
        }

        DB::transaction(function () use ($mode, $tanggal, $bulan, $bulanInt, $tahunInt, $totalOmset, $tglPosting, $refSirk, $logJenis, $daftarAgen, $perAgenCalc, $daysInMonth) {
            $gabSirk = JurnalUmum::deriveKodeGab('sirkulasi', 'auto', $refSirk);
            $periodeKodeBukti = Carbon::parse($bulan . '-01')->format('mY');
            $ketPeriodeSirk = JurnalUmum::formatKeteranganStandar('JP_S', ['periode' => $bulan, 'tanggal' => $tglPosting]);

            $akunPiutangSirk = $this->accountingService->getMappedAccount('piutang_sirkulasi');
            $akunPiutangModel = AkunPerkiraan::where('kode_perkiraan', $akunPiutangSirk['kode'])->first();
            $akunPendapatanSirk = $this->accountingService->getMappedAccount('pendapatan_sirkulasi');
            $akunPendapatanLangganan = $this->accountingService->getMappedAccount('pendapatan_sirkulasi_langganan');
            $akunPendapatanEceran = $this->accountingService->getMappedAccount('pendapatan_sirkulasi_eceran');
            $akunPendapatanModel = AkunPerkiraan::where('kode_perkiraan', $akunPendapatanSirk['kode'])->first();
            $akunPendapatanLModel = AkunPerkiraan::where('kode_perkiraan', $akunPendapatanLangganan['kode'])->first() ?? $akunPendapatanModel;
            $akunPendapatanEModel = AkunPerkiraan::where('kode_perkiraan', $akunPendapatanEceran['kode'])->first() ?? $akunPendapatanModel;

            $fakturByAgenId = $this->syncPostedFakturBulananSirkulasi($bulan, $daftarAgen, $perAgenCalc);

            $createdJurnalNos = [];
            foreach ($daftarAgen as $agen) {
                $agenStats = $perAgenCalc[$agen->id] ?? [];
                $omsetAgen = (float) ($agenStats['nominal'] ?? 0);
                if ($omsetAgen <= 0) {
                    continue;
                }
                $nomL = (float) ($agenStats['nominal_langganan'] ?? 0);
                $nomE = (float) ($agenStats['nominal_eceran'] ?? 0);
                $eksL = (int) ($agenStats['eks_langganan'] ?? 0);
                $eksE = (int) ($agenStats['eks_eceran'] ?? 0);

                $fakturAgen = $fakturByAgenId->get($agen->id);
                $kodeAgenPad = str_pad(preg_replace('/\D+/', '', (string) $agen->kode_agen) ?: (string) $agen->id, 4, '0', STR_PAD_LEFT);
                $noBuktiAgen = $fakturAgen?->no_faktur ?: "{$kodeAgenPad}/SIRK/{$periodeKodeBukti}";
                $srcType = $fakturAgen ? \App\Models\SirkulasiFakturBulanan::class : \App\Models\Agen::class;
                $srcId = $fakturAgen ? $fakturAgen->id : $agen->id;
                $akunPiutangAgen = $this->accountingService->resolveAccountByCodeOrFallback($agen->kode_coa_piutang ?? null, $akunPiutangSirk);
                $akunPiutangAgenModel = AkunPerkiraan::where('kode_perkiraan', $akunPiutangAgen['kode'])->first() ?? $akunPiutangModel;

                // Satu Agen = Satu Jurnal Umum (NoJrl terpisah per transaksi agen)
                $noJurnal = JurnalUmum::generateNomorJurnal($tglPosting, $gabSirk);
                $noUrutJurnal = JurnalUmum::extractNoUrutFromNoJurnal($noJurnal);
                $createdJurnalNos[] = $noJurnal;

                $jurnal = JurnalUmum::create([
                    'no_jurnal'       => $noJurnal,
                    'no_urut_jurnal'  => $noUrutJurnal,
                    'tanggal'         => $tglPosting,
                    'tanggal_entry'   => now()->toDateString(),
                    'tipe'            => 'auto',
                    'sumber'          => 'sirkulasi',
                    'kode_jurnal_gab' => 'JP_S',
                    'jurnal_id_kode'  => JurnalUmum::resolveJurnalIdFromGab('JP_S'),
                    'referensi'       => $refSirk,
                    'source_type'     => $srcType,
                    'source_id'       => $srcId,
                    'keterangan'      => "{$ketPeriodeSirk} - {$agen->nama_agen}",
                    'total_debet'     => $omsetAgen,
                    'total_kredit'    => $omsetAgen,
                    'is_balanced'     => true,
                    'status'          => 'posted',
                    'user_id'         => auth()->id() ?? 1,
                    'approved_by'     => auth()->id() ?? 1,
                    'approved_at'     => now(),
                ]);

                $urutan = 1;

                // Pasangan Jurnal 1: Langganan (Kode Perkiraan berujung .00)
                if ($nomL > 0) {
                    JurnalUmumDetail::create([
                        'jurnal_umum_id'    => $jurnal->id,
                        'akun_perkiraan_id' => $akunPiutangAgenModel?->id,
                        'kode_bidang'       => $akunPiutangAgenModel?->kode_bidang ?? '02',
                        'kode_perkiraan'    => $akunPiutangAgen['kode'],
                        'nomor_bukti'       => $noBuktiAgen,
                        'tanggal_transaksi' => $tglPosting,
                        'nama_perkiraan'    => $akunPiutangAgen['nama'],
                        'partner_nama'      => $agen->nama_agen,
                        'debet'             => $nomL,
                        'kredit'            => 0,
                        'keterangan_baris'  => "{$ketPeriodeSirk} ({$eksL} eks Langganan)",
                        'urutan'            => $urutan++,
                        'no_jurnal_baris'   => $noUrutJurnal,
                        'kode_gab_baris'    => 'JP_S',
                        'source_type'       => $srcType,
                        'source_id'         => $srcId,
                    ]);

                    JurnalUmumDetail::create([
                        'jurnal_umum_id'    => $jurnal->id,
                        'akun_perkiraan_id' => $akunPendapatanLModel?->id,
                        'kode_bidang'       => $akunPendapatanLModel?->kode_bidang ?? '02',
                        'kode_perkiraan'    => $akunPendapatanLangganan['kode'],
                        'nomor_bukti'       => $noBuktiAgen,
                        'tanggal_transaksi' => $tglPosting,
                        'nama_perkiraan'    => $akunPendapatanLangganan['nama'],
                        'partner_nama'      => $agen->nama_agen,
                        'debet'             => 0,
                        'kredit'            => $nomL,
                        'keterangan_baris'  => "{$ketPeriodeSirk} ({$eksL} eks Langganan)",
                        'urutan'            => $urutan++,
                        'no_jurnal_baris'   => $noUrutJurnal,
                        'kode_gab_baris'    => 'JP_S',
                        'source_type'       => $srcType,
                        'source_id'         => $srcId,
                    ]);
                }

                // Pasangan Jurnal 2: Eceran (Kode Perkiraan berujung .01)
                if ($nomE > 0) {
                    JurnalUmumDetail::create([
                        'jurnal_umum_id'    => $jurnal->id,
                        'akun_perkiraan_id' => $akunPiutangAgenModel?->id,
                        'kode_bidang'       => $akunPiutangAgenModel?->kode_bidang ?? '02',
                        'kode_perkiraan'    => $akunPiutangAgen['kode'],
                        'nomor_bukti'       => $noBuktiAgen,
                        'tanggal_transaksi' => $tglPosting,
                        'nama_perkiraan'    => $akunPiutangAgen['nama'],
                        'partner_nama'      => $agen->nama_agen,
                        'debet'             => $nomE,
                        'kredit'            => 0,
                        'keterangan_baris'  => "{$ketPeriodeSirk} ({$eksE} eks Eceran)",
                        'urutan'            => $urutan++,
                        'no_jurnal_baris'   => $noUrutJurnal,
                        'kode_gab_baris'    => 'JP_S',
                        'source_type'       => $srcType,
                        'source_id'         => $srcId,
                    ]);

                    JurnalUmumDetail::create([
                        'jurnal_umum_id'    => $jurnal->id,
                        'akun_perkiraan_id' => $akunPendapatanEModel?->id,
                        'kode_bidang'       => $akunPendapatanEModel?->kode_bidang ?? '02',
                        'kode_perkiraan'    => $akunPendapatanEceran['kode'],
                        'nomor_bukti'       => $noBuktiAgen,
                        'tanggal_transaksi' => $tglPosting,
                        'nama_perkiraan'    => $akunPendapatanEceran['nama'],
                        'partner_nama'      => $agen->nama_agen,
                        'debet'             => 0,
                        'kredit'            => $nomE,
                        'keterangan_baris'  => "{$ketPeriodeSirk} ({$eksE} eks Eceran)",
                        'urutan'            => $urutan++,
                        'no_jurnal_baris'   => $noUrutJurnal,
                        'kode_gab_baris'    => 'JP_S',
                        'source_type'       => $srcType,
                        'source_id'         => $srcId,
                    ]);
                }

                $sisaRounding = round($omsetAgen - ($nomL + $nomE), 2);
                if (abs($sisaRounding) >= 0.01) {
                    JurnalUmumDetail::create([
                        'jurnal_umum_id'    => $jurnal->id,
                        'akun_perkiraan_id' => $akunPiutangModel?->id,
                        'kode_bidang'       => $akunPiutangModel?->kode_bidang ?? '02',
                        'kode_perkiraan'    => $akunPiutangSirk['kode'],
                        'nomor_bukti'       => $noBuktiAgen,
                        'tanggal_transaksi' => $tglPosting,
                        'nama_perkiraan'    => $akunPiutangSirk['nama'],
                        'partner_nama'      => $agen->nama_agen,
                        'debet'             => $sisaRounding,
                        'kredit'            => 0,
                        'keterangan_baris'  => $ketPeriodeSirk,
                        'urutan'            => $urutan++,
                        'no_jurnal_baris'   => $noUrutJurnal,
                        'kode_gab_baris'    => 'JP_S',
                        'source_type'       => $srcType,
                        'source_id'         => $srcId,
                    ]);
                    JurnalUmumDetail::create([
                        'jurnal_umum_id'    => $jurnal->id,
                        'akun_perkiraan_id' => $akunPendapatanModel?->id,
                        'kode_bidang'       => $akunPendapatanModel?->kode_bidang ?? '02',
                        'kode_perkiraan'    => $akunPendapatanSirk['kode'],
                        'nomor_bukti'       => $noBuktiAgen,
                        'tanggal_transaksi' => $tglPosting,
                        'nama_perkiraan'    => $akunPendapatanSirk['nama'],
                        'partner_nama'      => $agen->nama_agen,
                        'debet'             => 0,
                        'kredit'            => $sisaRounding,
                        'keterangan_baris'  => $ketPeriodeSirk,
                        'urutan'            => $urutan++,
                        'no_jurnal_baris'   => $noUrutJurnal,
                        'kode_gab_baris'    => 'JP_S',
                        'source_type'       => $srcType,
                        'source_id'         => $srcId,
                    ]);
                }

                $agen->increment('saldo_piutang', $omsetAgen);
            }

            $noJurnalSummary = count($createdJurnalNos) > 1
                ? $createdJurnalNos[0] . ' s/d ' . end($createdJurnalNos)
                : ($createdJurnalNos[0] ?? '-');
            $periodeLabel = $mode === 'harian' ? "tanggal {$tanggal}" : "bulan {$bulan}";
            LogHitungAkuntansi::create([
                'jenis'             => $logJenis,
                'tanggal_transaksi' => $tglPosting,
                'bulan_periode'     => $bulanInt,
                'tahun_periode'     => $tahunInt,
                'total_faktur'      => count($createdJurnalNos),
                'total_nominal'     => $totalOmset,
                'status'            => 'sukses',
                'nomor_jurnal'      => substr($noJurnalSummary, 0, 50),
                'user_id'           => auth()->id() ?? 1,
                'catatan'           => "Hitung omset sirkulasi {$periodeLabel} ({$daysInMonth} hari, " . count($createdJurnalNos) . " jurnal agen). No Jurnal: {$noJurnalSummary}",
            ]);

            AuditLogAkuntansi::catat(
                'HITUNG_PENJUALAN',
                'SIRKULASI',
                "Hitung omset sirkulasi {$periodeLabel} sebesar Rp " . number_format($totalOmset, 0, ',', '.') . " (" . count($createdJurnalNos) . " jurnal: {$noJurnalSummary})"
            );
        });

        $periodeMsg = $mode === 'harian' ? "tanggal " . Carbon::parse($tanggal)->format('d/m/Y') : "bulan {$bulan}";
        return redirect()->back()->with('success', "Penjualan sirkulasi {$periodeMsg} ({$daysInMonth} hari) berhasil dihitung dan diposting ke GL.");
    }

    /**
     * Sinkronkan / akumulasikan SirkulasiFakturBulanan & Faktur resmi setelah JP_S diposting.
     */
    private function syncPostedFakturBulananSirkulasi(string $bulan, $daftarAgen, array $perAgenCalc)
    {
        if (!Schema::hasTable('sirkulasi_faktur_bulanans')) {
            return collect();
        }

        $existingBulanan = SirkulasiFakturBulanan::where('periode_bulan', $bulan)->get()->keyBy('agen_id');
        $periodeKodeBukti = Carbon::parse($bulan . '-01')->format('mY');
        $tglFaktur = Carbon::parse($bulan . '-01')->endOfMonth()->toDateString();
        $jatuhTempo = Carbon::parse($bulan . '-01')->addMonth()->setDay(10)->toDateString();

        foreach ($daftarAgen as $agen) {
            $stats = $perAgenCalc[$agen->id] ?? [];
            $omsetAgen = (float) ($stats['nominal'] ?? 0);
            $eksAgen = (int) ($stats['eks_berbayar'] ?? 0);
            if ($omsetAgen <= 0) {
                continue;
            }

            $fakturBulanan = $existingBulanan->get($agen->id);
            if (!$fakturBulanan) {
                $kodeAgenPad = str_pad(preg_replace('/\D+/', '', (string) $agen->kode_agen) ?: (string) $agen->id, 4, '0', STR_PAD_LEFT);
                $noFaktur = "{$kodeAgenPad}/SIRK/{$periodeKodeBukti}";
                if (SirkulasiFakturBulanan::where('no_faktur', $noFaktur)->exists() || Faktur::where('no_faktur', $noFaktur)->exists()) {
                    $noFaktur = SirkulasiFakturBulanan::generateNoFaktur($bulan, (int) $agen->id);
                }

                $fakturBulanan = new SirkulasiFakturBulanan();
                $fakturBulanan->no_faktur = $noFaktur;
                $fakturBulanan->periode_bulan = $bulan;
                $fakturBulanan->agen_id = $agen->id;
                $fakturBulanan->total_oplah_kirim = 0;
                $fakturBulanan->total_retur_eks = 0;
                $fakturBulanan->total_tagihan_kotor = 0;
                $fakturBulanan->total_potongan_retur = 0;
                $fakturBulanan->total_terbayar = 0;
            }

            $newOplah = (int) $fakturBulanan->total_oplah_kirim + $eksAgen;
            $newKotor = round((float) $fakturBulanan->total_tagihan_kotor + $omsetAgen, 2);
            $newBersih = max(0.0, round($newKotor - (float) $fakturBulanan->total_potongan_retur, 2));
            $newSisa = max(0.0, round($newBersih - (float) $fakturBulanan->total_terbayar, 2));
            $statusBayar = $newSisa <= 0 ? 'lunas' : ((float) $fakturBulanan->total_terbayar > 0 ? 'sebagian' : 'belum_lunas');

            $fakturBulanan->kode_agen = $agen->kode_agen;
            $fakturBulanan->nama_agen = $agen->nama_agen;
            $fakturBulanan->kategori_agen = (string) $agen->kategori;
            $fakturBulanan->wilayah = $agen->wilayah;
            $fakturBulanan->total_oplah_kirim = $newOplah;
            $fakturBulanan->oplah_bersih = max(0, $newOplah - (int) $fakturBulanan->total_retur_eks);
            $fakturBulanan->tarif_per_eks = $newOplah > 0 ? round($newKotor / $newOplah, 2) : (float) $fakturBulanan->tarif_per_eks;
            $fakturBulanan->total_tagihan_kotor = $newKotor;
            $fakturBulanan->total_tagihan_bersih = $newBersih;
            $fakturBulanan->sisa_piutang = $newSisa;
            $fakturBulanan->status_pembayaran = $statusBayar;
            $fakturBulanan->tanggal_faktur = $fakturBulanan->tanggal_faktur ?: $tglFaktur;
            $fakturBulanan->jatuh_tempo = $fakturBulanan->jatuh_tempo ?: $jatuhTempo;
            $fakturBulanan->diterbitkan_oleh = auth()->id() ?? 1;
            $fakturBulanan->save();

            $customerMatch = \App\Models\Customer::firstOrCreate(
                ['nama_customer' => $agen->nama_agen, 'tipe' => 'sirkulasi'],
                [
                    'identitas'  => 'AGN-' . $agen->kode_agen,
                    'alamat'     => $agen->alamat ?? $agen->wilayah ?? '-',
                    'no_telepon' => $agen->telepon ?? '-',
                    'kota'       => $agen->wilayah ?? '-',
                ]
            );

            $fakturMaster = Faktur::where('no_faktur', $fakturBulanan->no_faktur)->first();
            if (!$fakturMaster) {
                $fakturMaster = new Faktur();
                $fakturMaster->no_faktur = $fakturBulanan->no_faktur;
                $fakturMaster->no_order = "SRK-{$bulan}-" . $agen->kode_agen;
                $fakturMaster->kategori = 'sirkulasi';
                $fakturMaster->tipe_faktur = 'bulanan';
                $fakturMaster->customer_id = $customerMatch->id;
                $fakturMaster->sales_nama = 'Divisi Sirkulasi';
                $fakturMaster->tanggal_faktur = $fakturBulanan->tanggal_faktur;
                $fakturMaster->jatuh_tempo = $fakturBulanan->jatuh_tempo;
                $fakturMaster->total_terbayar = (float) $fakturBulanan->total_terbayar;
                $fakturMaster->created_by = auth()->id() ?? 1;
            }
            $fakturMaster->brutto = $newKotor;
            $fakturMaster->diskon_nominal = (float) $fakturBulanan->total_potongan_retur;
            $fakturMaster->netto = $newBersih;
            $fakturMaster->total_tagihan = $newBersih;
            $fakturMaster->sisa_piutang = $newSisa;
            $fakturMaster->status = $newSisa <= 0 ? 'lunas' : ((float) $fakturMaster->total_terbayar > 0 ? 'cicilan' : 'belum_bayar');
            $fakturMaster->status_bayar = $newSisa <= 0 ? 'lunas' : 'belum_bayar';
            $fakturMaster->is_pulled_akuntansi = true;
            $fakturMaster->pulled_at = Carbon::now();
            $fakturMaster->save();

            $existingBulanan->put($agen->id, $fakturBulanan);
        }

        return $existingBulanan;
    }

    public function sirkulasiHitungPembayaran(Request $request)
    {
        $tanggalPilihan = $request->input('tanggal', Carbon::today()->toDateString());
        $sudahDihitung = LogHitungAkuntansi::where('jenis', 'pembayaran_sirkulasi')
            ->whereDate('tanggal_transaksi', $tanggalPilihan)
            ->where('status', 'sukses')
            ->exists();

        $logHitung = LogHitungAkuntansi::where('jenis', 'pembayaran_sirkulasi')
            ->whereDate('tanggal_transaksi', $tanggalPilihan)
            ->first();

        $logTarik = LogHitungAkuntansi::where('jenis', 'tarik_pembayaran_sirkulasi')
            ->whereDate('tanggal_transaksi', $tanggalPilihan)
            ->where('status', 'sukses')
            ->latest('id')
            ->first();
        $sudahDitarik = (bool) $logTarik || $sudahDihitung;

        $q = trim((string) $request->input('q', ''));
        $metode = $request->input('metode', 'all');

        $query = $this->accountingService->kasMasukAktif()
            ->with('agen')
            ->where(function ($sub) {
                $sub->where('status_tarik_akunting', true)
                    ->orWhere('is_pulled_accounting', true);
            })
            ->where(function ($sub) {
                $sub->where('kode_bagian', '02')
                    ->orWhere('tipe_transaksi', 'sirkulasi');
            })
            ->where(function ($sub) use ($tanggalPilihan) {
                $sub->whereDate('tgl_transaksi', $tanggalPilihan)
                    ->orWhereDate('tanggal_terima', $tanggalPilihan);
            });

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('no_kuitansi', 'like', "%{$q}%")
                    ->orWhere('no_bkm', 'like', "%{$q}%")
                    ->orWhere('no_faktur_ref', 'like', "%{$q}%")
                    ->orWhere('terima_dari', 'like', "%{$q}%")
                    ->orWhere('nama_pembayar', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%")
                    ->orWhereHas('agen', function ($agenQuery) use ($q) {
                        $agenQuery->where('nama_agen', 'like', "%{$q}%")
                                  ->orWhere('kode_agen', 'like', "%{$q}%");
                    });
            });
        }

        if ($metode !== 'all') {
            if ($metode === 'tunai') {
                $query->where(function ($sub) {
                    $sub->where('metode_bayar', 'tunai')
                        ->orWhere('bank_tujuan', 'like', '%kasir%');
                });
            } elseif ($metode === 'bca') {
                $query->where(function ($sub) {
                    $sub->where('metode_bayar', 'transfer')->where('bank_tujuan', 'like', '%bca%');
                });
            } elseif ($metode === 'bjb') {
                $query->where(function ($sub) {
                    $sub->where('metode_bayar', 'transfer')->where('bank_tujuan', 'like', '%bjb%');
                });
            } elseif ($metode === 'qris') {
                $query->where('metode_bayar', 'qris');
            } else {
                $query->where('metode_bayar', $metode);
            }
        }

        $daftarSetoran = $query->latest('id')->get();
        $installmentMap = $this->accountingService->buildFakturInstallmentMap(
            $daftarSetoran->pluck('no_faktur_ref')->filter()->unique()->values()->all()
        );

        $totalCount = $daftarSetoran->count();
        $totalSetoran = (float) $daftarSetoran->sum('jumlah_dibayar');
        $unpulledCount = $daftarSetoran->filter(fn ($km) => !$km->is_pulled_accounting)->count();
        if ($sudahDihitung && $unpulledCount > 0) {
            $sudahDihitung = false;
        }

        return view('pages.accounting.sirkulasi.hitung_pembayaran', compact(
            'tanggalPilihan',
            'sudahDihitung',
            'sudahDitarik',
            'logHitung',
            'logTarik',
            'daftarSetoran',
            'totalCount',
            'totalSetoran',
            'unpulledCount',
            'q',
            'metode',
            'installmentMap'
        ));
    }

    public function tarikSirkulasiPembayaran(Request $request)
    {
        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $result = $this->accountingService->tarikPembayaranSirkulasi($tanggal, auth()->id());

        if (!$result['success']) {
            return redirect()->route('accounting.sirkulasi.hitung-pembayaran', ['tanggal' => $tanggal])
                ->with('error', $result['message']);
        }

        return redirect()->route('accounting.sirkulasi.hitung-pembayaran', ['tanggal' => $tanggal])
            ->with('success', $result['message']);
    }

    public function prosesSirkulasiHitungPembayaran(Request $request)
    {
        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $result = $this->accountingService->prosesHitungPembayaranSirkulasi($tanggal, auth()->id(), false);

        if (!$result['success']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->back()->with('success', $result['message']);
    }

    public function sirkulasiKoreksi(Request $request)
    {
        $query = KoreksiPiutang::with('jurnal')->where('jenis', 'sirkulasi');

        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('no_bukti', 'like', "%{$keyword}%")
                  ->orWhere('nama_entitas', 'like', "%{$keyword}%")
                  ->orWhere('keterangan', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('dari')) {
            $query->whereDate('tanggal_koreksi', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('tanggal_koreksi', '<=', $request->sampai);
        }

        $daftarCn = $query->latest('id')->paginate(15)->withQueryString();
        // Hanya tampilkan agen yang memiliki piutang resmi (sudah diposting ke jurnal GL JP_S)
        $hasPostedJps = JurnalUmum::where('sumber', 'sirkulasi')
            ->where('kode_jurnal_gab', 'JP_S')
            ->where('status', 'posted')
            ->whereNull('reversed_by_jurnal_id')
            ->exists();

        if ($hasPostedJps) {
            $agenIdsWithPostedFaktur = SirkulasiFakturBulanan::where('sisa_piutang', '>', 0)
                ->pluck('agen_id')
                ->filter()
                ->unique()
                ->all();

            $daftarAgen = Agen::where('status', 'aktif')
                ->where(function ($q) use ($agenIdsWithPostedFaktur) {
                    $q->where('saldo_piutang', '>', 0);
                    if (!empty($agenIdsWithPostedFaktur)) {
                        $q->orWhereIn('id', $agenIdsWithPostedFaktur);
                    }
                })
                ->orderBy('nama_agen')
                ->get();
        } else {
            $daftarAgen = collect();
        }
        $nextNoBukti = KoreksiPiutang::generateNoBukti('sirkulasi');
        $pricing = $this->accountingService->getSirkulasiPricing();
        $hargaDefault = (float) ($pricing['harga_eceran'] ?? 3000);
        $hargaLanggananDefault = (float) ($pricing['harga_langganan'] ?? 3000);
        $hargaEceranDefault = (float) ($pricing['harga_eceran'] ?? 3000);
        $hargaAgenBesarDefault = (float) ($pricing['harga_eceran'] ?? 3000);
        $defaultPeriodeTagihan = SirkulasiFakturBulanan::where('sisa_piutang', '>', 0)
            ->orderByDesc('periode_bulan')
            ->value('periode_bulan') ?? Carbon::now()->format('Y-m');

        $stats = [
            'total_nota'             => KoreksiPiutang::where('jenis', 'sirkulasi')->count(),
            'total_nominal'          => (float) KoreksiPiutang::where('jenis', 'sirkulasi')->sum('jumlah_koreksi'),
            'total_nominal_langganan'=> (float) KoreksiPiutang::where('jenis', 'sirkulasi')->sum('nominal_koreksi_langganan'),
            'total_nominal_eceran'   => (float) KoreksiPiutang::where('jenis', 'sirkulasi')->sum('nominal_koreksi_eceran'),
            'total_agen'             => KoreksiPiutang::where('jenis', 'sirkulasi')->distinct('nama_entitas')->count('nama_entitas'),
        ];

        return view('pages.accounting.sirkulasi.koreksi', compact(
            'daftarCn',
            'daftarAgen',
            'nextNoBukti',
            'stats',
            'hargaDefault',
            'hargaLanggananDefault',
            'hargaEceranDefault',
            'hargaAgenBesarDefault',
            'defaultPeriodeTagihan'
        ));
    }

    public function storeSirkulasiKoreksi(Request $request)
    {
        $isSplitMode = $request->hasAny([
            'kirim_langganan_eks',
            'terjual_langganan_eks',
            'eksemplar_langganan',
            'kirim_eceran_eks',
            'terjual_eceran_eks',
            'eksemplar_eceran',
        ]);

        if ($isSplitMode) {
            $request->validate([
                'agen_id'               => 'required|exists:agens,id',
                'tanggal'               => 'required|date',
                'periode_tagihan'       => 'nullable|date_format:Y-m',
                'kirim_langganan_eks'   => 'nullable|integer|min:0',
                'terjual_langganan_eks' => 'nullable|integer|min:0',
                'harga_langganan'       => 'nullable|numeric|min:0',
                'eksemplar_langganan'   => 'nullable|integer|min:0',
                'kirim_eceran_eks'      => 'nullable|integer|min:0',
                'terjual_eceran_eks'    => 'nullable|integer|min:0',
                'harga_eceran'          => 'nullable|numeric|min:0',
                'eksemplar_eceran'      => 'nullable|integer|min:0',
                'alasan'                => 'required|string|max:255',
            ]);
        } else {
            $request->validate([
                'agen_id'          => 'required|exists:agens,id',
                'tanggal'          => 'required|date',
                'periode_tagihan'  => 'nullable|date_format:Y-m',
                'jumlah_eksemplar' => 'required|integer|min:1',
                'harga_eksemplar'  => 'required|numeric|min:1',
                'alasan'           => 'required|string|max:255',
            ]);
        }

        $periodeKey = Carbon::parse($request->tanggal)->format('Y-m');
        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->with('error', "Periode {$periodeKey} sudah ditutup (terkunci). Penerbitan nota kredit retur sirkulasi ditolak.");
        }

        $agen = Agen::findOrFail($request->agen_id);
        $pricing = $this->accountingService->getSirkulasiPricing();
        $isAgenBesar = in_array((string) ($agen->kategori ?? ''), ['11', 'agen_besar'], true);
        $defaultHargaL = (float) ($pricing['harga_langganan'] ?? 3000);
        $defaultHargaE = (float) ($pricing['harga_eceran'] ?? 3000);

        $periodeTagihan = $request->input('periode_tagihan') ?: $periodeKey;

        if ($isSplitMode) {
            $kirimL = max(0, (int) $request->input('kirim_langganan_eks', 0));
            $terjualL = max(0, (int) $request->input('terjual_langganan_eks', 0));
            $hargaL = $request->filled('harga_langganan')
                ? max(0, (float) $request->input('harga_langganan'))
                : $defaultHargaL;

            if ($kirimL > 0) {
                if ($terjualL > $kirimL) {
                    return redirect()->back()->withInput()->with('error', 'Jumlah eksemplar Langganan terjual/dibayar tidak boleh melebihi total kirim Langganan.');
                }
                $returL = max(0, $kirimL - $terjualL);
            } else {
                $returL = max(0, (int) $request->input('eksemplar_langganan', 0));
                $kirimL = $returL;
                $terjualL = 0;
            }
            $nominalL = round($returL * $hargaL, 2);

            $kirimE = max(0, (int) $request->input('kirim_eceran_eks', 0));
            $terjualE = max(0, (int) $request->input('terjual_eceran_eks', 0));
            $hargaE = $request->filled('harga_eceran')
                ? max(0, (float) $request->input('harga_eceran'))
                : $defaultHargaE;

            if ($kirimE > 0) {
                if ($terjualE > $kirimE) {
                    return redirect()->back()->withInput()->with('error', 'Jumlah eksemplar Eceran terjual/dibayar tidak boleh melebihi total kirim Eceran.');
                }
                $returE = max(0, $kirimE - $terjualE);
            } else {
                $returE = max(0, (int) $request->input('eksemplar_eceran', 0));
                $kirimE = $returE;
                $terjualE = 0;
            }
            $nominalE = round($returE * $hargaE, 2);

            $totalReturEks = $returL + $returE;
            $jumlahKoreksi = round($nominalL + $nominalE, 2);

            if ($jumlahKoreksi <= 0 || $totalReturEks <= 0) {
                return redirect()->back()->withInput()->with('error', 'Total sisa / retur Credit Note harus lebih dari Rp 0 (minimal Langganan atau Eceran memiliki sisa eksemplar).');
            }
        } else {
            $kirimL = 0;
            $terjualL = 0;
            $hargaL = $defaultHargaL;
            $returL = 0;
            $nominalL = 0.0;

            $returE = (int) $request->jumlah_eksemplar;
            $kirimE = $returE;
            $terjualE = 0;
            $hargaE = (float) $request->harga_eksemplar;
            $nominalE = round($returE * $hargaE, 2);

            $totalReturEks = $returE;
            $jumlahKoreksi = $nominalE;
        }

        $saldoSebelum = (float) $agen->saldo_piutang;
        $akunPiutangSirk = $this->accountingService->getMappedAccount('piutang_sirkulasi');

        $noBukti = DB::transaction(function () use (
            $request,
            $agen,
            $periodeTagihan,
            $kirimL,
            $terjualL,
            $hargaL,
            $returL,
            $nominalL,
            $kirimE,
            $terjualE,
            $hargaE,
            $returE,
            $nominalE,
            $jumlahKoreksi,
            $saldoSebelum,
            $akunPiutangSirk
        ) {
            $noBukti = KoreksiPiutang::generateNoBukti('sirkulasi', $request->tanggal);

            $ketParts = [];
            if ($returL > 0) {
                $ketParts[] = "Langganan {$returL} eks @ Rp " . number_format($hargaL, 0, ',', '.') . " = Rp " . number_format($nominalL, 0, ',', '.');
            }
            if ($returE > 0) {
                $ketParts[] = "Eceran {$returE} eks @ Rp " . number_format($hargaE, 0, ',', '.') . " = Rp " . number_format($nominalE, 0, ',', '.');
            }
            $rincianKet = implode(' | ', $ketParts);

            KoreksiPiutang::create([
                'no_bukti'                  => $noBukti,
                'jenis'                     => 'sirkulasi',
                'tanggal_koreksi'           => $request->tanggal,
                'periode_tagihan'           => $periodeTagihan,
                'faktur_id'                 => $agen->id,
                'no_faktur'                 => "RETUR-{$agen->kode_agen}",
                'no_order'                  => "L:{$returL}/E:{$returE}",
                'kode_perkiraan'            => $akunPiutangSirk['kode'],
                'nama_entitas'              => $agen->nama_agen,
                'alamat'                    => $agen->wilayah,
                'nilai_penjualan'           => $saldoSebelum,
                'jumlah_koreksi'            => $jumlahKoreksi,
                'saldo_setelah_koreksi'     => $saldoSebelum,
                'kirim_langganan_eks'       => $kirimL,
                'terjual_langganan_eks'     => $terjualL,
                'harga_langganan'           => $hargaL,
                'nominal_koreksi_langganan' => $nominalL,
                'eksemplar_langganan'       => $returL,
                'kirim_eceran_eks'          => $kirimE,
                'terjual_eceran_eks'        => $terjualE,
                'harga_eceran'              => $hargaE,
                'nominal_koreksi_eceran'    => $nominalE,
                'eksemplar_eceran'          => $returE,
                'harga_koran'               => $hargaE > 0 ? $hargaE : $hargaL,
                'keterangan'                => "{$rincianKet} - {$request->alasan}",
                'jurnal_umum_id'            => null,
                'user_id'                   => auth()->id() ?? 1,
            ]);

            return $noBukti;
        });

        return redirect()->back()->with('success', "Draft retur sirkulasi {$noBukti} senilai Rp " . number_format($jumlahKoreksi, 0, ',', '.') . " berhasil disimpan (belum diposting). Silakan klik Posting GL untuk memproses ke Jurnal Umum.");
    }

    public function postingSirkulasiKoreksi(Request $request, $id)
    {
        $cn = KoreksiPiutang::where('jenis', 'sirkulasi')->findOrFail($id);

        if ($cn->jurnal_umum_id) {
            return redirect()->back()->with('error', "Nota kredit {$cn->no_bukti} sudah diposting ke Jurnal Umum.");
        }

        $agen = Agen::find($cn->faktur_id) ?? Agen::where('nama_agen', $cn->nama_entitas)->first();
        if (!$agen) {
            return redirect()->back()->with('error', "Data agen untuk {$cn->no_bukti} tidak ditemukan.");
        }

        $periodeTagihan = $cn->periode_tagihan ?: Carbon::parse($cn->tanggal_koreksi)->format('Y-m');
        $returL = (int) ($cn->eksemplar_langganan ?? 0);
        $returE = (int) ($cn->eksemplar_eceran ?? 0);
        $nominalL = (float) ($cn->nominal_koreksi_langganan ?? 0);
        $nominalE = (float) ($cn->nominal_koreksi_eceran ?? 0);
        $totalReturEks = $returL + $returE;
        $jumlahKoreksi = (float) $cn->jumlah_koreksi;

        $akunReturLangganan = $this->accountingService->getMappedAccount('retur_sirkulasi_langganan');
        $akunReturEceran = $this->accountingService->getMappedAccount('retur_sirkulasi_eceran');
        $akunReturSirk = $this->accountingService->getMappedAccount('retur_sirkulasi');
        $akunPiutangSirk = $this->accountingService->getMappedAccount('piutang_sirkulasi');
        $akunReturLModel = AkunPerkiraan::where('kode_perkiraan', $akunReturLangganan['kode'])->first()
            ?? AkunPerkiraan::where('kode_perkiraan', $akunReturSirk['kode'])->first();
        $akunReturEModel = AkunPerkiraan::where('kode_perkiraan', $akunReturEceran['kode'])->first()
            ?? AkunPerkiraan::where('kode_perkiraan', $akunReturSirk['kode'])->first();
        $akunPiutangModel = AkunPerkiraan::where('kode_perkiraan', $akunPiutangSirk['kode'])->first();

        $noJurnalCreated = DB::transaction(function () use (
            $cn,
            $agen,
            $periodeTagihan,
            $returL,
            $nominalL,
            $returE,
            $nominalE,
            $totalReturEks,
            $jumlahKoreksi,
            $akunReturLangganan,
            $akunReturEceran,
            $akunReturSirk,
            $akunPiutangSirk,
            $akunReturLModel,
            $akunReturEModel,
            $akunPiutangModel
        ) {
            $lockedCn = KoreksiPiutang::lockForUpdate()->findOrFail($cn->id);
            if ($lockedCn->jurnal_umum_id) {
                throw new \RuntimeException("Nota kredit {$lockedCn->no_bukti} sudah diposting sebelumnya.");
            }

            $tglKoreksi = $lockedCn->tanggal_koreksi ? Carbon::parse($lockedCn->tanggal_koreksi)->toDateString() : now()->toDateString();
            $noBukti = $lockedCn->no_bukti;
            $gabCnSirk = JurnalUmum::deriveKodeGab('sirkulasi', 'auto', $noBukti);
            $noJurnal = JurnalUmum::generateNomorJurnal($tglKoreksi, $gabCnSirk);

            $bulanCnLabel = JurnalUmum::formatBulanTahunId($periodeTagihan);
            $ketCnHeader = "CN SIRK {$bulanCnLabel} - {$agen->nama_agen} ({$lockedCn->keterangan})";

            $jurnal = JurnalUmum::create([
                'no_jurnal'       => $noJurnal,
                'no_urut_jurnal'  => JurnalUmum::extractNoUrutFromNoJurnal($noJurnal),
                'tanggal'         => $tglKoreksi,
                'tanggal_entry'   => now()->toDateString(),
                'tipe'            => 'auto',
                'sumber'          => 'sirkulasi',
                'kode_jurnal_gab' => 'CN_S',
                'jurnal_id_kode'  => JurnalUmum::resolveJurnalIdFromGab('CN_S'),
                'referensi'       => $noBukti,
                'source_type'     => Agen::class,
                'source_id'       => $agen->id,
                'keterangan'      => $ketCnHeader,
                'total_debet'     => $jumlahKoreksi,
                'total_kredit'    => $jumlahKoreksi,
                'is_balanced'     => true,
                'status'          => 'posted',
                'user_id'         => auth()->id() ?? 1,
                'approved_by'     => auth()->id() ?? 1,
                'approved_at'     => now(),
            ]);

            $urutan = 1;
            $pairSeqCn = 1;

            if ($nominalL > 0) {
                $noJrlCnL = $pairSeqCn++;
                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $jurnal->id,
                    'akun_perkiraan_id' => $akunReturLModel?->id,
                    'kode_bidang'       => $akunReturLModel?->kode_bidang ?? '02',
                    'kode_perkiraan'    => $akunReturLangganan['kode'] ?: $akunReturSirk['kode'],
                    'nomor_bukti'       => $noBukti,
                    'tanggal_transaksi' => $tglKoreksi,
                    'nama_perkiraan'    => $akunReturLangganan['nama'] ?: 'Retur Sirkulasi Langganan',
                    'partner_nama'      => $agen->nama_agen,
                    'keterangan_baris'  => "CN SIRK {$bulanCnLabel} ({$returL} eks Langganan)",
                    'debet'             => $nominalL,
                    'kredit'            => 0,
                    'urutan'            => $urutan++,
                    'no_jurnal_baris'   => $noJrlCnL,
                    'kode_gab_baris'    => 'CN_S',
                    'source_type'       => Agen::class,
                    'source_id'         => $agen->id,
                ]);

                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $jurnal->id,
                    'akun_perkiraan_id' => $akunPiutangModel?->id,
                    'kode_bidang'       => $akunPiutangModel?->kode_bidang ?? '02',
                    'kode_perkiraan'    => $akunPiutangSirk['kode'],
                    'nomor_bukti'       => $noBukti,
                    'tanggal_transaksi' => $tglKoreksi,
                    'nama_perkiraan'    => $akunPiutangSirk['nama'],
                    'partner_nama'      => $agen->nama_agen,
                    'keterangan_baris'  => "CN SIRK {$bulanCnLabel} ({$returL} eks Langganan)",
                    'debet'             => 0,
                    'kredit'            => $nominalL,
                    'urutan'            => $urutan++,
                    'no_jurnal_baris'   => $noJrlCnL,
                    'kode_gab_baris'    => 'CN_S',
                    'source_type'       => Agen::class,
                    'source_id'         => $agen->id,
                ]);
            }

            if ($nominalE > 0) {
                $noJrlCnE = $pairSeqCn++;
                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $jurnal->id,
                    'akun_perkiraan_id' => $akunReturEModel?->id,
                    'kode_bidang'       => $akunReturEModel?->kode_bidang ?? '02',
                    'kode_perkiraan'    => $akunReturEceran['kode'] ?: $akunReturSirk['kode'],
                    'nomor_bukti'       => $noBukti,
                    'tanggal_transaksi' => $tglKoreksi,
                    'nama_perkiraan'    => $akunReturEceran['nama'] ?: 'Retur Sirkulasi Eceran',
                    'partner_nama'      => $agen->nama_agen,
                    'keterangan_baris'  => "CN SIRK {$bulanCnLabel} ({$returE} eks Eceran)",
                    'debet'             => $nominalE,
                    'kredit'            => 0,
                    'urutan'            => $urutan++,
                    'no_jurnal_baris'   => $noJrlCnE,
                    'kode_gab_baris'    => 'CN_S',
                    'source_type'       => Agen::class,
                    'source_id'         => $agen->id,
                ]);

                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $jurnal->id,
                    'akun_perkiraan_id' => $akunPiutangModel?->id,
                    'kode_bidang'       => $akunPiutangModel?->kode_bidang ?? '02',
                    'kode_perkiraan'    => $akunPiutangSirk['kode'],
                    'nomor_bukti'       => $noBukti,
                    'tanggal_transaksi' => $tglKoreksi,
                    'nama_perkiraan'    => $akunPiutangSirk['nama'],
                    'partner_nama'      => $agen->nama_agen,
                    'keterangan_baris'  => "CN SIRK {$bulanCnLabel} ({$returE} eks Eceran)",
                    'debet'             => 0,
                    'kredit'            => $nominalE,
                    'urutan'            => $urutan++,
                    'no_jurnal_baris'   => $noJrlCnE,
                    'kode_gab_baris'    => 'CN_S',
                    'source_type'       => Agen::class,
                    'source_id'         => $agen->id,
                ]);
            }

            $saldoSebelum = (float) $agen->saldo_piutang;
            $saldoSetelah = max(0, $saldoSebelum - $jumlahKoreksi);

            $lockedCn->update([
                'nilai_penjualan'       => $saldoSebelum,
                'saldo_setelah_koreksi' => $saldoSetelah,
                'jurnal_umum_id'        => $jurnal->id,
            ]);

            $agen->update(['saldo_piutang' => $saldoSetelah]);

            $fakturBulanan = SirkulasiFakturBulanan::where('periode_bulan', $periodeTagihan)
                ->where('agen_id', $agen->id)
                ->first();
            if ($fakturBulanan) {
                $fakturBulanan->total_retur_eks = (int) $fakturBulanan->total_retur_eks + $totalReturEks;
                $fakturBulanan->oplah_bersih = max(0, (int) $fakturBulanan->total_oplah_kirim - (int) $fakturBulanan->total_retur_eks);
                $fakturBulanan->total_potongan_retur = (float) $fakturBulanan->total_potongan_retur + $jumlahKoreksi;
                $fakturBulanan->total_tagihan_bersih = max(0, (float) $fakturBulanan->total_tagihan_bersih - $jumlahKoreksi);
                $fakturBulanan->sisa_piutang = max(0, (float) $fakturBulanan->total_tagihan_bersih - (float) $fakturBulanan->total_terbayar);
                $fakturBulanan->status_pembayaran = $fakturBulanan->sisa_piutang <= 0 ? 'lunas' : ((float) $fakturBulanan->total_terbayar > 0 ? 'sebagian' : 'belum_lunas');
                $fakturBulanan->save();

                $fMaster = Faktur::where('no_faktur', $fakturBulanan->no_faktur)->first();
                if ($fMaster) {
                    $fMaster->diskon_nominal = $fakturBulanan->total_potongan_retur;
                    $fMaster->netto = $fakturBulanan->total_tagihan_bersih;
                    $fMaster->total_tagihan = $fakturBulanan->total_tagihan_bersih;
                    $fMaster->sisa_piutang = $fakturBulanan->sisa_piutang;
                    $fMaster->status = $fMaster->sisa_piutang <= 0 ? 'lunas' : ($fMaster->total_terbayar > 0 ? 'cicilan' : 'belum_bayar');
                    $fMaster->status_bayar = $fMaster->sisa_piutang <= 0 ? 'lunas' : ($fMaster->total_terbayar > 0 ? 'sebagian' : 'belum_bayar');
                    $fMaster->save();
                }
            }

            AuditLogAkuntansi::catat(
                'RETUR_KORAN',
                'SIRKULASI',
                "Posting {$noBukti} untuk agen {$agen->nama_agen} (Periode {$periodeTagihan}, Total Rp " . number_format($jumlahKoreksi, 0, ',', '.') . ", Jurnal {$noJurnal})"
            );

            return $noJurnal;
        });

        return redirect()->back()->with('success', "Nota kredit {$cn->no_bukti} berhasil diposting ke Jurnal Umum ({$noJurnalCreated}) dan saldo piutang agen diperbarui.");
    }

    public function destroySirkulasiKoreksi($id)
    {
        $cn = KoreksiPiutang::where('jenis', 'sirkulasi')->findOrFail($id);

        if ($cn->jurnal_umum_id) {
            return redirect()->back()->with('error', "Nota kredit {$cn->no_bukti} sudah diposting ke Jurnal Umum dan tidak dapat dihapus.");
        }

        $noBukti = $cn->no_bukti;
        $cn->delete();

        return redirect()->back()->with('success', "Draft retur sirkulasi {$noBukti} berhasil dihapus.");
    }

    public function cetakSirkulasiKoreksi($id)
    {
        $koreksi = KoreksiPiutang::findOrFail($id);
        return view('pages.accounting.sirkulasi.cetak_koreksi', compact('koreksi'));
    }

    public function sirkulasiFakturBulanan(Request $request)
    {
        $bulanPilihan = $request->input('bulan', Carbon::now()->format('Y-m'));
        $statusBayar = $request->input('status', 'all');
        $search = trim((string) $request->input('q', ''));

        $query = SirkulasiFakturBulanan::where('periode_bulan', $bulanPilihan);

        if ($statusBayar !== 'all') {
            $query->where('status_pembayaran', $statusBayar);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_agen', 'like', "%{$search}%")
                  ->orWhere('kode_agen', 'like', "%{$search}%")
                  ->orWhere('no_faktur', 'like', "%{$search}%");
            });
        }

        $fakturList = $query->orderBy('no_faktur')->paginate(20)->withQueryString();
        $installmentMap = $this->accountingService->buildFakturInstallmentMap(
            $fakturList->pluck('no_faktur')->all()
        );

        $baseQuery = SirkulasiFakturBulanan::where('periode_bulan', $bulanPilihan);
        $totalFakturCount = $baseQuery->count();
        $totalOplahGross = (int) $baseQuery->sum('total_oplah_kirim');
        $totalReturEks = (int) $baseQuery->sum('total_retur_eks');
        $totalOplahNetto = (int) $baseQuery->sum('oplah_bersih');
        $totalTagihanKotor = (float) $baseQuery->sum('total_tagihan_kotor');
        $totalPotonganRetur = (float) $baseQuery->sum('total_potongan_retur');
        $totalTagihanBersih = (float) $baseQuery->sum('total_tagihan_bersih');
        $totalTerbayar = (float) $baseQuery->sum('total_terbayar');
        $totalSisaPiutang = (float) $baseQuery->sum('sisa_piutang');

        // Hanya tampilkan agen yang memiliki piutang resmi (sudah diposting ke jurnal GL JP_S)
        $hasPostedJps = JurnalUmum::where('sumber', 'sirkulasi')
            ->where('kode_jurnal_gab', 'JP_S')
            ->where('status', 'posted')
            ->whereNull('reversed_by_jurnal_id')
            ->exists();

        if ($hasPostedJps) {
            $agenIdsWithPostedFaktur = SirkulasiFakturBulanan::where('sisa_piutang', '>', 0)
                ->pluck('agen_id')
                ->filter()
                ->unique()
                ->all();

            $daftarAgen = Agen::where('status', 'aktif')
                ->where(function ($q) use ($agenIdsWithPostedFaktur) {
                    $q->where('saldo_piutang', '>', 0);
                    if (!empty($agenIdsWithPostedFaktur)) {
                        $q->orWhereIn('id', $agenIdsWithPostedFaktur);
                    }
                })
                ->orderBy('nama_agen')
                ->get();
        } else {
            $daftarAgen = collect();
        }
        $returList = SirkulasiRetur::where('periode_bulan', $bulanPilihan)->latest()->get();

        return view('pages.accounting.sirkulasi.faktur_bulanan', compact(
            'bulanPilihan',
            'statusBayar',
            'search',
            'fakturList',
            'totalFakturCount',
            'totalOplahGross',
            'totalReturEks',
            'totalOplahNetto',
            'totalTagihanKotor',
            'totalPotonganRetur',
            'totalTagihanBersih',
            'totalTerbayar',
            'totalSisaPiutang',
            'daftarAgen',
            'returList',
            'installmentMap'
        ));
    }

    public function prosesGenerateFakturBulanan(Request $request)
    {
        $bulanPilihan = $request->input('bulan', Carbon::now()->format('Y-m'));
        if (PeriodeAkuntansi::isPeriodeLocked($bulanPilihan)) {
            return redirect()->back()->with('error', "Periode {$bulanPilihan} sudah ditutup (terkunci). Pembuatan Faktur Bulanan ditolak.");
        }

        $startMonth = Carbon::parse($bulanPilihan . '-01')->startOfMonth()->toDateString();
        $endMonth = Carbon::parse($bulanPilihan . '-01')->endOfMonth()->toDateString();
        $daysInMonth = Carbon::parse($bulanPilihan . '-01')->daysInMonth;

        $unclosedDates = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateStr = sprintf('%s-%02d', $bulanPilihan, $d);
            if (!SirkulasiDataService::isTanggalClosedForAccounting($dateStr)) {
                $unclosedDates[] = $dateStr;
            }
        }

        $calc = $this->accountingService->hitungOmsetSirkulasiRange($startMonth, $endMonth, $unclosedDates);
        $daftarAgen = $calc['daftar_agen'];
        $pricing = $calc['pricing'];
        $hargaBesar = (float) ($pricing['harga_eceran'] ?? 3000);
        $hargaSub = (float) $pricing['harga_eceran'];

        // Pre-fetch jatah harian 1 bulan sekali saja (hilangkan N+1 di dalam loop agen)
        $monthlyMaps = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateStr = sprintf('%s-%02d', $bulanPilihan, $d);
            $monthlyMaps[$dateStr] = SirkulasiDataService::getJatahHarianMap($dateStr);
        }

        // Pre-fetch retur disetujui & no_bapr & faktur bulanan existing per agen
        $returSums = SirkulasiRetur::where('periode_bulan', $bulanPilihan)
            ->where('status', 'disetujui')
            ->selectRaw('agen_id, COALESCE(SUM(jumlah_retur_disetujui), 0) as total_retur, MAX(no_bapr) as latest_bapr')
            ->groupBy('agen_id')
            ->get()
            ->keyBy('agen_id');

        $existingBulanan = SirkulasiFakturBulanan::where('periode_bulan', $bulanPilihan)
            ->get()
            ->keyBy('agen_id');

        $tglFaktur = Carbon::parse($bulanPilihan . '-01')->endOfMonth()->toDateString();
        $jatuhTempo = Carbon::parse($bulanPilihan . '-01')->addMonth()->setDay(10)->toDateString();

        $paidRatio = 1.0;

        $perAgenCalc = $calc['per_agen'];
        DB::transaction(function () use ($bulanPilihan, $daftarAgen, $daysInMonth, $pricing, $hargaBesar, $hargaSub, $paidRatio, $tglFaktur, $jatuhTempo, $monthlyMaps, $returSums, $existingBulanan, $perAgenCalc) {
            $maxExistingIdx = 0;
            foreach ($existingBulanan as $ex) {
                if (preg_match('/-(\d+)$/', (string) $ex->no_faktur, $m)) {
                    $maxExistingIdx = max($maxExistingIdx, (int) $m[1]);
                }
            }
            $index = max(1, $maxExistingIdx + 1);

            foreach ($daftarAgen as $agen) {
                $rincianHarian = [];
                for ($d = 1; $d <= $daysInMonth; $d++) {
                    $dateStr = sprintf('%s-%02d', $bulanPilihan, $d);
                    $custom = $monthlyMaps[$dateStr][$agen->id] ?? null;
                    $calcDay = $this->accountingService->hitungNilaiJatahAgenHarian($agen, $custom, $pricing);
                    $rincianHarian[] = [
                        'tanggal' => $dateStr,
                        'hari'    => $d,
                        'oplah'   => $calcDay['eks_berbayar'],
                    ];
                }

                $glAgen = $perAgenCalc[$agen->id] ?? ['eks_berbayar' => 0, 'nominal' => 0.0];
                $totalOplahKirim = (int) ($glAgen['eks_berbayar'] ?? 0);
                $totalTagihanKotor = (float) ($glAgen['nominal'] ?? 0.0);

                $returInfo = $returSums->get($agen->id);
                $totalReturApproved = (int) ($returInfo->total_retur ?? 0);
                $baprLatest = $returInfo->latest_bapr ?? null;

                $oplahBersih = max(0, $totalOplahKirim - $totalReturApproved);

                $isBesar = in_array((string) $agen->kategori, ['11', 'agen_besar'], true);
                $tarif = $totalOplahKirim > 0
                    ? round($totalTagihanKotor / $totalOplahKirim, 2)
                    : ($isBesar ? $hargaBesar : $hargaSub);

                $totalPotonganRetur = $totalReturApproved * ($isBesar ? $hargaBesar : $hargaSub);

                $cnSirPotongan = (float) KoreksiPiutang::where('jenis', 'sirkulasi')
                    ->where('faktur_id', $agen->id)
                    ->where(function ($q) use ($bulanPilihan) {
                        $q->where('periode_tagihan', $bulanPilihan)
                          ->orWhere(function ($sub) use ($bulanPilihan) {
                              $sub->whereNull('periode_tagihan')
                                  ->whereDate('tanggal_koreksi', '>=', substr($bulanPilihan, 0, 7) . '-01')
                                  ->whereDate('tanggal_koreksi', '<=', Carbon::parse($bulanPilihan . '-01')->endOfMonth()->toDateString());
                          });
                    })
                    ->sum('jumlah_koreksi');
                $totalPotonganGabungan = $totalPotonganRetur + $cnSirPotongan;
                $totalTagihanBersih = max(0, $totalTagihanKotor - $totalPotonganGabungan);

                $fakturBulanan = $existingBulanan->get($agen->id);

                if (!$fakturBulanan) {
                    $noFaktur = SirkulasiFakturBulanan::generateNoFaktur($bulanPilihan, $index++);
                    while (SirkulasiFakturBulanan::where('no_faktur', $noFaktur)->exists()) {
                        $noFaktur = SirkulasiFakturBulanan::generateNoFaktur($bulanPilihan, $index++);
                    }
                    $fakturBulanan = new SirkulasiFakturBulanan();
                    $fakturBulanan->no_faktur = $noFaktur;
                    $fakturBulanan->periode_bulan = $bulanPilihan;
                    $fakturBulanan->agen_id = $agen->id;
                    $fakturBulanan->total_terbayar = 0;
                }

                $sisaPiutang = max(0, $totalTagihanBersih - (float) $fakturBulanan->total_terbayar);
                $statusBayar = $sisaPiutang <= 0 ? 'lunas' : ((float) $fakturBulanan->total_terbayar > 0 ? 'sebagian' : 'belum_lunas');

                $fakturBulanan->kode_agen = $agen->kode_agen;
                $fakturBulanan->nama_agen = $agen->nama_agen;
                $fakturBulanan->kategori_agen = (string) $agen->kategori;
                $fakturBulanan->wilayah = $agen->wilayah;
                $fakturBulanan->total_oplah_kirim = $totalOplahKirim;
                $fakturBulanan->total_retur_eks = $totalReturApproved;
                $fakturBulanan->oplah_bersih = $oplahBersih;
                $fakturBulanan->tarif_per_eks = $tarif;
                $fakturBulanan->total_tagihan_kotor = $totalTagihanKotor;
                $fakturBulanan->total_potongan_retur = $totalPotonganGabungan;
                $fakturBulanan->total_tagihan_bersih = $totalTagihanBersih;
                $fakturBulanan->sisa_piutang = $sisaPiutang;
                $fakturBulanan->status_pembayaran = $statusBayar;
                $fakturBulanan->rincian_harian = $rincianHarian;
                $fakturBulanan->no_bapr = $baprLatest;
                $fakturBulanan->tanggal_faktur = $tglFaktur;
                $fakturBulanan->jatuh_tempo = $jatuhTempo;
                $fakturBulanan->diterbitkan_oleh = auth()->id();
                $fakturBulanan->save();

                $customerMatch = \App\Models\Customer::firstOrCreate(
                    ['nama_customer' => $agen->nama_agen, 'tipe' => 'sirkulasi'],
                    [
                        'identitas'  => 'AGN-' . $agen->kode_agen,
                        'alamat'     => $agen->alamat ?? $agen->wilayah ?? '-',
                        'no_telepon' => $agen->telepon ?? '-',
                        'kota'       => $agen->wilayah ?? '-',
                    ]
                );

                $fakturMaster = Faktur::where('no_faktur', $fakturBulanan->no_faktur)->first();
                if (!$fakturMaster) {
                    $fakturMaster = new Faktur();
                    $fakturMaster->no_faktur = $fakturBulanan->no_faktur;
                    $fakturMaster->no_order = "SRK-{$bulanPilihan}-" . $agen->kode_agen;
                    $fakturMaster->kategori = 'sirkulasi';
                    $fakturMaster->tipe_faktur = 'bulanan';
                    $fakturMaster->customer_id = $customerMatch->id;
                    $fakturMaster->sales_nama = 'Divisi Sirkulasi';
                    $fakturMaster->tanggal_faktur = $tglFaktur;
                    $fakturMaster->jatuh_tempo = $jatuhTempo;
                    $fakturMaster->total_terbayar = 0;
                    $fakturMaster->created_by = auth()->id() ?? 1;
                }
                $fakturMaster->brutto = $totalTagihanKotor;
                $fakturMaster->diskon_nominal = $totalPotonganGabungan;
                $fakturMaster->netto = $totalTagihanBersih;
                $fakturMaster->total_tagihan = $totalTagihanBersih;
                $fakturMaster->sisa_piutang = $sisaPiutang;
                $fakturMaster->status = $sisaPiutang <= 0 ? 'lunas' : 'belum_bayar';
                $fakturMaster->status_bayar = $sisaPiutang <= 0 ? 'lunas' : 'belum_bayar';
                $fakturMaster->is_pulled_akuntansi = true;
                $fakturMaster->pulled_at = Carbon::now();
                $fakturMaster->rincian_biaya = [
                    'periode'   => $bulanPilihan,
                    'kirim_eks' => $totalOplahKirim,
                    'retur_eks' => $totalReturApproved,
                    'nett_eks'  => $oplahBersih,
                    'tarif'     => $tarif,
                    'no_bapr'   => $baprLatest,
                ];
                $fakturMaster->save();
            }

            AuditLogAkuntansi::catat(
                'GENERATE_FAKTUR_BULANAN',
                'SIRKULASI',
                "Penerbitan Faktur Sirkulasi Bulanan Terkonsolidasi periode {$bulanPilihan} untuk " . $daftarAgen->count() . " agen."
            );
        });

        return redirect()->back()->with('success', "Faktur Sirkulasi Bulanan periode {$bulanPilihan} berhasil di-generate dan siap ditagihkan ke Agen.");
    }

    public function storeVerifikasiRetur(Request $request)
    {
        $request->validate([
            'periode_bulan'          => 'required|string',
            'agen_id'                => 'required|exists:agens,id',
            'tanggal_retur'          => 'required|date',
            'jumlah_retur_disetujui' => 'required|integer|min:0',
            'jumlah_retur_fisik'     => 'nullable|integer|min:0',
            'catatan_kondisi'        => 'nullable|string',
        ]);

        $agen = Agen::findOrFail($request->agen_id);
        $periodeBulan = $request->periode_bulan;

        $periodeReturKey = Carbon::parse($request->tanggal_retur)->format('Y-m');
        if (PeriodeAkuntansi::isPeriodeLocked($periodeBulan) || PeriodeAkuntansi::isPeriodeLocked($periodeReturKey)) {
            return redirect()->back()->with('error', "Periode {$periodeBulan} / {$periodeReturKey} sudah ditutup (terkunci). Verifikasi retur BAPR ditolak.");
        }

        $noBapr = SirkulasiRetur::generateNoBapr($periodeBulan);
        $returFisik = $request->jumlah_retur_fisik ?? $request->jumlah_retur_disetujui;
        $pricing = $this->accountingService->getSirkulasiPricing();
        $isBesar = in_array((string) $agen->kategori, ['11', 'agen_besar'], true);
        $tarifDefault = (float) ($pricing['harga_eceran'] ?? 3000);

        DB::transaction(function () use ($request, $agen, $periodeBulan, $noBapr, $returFisik, $tarifDefault) {
            SirkulasiRetur::create([
                'no_bapr'                => $noBapr,
                'periode_bulan'          => $periodeBulan,
                'agen_id'                => $agen->id,
                'kode_agen'              => $agen->kode_agen,
                'nama_agen'              => $agen->nama_agen,
                'tanggal_retur'          => $request->tanggal_retur,
                'jumlah_retur_fisik'     => $returFisik,
                'jumlah_retur_disetujui' => $request->jumlah_retur_disetujui,
                'catatan_kondisi'        => $request->catatan_kondisi,
                'status'                 => 'disetujui',
                'diverifikasi_oleh'      => auth()->id(),
            ]);

            $faktur = SirkulasiFakturBulanan::where('periode_bulan', $periodeBulan)
                ->where('agen_id', $agen->id)
                ->first();

            $tarifPakai = $faktur ? (float) $faktur->tarif_per_eks : $tarifDefault;
            $potonganJurnal = (float) $request->jumlah_retur_disetujui * $tarifPakai;

            if ($faktur) {
                $totalRetur = (int) SirkulasiRetur::where('periode_bulan', $periodeBulan)
                    ->where('agen_id', $agen->id)
                    ->where('status', 'disetujui')
                    ->sum('jumlah_retur_disetujui');

                $oplahBersih = max(0, $faktur->total_oplah_kirim - $totalRetur);
                $potonganRetur = $totalRetur * $faktur->tarif_per_eks;
                $cnSirPotongan = (float) KoreksiPiutang::where('jenis', 'sirkulasi')
                    ->where('faktur_id', $agen->id)
                    ->where(function ($q) use ($periodeBulan) {
                        $q->where('periode_tagihan', $periodeBulan)
                          ->orWhere(function ($sub) use ($periodeBulan) {
                              $sub->whereNull('periode_tagihan')
                                  ->whereDate('tanggal_koreksi', '>=', $periodeBulan . '-01')
                                  ->whereDate('tanggal_koreksi', '<=', Carbon::parse($periodeBulan . '-01')->endOfMonth()->toDateString());
                          });
                    })
                    ->sum('jumlah_koreksi');
                $totalPotonganGabungan = $potonganRetur + $cnSirPotongan;
                $tagihanBersih = max(0, (float) $faktur->total_tagihan_kotor - $totalPotonganGabungan);
                $sisaPiutang = max(0, $tagihanBersih - (float) $faktur->total_terbayar);

                $faktur->update([
                    'total_retur_eks'      => $totalRetur,
                    'oplah_bersih'         => $oplahBersih,
                    'total_potongan_retur' => $totalPotonganGabungan,
                    'total_tagihan_bersih' => $tagihanBersih,
                    'sisa_piutang'         => $sisaPiutang,
                    'status_pembayaran'    => $sisaPiutang <= 0 ? 'lunas' : ((float) $faktur->total_terbayar > 0 ? 'sebagian' : 'belum_lunas'),
                    'no_bapr'              => $noBapr,
                ]);

                $fMaster = Faktur::where('no_faktur', $faktur->no_faktur)->first();
                if ($fMaster) {
                    $fMaster->update([
                        'diskon_nominal' => $totalPotonganGabungan,
                        'netto'          => $tagihanBersih,
                        'total_tagihan'  => $tagihanBersih,
                        'sisa_piutang'   => $sisaPiutang,
                        'status'         => $sisaPiutang <= 0 ? 'lunas' : ((float) $faktur->total_terbayar > 0 ? 'cicilan' : 'belum_bayar'),
                        'status_bayar'   => $sisaPiutang <= 0 ? 'lunas' : ((float) $faktur->total_terbayar > 0 ? 'sebagian' : 'belum_bayar'),
                    ]);
                }
            }

            if ($potonganJurnal > 0) {
                $gabBapr = JurnalUmum::deriveKodeGab('sirkulasi', 'auto', $noBapr);
                $noJurnal = JurnalUmum::generateNomorJurnal($request->tanggal_retur, $gabBapr);
                $noUrutBapr = JurnalUmum::extractNoUrutFromNoJurnal($noJurnal);
                $akunRetur = $this->accountingService->getMappedAccount('retur_sirkulasi');
                $akunPiutang = $this->accountingService->getMappedAccount('piutang_sirkulasi');
                $akunReturRef = AkunPerkiraan::where('kode_perkiraan', $akunRetur['kode'])->first();
                $akunPiutangRef = AkunPerkiraan::where('kode_perkiraan', $akunPiutang['kode'])->first();

                $jurnal = JurnalUmum::create([
                    'no_jurnal'       => $noJurnal,
                    'no_urut_jurnal'  => $noUrutBapr,
                    'tanggal'         => $request->tanggal_retur,
                    'tanggal_entry'   => now()->toDateString(),
                    'tipe'            => 'auto',
                    'sumber'          => 'sirkulasi',
                    'kode_jurnal_gab' => 'CN_S',
                    'jurnal_id_kode'  => JurnalUmum::resolveJurnalIdFromGab('CN_S'),
                    'referensi'       => $noBapr,
                    'source_type'     => Agen::class,
                    'source_id'       => $agen->id,
                    'keterangan'      => "BAPR Retur Koran {$agen->nama_agen} ({$request->jumlah_retur_disetujui} eks, {$periodeBulan})",
                    'total_debet'     => $potonganJurnal,
                    'total_kredit'    => $potonganJurnal,
                    'is_balanced'     => true,
                    'status'          => 'posted',
                    'user_id'         => auth()->id() ?? 1,
                    'approved_by'     => auth()->id() ?? 1,
                    'approved_at'     => now(),
                ]);

                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $jurnal->id,
                    'akun_perkiraan_id' => $akunReturRef?->id,
                    'kode_bidang'       => $akunReturRef?->kode_bidang ?? '02',
                    'kode_perkiraan'    => $akunRetur['kode'],
                    'nomor_bukti'       => $noBapr,
                    'tanggal_transaksi' => $request->tanggal_retur,
                    'nama_perkiraan'    => $akunRetur['nama'],
                    'partner_nama'      => $agen->nama_agen,
                    'keterangan_baris'  => "BAPR {$noBapr} ({$request->jumlah_retur_disetujui} eks, {$periodeBulan})",
                    'source_type'       => Agen::class,
                    'source_id'         => $agen->id,
                    'debet'             => $potonganJurnal,
                    'kredit'            => 0,
                    'urutan'            => 1,
                    'no_jurnal_baris'   => 1,
                    'kode_gab_baris'    => 'CN_S',
                ]);

                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $jurnal->id,
                    'akun_perkiraan_id' => $akunPiutangRef?->id,
                    'kode_bidang'       => $akunPiutangRef?->kode_bidang ?? '02',
                    'kode_perkiraan'    => $akunPiutang['kode'],
                    'nomor_bukti'       => $noBapr,
                    'tanggal_transaksi' => $request->tanggal_retur,
                    'nama_perkiraan'    => $akunPiutang['nama'],
                    'partner_nama'      => $agen->nama_agen,
                    'keterangan_baris'  => "BAPR {$noBapr} ({$request->jumlah_retur_disetujui} eks, {$periodeBulan})",
                    'source_type'       => Agen::class,
                    'source_id'         => $agen->id,
                    'debet'             => 0,
                    'kredit'            => $potonganJurnal,
                    'urutan'            => 2,
                    'no_jurnal_baris'   => 1,
                    'kode_gab_baris'    => 'CN_S',
                ]);

                // Kurangi saldo piutang master Agen agar konsisten dengan GL & Faktur Bulanan
                $agen->saldo_piutang = max(0, (float) $agen->saldo_piutang - $potonganJurnal);
                $agen->save();
            }

            AuditLogAkuntansi::catat(
                'VERIFIKASI_RETUR',
                'SIRKULASI',
                "Penerbitan BAPR {$noBapr} retur koran {$agen->nama_agen} ({$request->jumlah_retur_disetujui} eks, periode {$periodeBulan})"
            );
        });

        return redirect()->back()->with('success', "Verifikasi retur fisik koran berhasil disimpan (No. BAPR: {$noBapr}). Tagihan agen telah disesuaikan.");
    }

    public function cetakFakturBulanan($id)
    {
        $faktur = SirkulasiFakturBulanan::with('agen')->findOrFail($id);
        $cfg = $this->accountingService->getSirkulasiPricing();
        return view('pages.accounting.sirkulasi.cetak_faktur_bulanan', compact('faktur', 'cfg'));
    }

    public function sirkulasiBukaData(Request $request)
    {
        $query = MemoUnlock::forDivision('sirkulasi');

        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('nomor_memo', 'like', "%{$keyword}%")
                  ->orWhere('alasan', 'like', "%{$keyword}%")
                  ->orWhere('diketahui_oleh', 'like', "%{$keyword}%")
                  ->orWhere('periode', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $statusFilter = strtolower((string) $request->status);
            match ($statusFilter) {
                'pending'  => $query->where('status_akuntansi', 'PENDING'),
                'approved' => $query->approvedOpen(),
                'closed'   => $query->whereIn('status_akuntansi', MemoUnlock::approvedAccountingStatuses())->where('status', '!=', 'OPEN'),
                'rejected' => $query->whereIn('status_akuntansi', ['REJECTED', 'DITOLAK']),
                default    => $query->where('status_akuntansi', strtoupper($statusFilter)),
            };
        }

        if ($request->filled('dari')) {
            $query->whereDate('created_at', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('created_at', '<=', $request->sampai);
        }

        $daftarMemo = $query->with(['dibukaOleh', 'diresponOleh'])->latest('id')->paginate(15)->withQueryString();
        $nextNoMemo = MemoUnlock::generateNomorMemoSirkulasi();

        $stats = [
            'total'              => MemoUnlock::forDivision('sirkulasi')->count(),
            'menunggu_otorisasi' => MemoUnlock::forDivision('sirkulasi')->where('status_akuntansi', 'PENDING')->count(),
            'disetujui'          => MemoUnlock::forDivision('sirkulasi')->approvedOpen()->count(),
            'selesai'            => MemoUnlock::forDivision('sirkulasi')->whereIn('status_akuntansi', MemoUnlock::approvedAccountingStatuses())->where('status', '!=', 'OPEN')->count(),
            'ditolak'            => MemoUnlock::forDivision('sirkulasi')->whereIn('status_akuntansi', ['REJECTED', 'DITOLAK'])->count(),
            'bulan_ini'          => LogHitungAkuntansi::where('jenis', 'penjualan_sirkulasi')
                ->where('bulan_periode', (int) now()->format('m'))
                ->where('tahun_periode', (int) now()->format('Y'))
                ->where('status', 'sukses')
                ->exists() ? 'Terkunci' : 'Terbuka',
        ];

        $memoPending = MemoUnlock::forDivision('sirkulasi')
            ->where('status_akuntansi', 'PENDING')
            ->latest('id')
            ->get();

        return view('pages.accounting.sirkulasi.buka_data', compact('daftarMemo', 'nextNoMemo', 'stats', 'memoPending'));
    }

    /**
     * Reversal GL, saldo piutang agen, LogHitungAkuntansi, dan status pull faktur untuk satu bulan sirkulasi.
     */
    private function unpullPenjualanSirkulasiBulan(string $bulan, string $memoNomor, string $alasan): bool
    {
        $bulanInt = (int) substr($bulan, 5, 2);
        $tahunInt = (int) substr($bulan, 0, 4);
        $startMonth = Carbon::parse($bulan . '-01')->startOfMonth()->toDateString();
        $endMonth = Carbon::parse($bulan . '-01')->endOfMonth()->toDateString();

        $jurnals = JurnalUmum::where('sumber', 'sirkulasi')
            ->where('referensi', "SIRK-{$bulan}")
            ->whereNull('reversed_by_jurnal_id')
            ->get();

        $log = LogHitungAkuntansi::where('jenis', 'penjualan_sirkulasi')
            ->where('bulan_periode', $bulanInt)
            ->where('tahun_periode', $tahunInt)
            ->where('status', 'sukses')
            ->latest('id')
            ->first();

        if ($jurnals->isEmpty() && !$log) {
            return false;
        }

        if ($jurnals->isNotEmpty()) {
            $kodePiutangSirk = $this->accountingService->getMappedAccount('piutang_sirkulasi')['kode'];
            $rollbackByAgenId = [];
            foreach ($jurnals as $jurnal) {
                $jurnal->loadMissing('details');
                $fakturAgenMap = [];
                $fakturIdsFromDetails = $jurnal->details
                    ->where('source_type', \App\Models\SirkulasiFakturBulanan::class)
                    ->pluck('source_id')
                    ->filter()
                    ->unique()
                    ->all();
                if (!empty($fakturIdsFromDetails)) {
                    $fakturAgenMap = SirkulasiFakturBulanan::whereIn('id', $fakturIdsFromDetails)
                        ->pluck('agen_id', 'id')
                        ->all();
                }

                foreach ($jurnal->details as $det) {
                    if ((float) $det->debet <= 0 || $det->kode_perkiraan !== $kodePiutangSirk) {
                        continue;
                    }
                    $agenIdRow = null;
                    if ($det->source_type === Agen::class && $det->source_id) {
                        $agenIdRow = (int) $det->source_id;
                    } elseif ($det->source_type === SirkulasiFakturBulanan::class && $det->source_id) {
                        $agenIdRow = isset($fakturAgenMap[$det->source_id]) ? (int) $fakturAgenMap[$det->source_id] : null;
                    } elseif (!empty($det->partner_nama)) {
                        $agenIdRow = Agen::where('nama_agen', $det->partner_nama)->value('id');
                    }
                    if ($agenIdRow) {
                        $rollbackByAgenId[$agenIdRow] = ($rollbackByAgenId[$agenIdRow] ?? 0.0) + (float) $det->debet;
                    }
                }

                $this->accountingService->reverseJurnal($jurnal, "Buka kunci sirkulasi {$bulan} (Memo: {$memoNomor} - {$alasan})");
            }

            if (!empty($rollbackByAgenId)) {
                foreach ($rollbackByAgenId as $agId => $amtRollback) {
                    $agModel = Agen::find($agId);
                    if ($agModel && $amtRollback > 0) {
                        $agModel->update(['saldo_piutang' => max(0, (float) $agModel->saldo_piutang - $amtRollback)]);
                    }
                }
            } else {
                $unclosedDates = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateStr = sprintf('%s-%02d', $bulanPilihan, $d);
            if (!SirkulasiDataService::isTanggalClosedForAccounting($dateStr)) {
                $unclosedDates[] = $dateStr;
            }
        }

        $calc = $this->accountingService->hitungOmsetSirkulasiRange($startMonth, $endMonth, $unclosedDates);
                $daftarAgen = $calc['daftar_agen'];
                $perAgenCalc = $calc['per_agen'];
                foreach ($daftarAgen as $agen) {
                    $omsetAgen = (float) ($perAgenCalc[$agen->id]['nominal'] ?? 0);
                    if ($omsetAgen > 0) {
                        $agen->update(['saldo_piutang' => max(0, (float) $agen->saldo_piutang - $omsetAgen)]);
                    }
                }
            }
        }

        if ($log) {
            $log->update(['status' => 'batal_dibuka']);
        }

        LogHitungAkuntansi::where('jenis', 'tarik_penjualan_sirkulasi')
            ->where('bulan_periode', $bulanInt)
            ->where('tahun_periode', $tahunInt)
            ->where('status', 'sukses')
            ->update(['status' => 'batal_dibuka']);

        $noFakturBulananList = SirkulasiFakturBulanan::where('periode_bulan', $bulan)
            ->pluck('no_faktur')
            ->filter()
            ->all();
        if (!empty($noFakturBulananList)) {
            Faktur::whereIn('no_faktur', $noFakturBulananList)->update([
                'is_pulled_akuntansi' => false,
                'pulled_at'           => null,
            ]);
        }

        return true;
    }

    protected function unpullPenjualanSirkulasiHarian(string $tanggal, string $memoNomor, string $alasan): bool
    {
        $jurnalsHarian = JurnalUmum::where('sumber', 'sirkulasi')
            ->where('kode_jurnal_gab', 'JP_S')
            ->where('referensi', "SIRK-{$tanggal}")
            ->whereNull('reversed_by_jurnal_id')
            ->get();

        $logHarian = LogHitungAkuntansi::where('jenis', 'penjualan_sirkulasi_harian')
            ->whereDate('tanggal_transaksi', $tanggal)
            ->where('status', 'sukses')
            ->latest('id')
            ->first();

        if ($jurnalsHarian->isNotEmpty()) {
            $kodePiutangSirk = $this->accountingService->getMappedAccount('piutang_sirkulasi')['kode'];
            $rollbackByAgenId = [];
            foreach ($jurnalsHarian as $jurnalHarian) {
                $jurnalHarian->loadMissing('details');
                $fakturAgenMap = [];
                $fakturIds = $jurnalHarian->details
                    ->where('source_type', \App\Models\SirkulasiFakturBulanan::class)
                    ->pluck('source_id')
                    ->filter()
                    ->unique()
                    ->all();
                if (!empty($fakturIds)) {
                    $fakturAgenMap = SirkulasiFakturBulanan::whereIn('id', $fakturIds)
                        ->pluck('agen_id', 'id')
                        ->all();
                }
                foreach ($jurnalHarian->details as $det) {
                    if ((float) $det->debet <= 0 || $det->kode_perkiraan !== $kodePiutangSirk) {
                        continue;
                    }
                    $agenIdRow = null;
                    if ($det->source_type === Agen::class && $det->source_id) {
                        $agenIdRow = (int) $det->source_id;
                    } elseif ($det->source_type === SirkulasiFakturBulanan::class && $det->source_id) {
                        $agenIdRow = isset($fakturAgenMap[$det->source_id]) ? (int) $fakturAgenMap[$det->source_id] : null;
                    } elseif (!empty($det->partner_nama)) {
                        $agenIdRow = Agen::where('nama_agen', $det->partner_nama)->value('id');
                    }
                    if ($agenIdRow) {
                        $rollbackByAgenId[$agenIdRow] = ($rollbackByAgenId[$agenIdRow] ?? 0.0) + (float) $det->debet;
                    }
                }

                $this->accountingService->reverseJurnal($jurnalHarian, "Buka kunci sirkulasi harian {$tanggal} (Memo: {$memoNomor} - {$alasan})");
            }

            foreach ($rollbackByAgenId as $agId => $amtRollback) {
                $agModel = Agen::find($agId);
                if ($agModel && $amtRollback > 0) {
                    $agModel->update(['saldo_piutang' => max(0, (float) $agModel->saldo_piutang - $amtRollback)]);
                }
            }
        }

        if ($logHarian) {
            $logHarian->update(['status' => 'batal_dibuka']);
        }

        $updatedTarik = LogHitungAkuntansi::where('jenis', 'tarik_penjualan_sirkulasi_harian')
            ->whereDate('tanggal_transaksi', $tanggal)
            ->where('status', 'sukses')
            ->update(['status' => 'batal_dibuka']);

        return $jurnalsHarian->isNotEmpty() || (bool) $logHarian || $updatedTarik > 0;
    }

    public function prosesSirkulasiBukaData(Request $request)
    {
        if ($request->filled('memo_id')) {
            $memo = MemoUnlock::forDivision('sirkulasi')->findOrFail($request->memo_id);
            $targetDate = !empty($memo->tanggal_target)
                ? Carbon::parse($memo->tanggal_target)->toDateString()
                : now()->toDateString();
            $bulanTarget = substr($targetDate, 0, 7);
            if (!empty($memo->periode) && preg_match('/^\d{4}-\d{2}$/', (string) $memo->periode)) {
                $bulanTarget = (string) $memo->periode;
            }

            if ($request->input('action') === 'reject' || $request->filled('alasan_penolakan')) {
                if ($memo->isApproved() || $memo->isRejected()) {
                    return redirect()->back()->with('error', "Memo {$memo->nomor_memo} sudah diproses sebelumnya dan tidak dapat ditolak ulang.");
                }

                $request->validate([
                    'alasan_penolakan' => 'required|string|min:3|max:500',
                ], [
                    'alasan_penolakan.required' => 'Alasan penolakan wajib diisi agar pemohon mengetahui penyebabnya.',
                ]);

                $memo->update([
                    'status_akuntansi'      => 'REJECTED',
                    'status'                => 'CLOSED',
                    'direspon_oleh_user_id' => Auth::id(),
                    'ditolak_pada'          => now(),
                    'catatan_akuntansi'     => $request->alasan_penolakan,
                ]);

                Cache::forget('request_unlock_harian_' . $targetDate);
                Cache::forget('request_unlock_bulanan_' . $bulanTarget);
                if (!app()->runningInConsole() && app()->bound('session')) {
                    session()->forget(['request_unlock_harian_' . $targetDate, 'request_unlock_bulanan_' . $bulanTarget]);
                }

                AuditLogAkuntansi::catat(
                    'TOLAK_KUNCI',
                    'SIRKULASI',
                    "Penolakan Memo Unlock Sirkulasi {$memo->nomor_memo} target {$targetDate}. Alasan: {$request->alasan_penolakan}"
                );

                return redirect()->back()->with('success', "Memo {$memo->nomor_memo} resmi DITOLAK dengan catatan.");
            }

            if ($memo->isOpenActive()) {
                return redirect()->back()->with('error', "Memo {$memo->nomor_memo} sudah disetujui dan sedang dalam status Terbuka.");
            }

            if (PeriodeAkuntansi::isPeriodeLocked($bulanTarget)) {
                return redirect()->back()->with('error', "Periode akuntansi {$bulanTarget} sudah ditutup permanen (Close Book). Persetujuan buka cut-off ditolak.");
            }

            $didReverseGl = DB::transaction(function () use ($memo, $request, $targetDate, $bulanTarget) {
                $memo->update([
                    'status_akuntansi'        => 'APPROVED',
                    'status'                  => 'OPEN',
                    'direspon_oleh_user_id'   => Auth::id(),
                    'diterima_akuntansi_pada' => now(),
                    'dibuka_pada'             => now(),
                    'catatan_akuntansi'       => $request->alasan ?: 'Disetujui oleh Divisi Akuntansi',
                ]);

                if (!empty($memo->tanggal_target)) {
                    if (Schema::hasTable('daily_cutoffs')) {
                        DailyCutoff::whereDate('tanggal_edisi', $targetDate)
                            ->update(['is_closed' => false]);
                    }

                    $this->unpullPenjualanSirkulasiHarian(
                        $targetDate,
                        (string) $memo->nomor_memo,
                        (string) ($memo->alasan ?: 'Persetujuan Memo Buka Cut-Off Sirkulasi')
                    );
                }

                $reversedMonthly = $this->unpullPenjualanSirkulasiBulan(
                    $bulanTarget,
                    (string) $memo->nomor_memo,
                    (string) ($memo->alasan ?: 'Persetujuan Memo Buka Cut-Off Sirkulasi')
                );

                return $reversedMonthly;
            });

            Cache::forget('locked_harian_' . $targetDate);
            Cache::forget('request_unlock_harian_' . $targetDate);
            Cache::forget('request_unlock_bulanan_' . $bulanTarget);
            if (str_starts_with((string) $memo->nomor_memo, 'REQ-ULK-B') || $didReverseGl) {
                Cache::forget('locked_bulanan_' . $bulanTarget);
                SirkulasiDataService::clearBulananLockedInDb($bulanTarget);
            }
            if (!app()->runningInConsole() && app()->bound('session')) {
                session()->forget([
                    'locked_harian_' . $targetDate,
                    'request_unlock_harian_' . $targetDate,
                    'request_unlock_bulanan_' . $bulanTarget,
                ]);
                if (str_starts_with((string) $memo->nomor_memo, 'REQ-ULK-B') || $didReverseGl) {
                    session()->forget('locked_bulanan_' . $bulanTarget);
                }
            }

            $glNote = $didReverseGl ? " Jurnal GL & saldo piutang periode {$bulanTarget} otomatis di-reverse." : '';
            AuditLogAkuntansi::catat(
                'BUKA_KUNCI',
                'SIRKULASI',
                "Persetujuan Memo Unlock Sirkulasi {$memo->nomor_memo} target edisi {$targetDate}.{$glNote}"
            );

            $successMsg = "Memo {$memo->nomor_memo} berhasil disetujui. Input/Edit data sirkulasi {$targetDate} dibuka kembali.";
            if ($didReverseGl) {
                $successMsg .= " Jurnal GL periode {$bulanTarget} dan saldo piutang agen otomatis di-revert; silakan tarik ulang penjualan setelah revisi ditutup kembali.";
            }

            return redirect()->back()->with('success', $successMsg);
        }

        $request->validate([
            'bulan'   => 'required|string',
            'no_memo' => 'required|string',
            'alasan'  => 'required|string',
        ]);

        if (PeriodeAkuntansi::isPeriodeLocked($request->bulan)) {
            return redirect()->back()->with('error', "Periode {$request->bulan} sudah ditutup (terkunci). Pembatalan hitung sirkulasi ditolak.");
        }

        DB::transaction(function () use ($request) {
            $didReverseGl = $this->unpullPenjualanSirkulasiBulan($request->bulan, $request->no_memo, $request->alasan);

            if (Schema::hasTable('memo_unlocks') && !MemoUnlock::where('nomor_memo', $request->no_memo)->exists()) {
                MemoUnlock::create([
                    'tanggal_target'          => Carbon::parse($request->bulan . '-01')->endOfMonth()->toDateString(),
                    'periode'                 => $request->bulan,
                    'nomor_memo'              => $request->no_memo,
                    'kategori_urgensi'        => 'Buka Kunci Bulanan Sirkulasi',
                    'nama_pemasang'           => 'Divisi Sirkulasi',
                    'spesifikasi_iklan'       => 'Otorisasi Buka Hitung Sirkulasi',
                    'alasan'                  => $request->alasan,
                    'tujuan_divisi'           => 'sirkulasi',
                    'status_akuntansi'        => 'APPROVED',
                    'diketahui_oleh'          => auth()->user()->name ?? 'Divisi Akuntansi',
                    'dibuka_oleh_user_id'     => auth()->id() ?? 1,
                    'direspon_oleh_user_id'   => auth()->id() ?? 1,
                    'diterima_akuntansi_pada' => now(),
                    'status'                  => 'OPEN',
                    'dibuka_pada'             => now(),
                ]);
            }

            AuditLogAkuntansi::catat(
                'BUKA_KUNCI',
                'SIRKULASI',
                "Buka kunci hitung sirkulasi bulan {$request->bulan} via memo {$request->no_memo}. Alasan: {$request->alasan}" . ($didReverseGl ? ' (Jurnal & saldo agen di-revert)' : '')
            );
        });

        Cache::forget('locked_bulanan_' . $request->bulan);
        Cache::forget('request_unlock_bulanan_' . $request->bulan);
        if (!app()->runningInConsole() && app()->bound('session')) {
            session()->forget(['locked_bulanan_' . $request->bulan, 'request_unlock_bulanan_' . $request->bulan]);
        }

        return redirect()->back()->with('success', "Kunci sirkulasi bulan {$request->bulan} berhasil dibuka dan pembukuan di-revert.");
    }

    public function tutupSirkulasiBukaData(Request $request)
    {
        $request->validate(['memo_id' => 'required|integer']);
        $memo = MemoUnlock::forDivision('sirkulasi')->findOrFail($request->memo_id);

        if (!$memo->isOpenActive()) {
            return redirect()->back()->with('error', "Memo {$memo->nomor_memo} tidak dalam status terbuka.");
        }

        $targetDate = !empty($memo->tanggal_target)
            ? Carbon::parse($memo->tanggal_target)->toDateString()
            : now()->toDateString();
        $bulanTarget = (!empty($memo->periode) && preg_match('/^\d{4}-\d{2}$/', (string) $memo->periode))
            ? (string) $memo->periode
            : substr($targetDate, 0, 7);

        DB::transaction(function () use ($memo, $targetDate) {
            $memo->update([
                'status'               => 'CLOSED',
                'ditutup_kembali_pada' => now(),
            ]);

            if (!str_starts_with((string) $memo->nomor_memo, 'REQ-ULK-B') && Schema::hasTable('daily_cutoffs')) {
                DailyCutoff::markClosed(
                    $targetDate,
                    Auth::id() ?? 1,
                    "Ditutup kembali setelah revisi Memo {$memo->nomor_memo}"
                );
            }

            AuditLogAkuntansi::catat(
                'TUTUP_MEMO_CUTOFF',
                'SIRKULASI',
                "Penutupan kembali akses buka cut-off Sirkulasi {$memo->nomor_memo} (target {$targetDate})."
            );
        });

        return redirect()->back()->with('success', "Memo {$memo->nomor_memo} telah ditutup & dikunci kembali. Anda kini dapat menarik penjualan ke GL.");
    }

    public function cetakMemo(string $id)
    {
        $memo = MemoUnlock::with(['dibukaOleh', 'diresponOleh'])->findOrFail($id);
        return view('pages.accounting.cetak_memo', compact('memo'));
    }

    public function memoHistory(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $divisi = strtolower(trim((string) $request->input('divisi', 'semua')));
        $status = strtoupper(trim((string) $request->input('status', '')));
        $tanggal = $request->input('tanggal');

        $stats = [
            'total'     => MemoUnlock::count(),
            'sirkulasi' => MemoUnlock::where(function ($sub) {
                $sub->where('tujuan_divisi', 'sirkulasi')
                    ->orWhere('nomor_memo', 'like', '%SRK%')
                    ->orWhere('nomor_memo', 'like', '%SIRK%')
                    ->orWhere('nomor_memo', 'like', 'REQ-ULK-%');
            })->count(),
            'iklan'     => MemoUnlock::where(function ($sub) {
                $sub->where('tujuan_divisi', 'iklan')
                    ->orWhere(function ($nested) {
                        $nested->where(function ($qDiv) {
                            $qDiv->whereNull('tujuan_divisi')
                                 ->orWhereNotIn('tujuan_divisi', ['sirkulasi', 'kasir']);
                        })->where(function ($qNum) {
                            $qNum->where('nomor_memo', 'like', '%IKL%')
                                 ->orWhere(function ($raw) {
                                     $raw->where('nomor_memo', 'not like', '%SRK%')
                                         ->where('nomor_memo', 'not like', '%SIRK%')
                                         ->where('nomor_memo', 'not like', 'REQ-ULK-%')
                                         ->where('nomor_memo', 'not like', '%KAS%');
                                 });
                        });
                    });
            })->count(),
            'kasir'     => MemoUnlock::where(function ($sub) {
                $sub->where('tujuan_divisi', 'kasir')
                    ->orWhere('nomor_memo', 'like', '%KAS%');
            })->count(),
            'pending'   => MemoUnlock::where('status_akuntansi', 'PENDING')->count(),
        ];

        $query = MemoUnlock::with(['dibukaOleh', 'diresponOleh'])->latest();

        if ($divisi === 'sirkulasi') {
            $query->where(function ($sub) {
                $sub->where('tujuan_divisi', 'sirkulasi')
                    ->orWhere('nomor_memo', 'like', '%SRK%')
                    ->orWhere('nomor_memo', 'like', '%SIRK%')
                    ->orWhere('nomor_memo', 'like', 'REQ-ULK-%');
            });
        } elseif ($divisi === 'iklan') {
            $query->where(function ($sub) {
                $sub->where('tujuan_divisi', 'iklan')
                    ->orWhere(function ($nested) {
                        $nested->where(function ($qDiv) {
                            $qDiv->whereNull('tujuan_divisi')
                                 ->orWhereNotIn('tujuan_divisi', ['sirkulasi', 'kasir']);
                        })->where(function ($qNum) {
                            $qNum->where('nomor_memo', 'like', '%IKL%')
                                 ->orWhere(function ($raw) {
                                     $raw->where('nomor_memo', 'not like', '%SRK%')
                                         ->where('nomor_memo', 'not like', '%SIRK%')
                                         ->where('nomor_memo', 'not like', 'REQ-ULK-%')
                                         ->where('nomor_memo', 'not like', '%KAS%');
                                 });
                        });
                    });
            });
        } elseif ($divisi === 'kasir') {
            $query->where(function ($sub) {
                $sub->where('tujuan_divisi', 'kasir')
                    ->orWhere('nomor_memo', 'like', '%KAS%');
            });
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('nomor_memo', 'like', "%{$q}%")
                    ->orWhere('alasan', 'like', "%{$q}%")
                    ->orWhere('nama_pemasang', 'like', "%{$q}%")
                    ->orWhere('catatan_akuntansi', 'like', "%{$q}%");
            });
        }

        if ($status !== '' && $status !== 'SEMUA') {
            if ($status === 'APPROVED') {
                $query->whereIn('status_akuntansi', ['APPROVED', 'OPEN', 'DISETUJUI', 'TERKIRIM']);
            } elseif ($status === 'REJECTED') {
                $query->whereIn('status_akuntansi', ['REJECTED', 'DITOLAK']);
            } else {
                $query->where('status_akuntansi', $status);
            }
        }

        if (!empty($tanggal)) {
            $query->whereDate('tanggal_target', $tanggal);
        }

        $memos = $query->paginate(15)->withQueryString();

        return view('pages.accounting.memo.history', compact('memos', 'stats', 'q', 'divisi', 'status', 'tanggal'));
    }

    public function sirkulasiAgen(Request $request)
    {
        $search = $request->input('search');
        $kategoriFilter = $request->input('kategori', 'all');
        $statusFilter = $request->input('status', 'all');
        $wilayahFilter = $request->input('wilayah', 'all');
        $jurusanFilter = $request->input('jurusan', 'all');

        $query = Agen::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_agen', 'like', "%{$search}%")
                  ->orWhere('kode_agen', 'like', "%{$search}%")
                  ->orWhere('alamat', 'like', "%{$search}%")
                  ->orWhere('telepon', 'like', "%{$search}%")
                  ->orWhere('wilayah', 'like', "%{$search}%");
            });
        }

        if ($kategoriFilter !== 'all') {
            $query->where('kategori', $kategoriFilter);
        }

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if ($wilayahFilter !== 'all') {
            $query->where('wilayah', $wilayahFilter);
        }

        if ($jurusanFilter !== 'all') {
            $query->where('rute_kode', $jurusanFilter);
        }

        $agenList = $query->orderBy('kode_agen')->get();

        $sirkulasiCtrl = app(SirkulasiDataService::class);
        $wilayahList = $sirkulasiCtrl->getDaftarWilayah();
        $jurusanList = $sirkulasiCtrl->getDaftarJurusan();
        $jenisList = $sirkulasiCtrl->getDaftarJenisAgen();

        $stats = [
            'total_agen'    => Agen::count(),
            'agen_besar'    => Agen::where('kategori', '11')->count(),
            'sub_agen'      => Agen::where('kategori', '99')->count(),
            'nonaktif'      => Agen::where('kategori', '00')->orWhere('status', 'nonaktif')->count(),
            'total_piutang' => (float) Agen::sum('saldo_piutang'),
        ];

        $nextKodeAgen = Agen::generateNextKodeAgen();
        $pricing = $this->accountingService->getSirkulasiPricing();

        return view('pages.accounting.sirkulasi.agen', compact(
            'agenList',
            'wilayahList',
            'jurusanList',
            'jenisList',
            'search',
            'kategoriFilter',
            'statusFilter',
            'wilayahFilter',
            'jurusanFilter',
            'stats',
            'nextKodeAgen',
            'pricing'
        ));
    }

    public function storeSirkulasiAgen(Request $request)
    {
        $request->validate([
            'nama_agen'      => 'required|string|max:150',
            'kategori'       => 'required|in:11,99,00',
            'wilayah_kode'   => 'required|string',
            'jurusan_kode'   => 'required|string',
            'alamat'         => 'nullable|string|max:255',
            'telepon'        => 'nullable|string|max:50',
        ]);

        $kategori = $request->input('kategori', '11');
        $kodeInput = Agen::resolveKodeAgen($request->input('kode_agen'));

        $sirkulasiCtrl = app(SirkulasiDataService::class);
        $wilayahObj = $sirkulasiCtrl->getDaftarWilayah()->firstWhere('kode', $request->wilayah_kode);
        $jurusanObj = $sirkulasiCtrl->getDaftarJurusan()->firstWhere('kode', $request->jurusan_kode);
        $wilayahNama = $wilayahObj->nama ?? 'Tasikmalaya';
        $jurusanNama = $jurusanObj->nama_jurusan ?? $jurusanObj->nama_rute ?? 'Tasikmalaya Kota - Singaparna';
        $isNonAktif = $kategori === '00';

        $upperKode = strtoupper($kodeInput);
        $existingAgen = Agen::where('kode_agen', $upperKode)->first();
        $agenData = [
            'nama_agen'      => $request->nama_agen,
            'kategori'       => $kategori,
            'rute_kode'      => $request->jurusan_kode,
            'wilayah'        => $wilayahNama,
            'alamat'         => $request->input('alamat') ?: ('Wilayah ' . $wilayahNama),
            'telepon'        => $request->input('telepon') ?: '-',
            'status'         => $isNonAktif ? 'nonaktif' : 'aktif',
        ];
        if ($existingAgen) {
            $existingAgen->update($agenData);
            $agen = $existingAgen;
        } else {
            $agen = Agen::create(array_merge(['kode_agen' => $upperKode, 'saldo_piutang' => 0], $agenData));
        }

        $metaMap = Cache::get('sirkulasi_agen_meta', []);
        $metaMap[$agen->kode_agen] = [
            'tanggal_daftar' => $request->input('tanggal_daftar', date('Y-m-d')),
            'alamat'         => $request->input('alamat') ?: ('Wilayah ' . $wilayahNama),
            'wilayah_kode'   => $request->wilayah_kode,
            'wilayah_nama'   => $wilayahNama,
            'jurusan_kode'   => $request->jurusan_kode,
            'jurusan_nama'   => $jurusanNama,
            'kategori_asli'  => $kategori === '00' ? '11' : $kategori,
        ];
        Cache::put('sirkulasi_agen_meta', $metaMap, now()->addDays(30));

        if (class_exists(AuditLogAkuntansi::class) && Schema::hasTable('audit_log_akuntansi')) {
            AuditLogAkuntansi::catat('TAMBAH_AGEN', 'AKUNTANSI_SIRKULASI', "Penambahan agen koran baru oleh Akuntansi: {$agen->kode_agen} - {$agen->nama_agen}");
        }

        return redirect()->route('accounting.sirkulasi.agen')
            ->with('success', "Data Agen ({$agen->kode_agen} - {$agen->nama_agen}) berhasil ditambahkan oleh Divisi Akuntansi.");
    }

    public function updateSirkulasiAgen(Request $request, $id)
    {
        $agen = Agen::findOrFail($id);

        $request->validate([
            'nama_agen'      => 'required|string|max:150',
            'kategori'       => 'required|in:11,99,00',
            'wilayah_kode'   => 'required|string',
            'jurusan_kode'   => 'required|string',
            'alamat'         => 'nullable|string|max:255',
            'telepon'        => 'nullable|string|max:50',
        ]);

        $kategori = $request->input('kategori', '11');
        $sirkulasiCtrl = app(SirkulasiDataService::class);
        $wilayahObj = $sirkulasiCtrl->getDaftarWilayah()->firstWhere('kode', $request->wilayah_kode);
        $jurusanObj = $sirkulasiCtrl->getDaftarJurusan()->firstWhere('kode', $request->jurusan_kode);
        $wilayahNama = $wilayahObj->nama ?? $agen->wilayah;
        $jurusanNama = $jurusanObj->nama_jurusan ?? $jurusanObj->nama_rute ?? 'Tasikmalaya Kota - Singaparna';
        $isNonAktif = $kategori === '00';

        $agen->update([
            'nama_agen'      => $request->nama_agen,
            'kategori'       => $kategori,
            'rute_kode'      => $request->jurusan_kode,
            'wilayah'        => $wilayahNama,
            'alamat'         => $request->input('alamat') ?: $agen->alamat,
            'telepon'        => $request->input('telepon') ?: '-',
            'status'         => $isNonAktif ? 'nonaktif' : 'aktif',
        ]);

        $metaMap = Cache::get('sirkulasi_agen_meta', []);
        $existingMeta = $metaMap[$agen->kode_agen] ?? [];
        $metaMap[$agen->kode_agen] = array_merge($existingMeta, [
            'alamat'        => $request->input('alamat') ?: ($existingMeta['alamat'] ?? ('Wilayah ' . $wilayahNama)),
            'wilayah_kode'  => $request->wilayah_kode,
            'wilayah_nama'  => $wilayahNama,
            'jurusan_kode'  => $request->jurusan_kode,
            'jurusan_nama'  => $jurusanNama,
            'kategori_asli' => $kategori === '00' ? ($existingMeta['kategori_asli'] ?? '11') : $kategori,
        ]);
        Cache::put('sirkulasi_agen_meta', $metaMap, now()->addDays(30));

        if (class_exists(AuditLogAkuntansi::class) && Schema::hasTable('audit_log_akuntansi')) {
            AuditLogAkuntansi::catat('EDIT_AGEN', 'AKUNTANSI_SIRKULASI', "Perubahan data agen oleh Akuntansi: {$agen->kode_agen} - {$agen->nama_agen}");
        }

        return redirect()->route('accounting.sirkulasi.agen')
            ->with('success', "Data Agen ({$agen->kode_agen} - {$agen->nama_agen}) berhasil diperbarui.");
    }

    public function destroySirkulasiAgen($id)
    {
        $agen = Agen::findOrFail($id);

        if ($agen->saldo_piutang > 0) {
            return redirect()->route('accounting.sirkulasi.agen')
                ->with('error', "Gagal Menghapus: Agen {$agen->nama_agen} masih memiliki saldo piutang berjalan sebesar Rp " . number_format($agen->saldo_piutang, 0, ',', '.') . ". Set status agen menjadi Non-Aktif (00).");
        }

        $kode = $agen->kode_agen;
        $nama = $agen->nama_agen;

        $metaMap = Cache::get('sirkulasi_agen_meta', []);
        unset($metaMap[$kode]);
        Cache::put('sirkulasi_agen_meta', $metaMap, now()->addDays(30));

        $agen->delete();

        if (class_exists(AuditLogAkuntansi::class) && Schema::hasTable('audit_log_akuntansi')) {
            AuditLogAkuntansi::catat('HAPUS_AGEN', 'AKUNTANSI_SIRKULASI', "Penghapusan agen koran: {$kode} - {$nama}");
        }

        return redirect()->route('accounting.sirkulasi.agen')
            ->with('success', "Data Agen ({$kode} - {$nama}) berhasil dihapus dari sistem.");
    }

    public function toggleStatusSirkulasiAgen($id)
    {
        $agen = Agen::findOrFail($id);
        $newStatus = $agen->status === 'aktif' ? 'nonaktif' : 'aktif';
        $newKategori = $newStatus === 'nonaktif' ? '00' : ($agen->kategori === '00' ? '11' : $agen->kategori);

        $agen->update([
            'status'   => $newStatus,
            'kategori' => $newKategori,
        ]);

        if (class_exists(AuditLogAkuntansi::class) && Schema::hasTable('audit_log_akuntansi')) {
            AuditLogAkuntansi::catat('TOGGLE_STATUS_AGEN', 'AKUNTANSI_SIRKULASI', "Status agen {$agen->kode_agen} diubah menjadi {$newStatus}");
        }

        return redirect()->route('accounting.sirkulasi.agen')
            ->with('success', "Status agen {$agen->nama_agen} berhasil diubah menjadi " . strtoupper($newStatus) . ".");
    }

    public function sirkulasiAgenSaldo(Request $request, $id)
    {
        $agen = Agen::findOrFail($id);
        $startMonth = Carbon::today()->startOfMonth()->toDateString();
        $endMonth = Carbon::today()->endOfMonth()->toDateString();
        $pricing = $this->accountingService->getSirkulasiPricing();

        $penjualanBulanIni = 0.0;
        $cursor = Carbon::parse($startMonth);
        $end = Carbon::parse($endMonth);
        while ($cursor->lte($end)) {
            $savedMap = SirkulasiDataService::getJatahHarianMap($cursor->toDateString());
            $penjualanBulanIni += $this->accountingService->hitungNilaiJatahAgenHarian($agen, $savedMap[$agen->id] ?? null, $pricing)['nominal'];
            $cursor->addDay();
        }

        $pembayaranBulanIni = (float) $this->accountingService->kasMasukAktif()
            ->where(function ($q) use ($agen) {
                $q->where('kode_agen_ref', $agen->kode_agen)
                  ->orWhere('terima_dari', 'like', '%' . $agen->nama_agen . '%');
            })
            ->whereYear('tanggal_terima', Carbon::today()->year)
            ->whereMonth('tanggal_terima', Carbon::today()->month)
            ->sum('jumlah_dibayar');

        $koreksiBulanIni = (float) KoreksiPiutang::where('jenis', 'sirkulasi')
            ->where(function ($q) use ($agen) {
                $q->where('faktur_id', $agen->id)
                  ->orWhere('no_faktur', 'RETUR-' . $agen->kode_agen)
                  ->orWhere('nama_entitas', $agen->nama_agen);
            })
            ->whereYear('tanggal_koreksi', Carbon::today()->year)
            ->whereMonth('tanggal_koreksi', Carbon::today()->month)
            ->sum('jumlah_koreksi');

        $saldoBerjalan = (float) $agen->saldo_piutang;
        $sisaPiutangLalu = max(0, $saldoBerjalan - $penjualanBulanIni + $pembayaranBulanIni + $koreksiBulanIni);

        // Rincian periode tagihan (misal bulan lalu yang ditagih inkaso bulan ini) terpisah Langganan & Eceran
        $periodeTarget = (string) $request->input('periode', Carbon::today()->subMonth()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $periodeTarget)) {
            $periodeTarget = Carbon::today()->subMonth()->format('Y-m');
        }
        $pStart = Carbon::parse($periodeTarget . '-01')->startOfMonth();
        $pEnd = Carbon::parse($periodeTarget . '-01')->endOfMonth();

        $kirimLanggananEks = 0;
        $kirimEceranEks = 0;
        $tagihanLanggananRp = 0.0;
        $tagihanEceranRp = 0.0;

        $pCursor = $pStart->copy();
        while ($pCursor->lte($pEnd)) {
            $savedMap = SirkulasiDataService::getJatahHarianMap($pCursor->toDateString());
            $calcDay = $this->accountingService->hitungNilaiJatahAgenHarian($agen, $savedMap[$agen->id] ?? null, $pricing);
            $kirimLanggananEks += (int) ($calcDay['eks_langganan'] ?? 0);
            $kirimEceranEks += (int) ($calcDay['eks_eceran'] ?? 0);
            $tagihanLanggananRp += (float) ($calcDay['nominal_langganan'] ?? 0);
            $tagihanEceranRp += (float) ($calcDay['nominal_eceran'] ?? 0);
            $pCursor->addDay();
        }

        $isAgenBesar = in_array((string) ($agen->kategori ?? ''), ['11', 'agen_besar'], true);
        $hargaLangganan = (float) ($pricing['harga_langganan'] ?? 3000);
        $hargaEceran = $isAgenBesar
            ? (float) ($pricing['harga_eceran'] ?? 3000)
            : (float) ($pricing['harga_eceran'] ?? 3000);

        $fakturBulanan = SirkulasiFakturBulanan::where('periode_bulan', $periodeTarget)
            ->where('agen_id', $agen->id)
            ->first();

        return response()->json([
            'success'              => true,
            'agen'                 => $agen,
            'sisa_piutang_lalu'    => $sisaPiutangLalu,
            'penjualan_bulan_ini'  => $penjualanBulanIni,
            'pembayaran_bulan_ini' => $pembayaranBulanIni,
            'koreksi_bulan_ini'    => $koreksiBulanIni,
            'saldo_berjalan'       => $saldoBerjalan,
            'periode_detail'       => [
                'periode'              => $periodeTarget,
                'kirim_langganan_eks'  => $kirimLanggananEks,
                'harga_langganan'      => $hargaLangganan,
                'tagihan_langganan_rp' => $tagihanLanggananRp,
                'kirim_eceran_eks'     => $kirimEceranEks,
                'harga_eceran'         => $hargaEceran,
                'tagihan_eceran_rp'    => $tagihanEceranRp,
                'total_tagihan_rp'     => $tagihanLanggananRp + $tagihanEceranRp,
                'faktur_bulanan'       => $fakturBulanan ? [
                    'no_faktur'            => $fakturBulanan->no_faktur,
                    'total_tagihan_bersih' => (float) $fakturBulanan->total_tagihan_bersih,
                    'total_terbayar'       => (float) $fakturBulanan->total_terbayar,
                    'sisa_piutang'         => (float) $fakturBulanan->sisa_piutang,
                ] : null,
            ],
        ]);
    }
}
