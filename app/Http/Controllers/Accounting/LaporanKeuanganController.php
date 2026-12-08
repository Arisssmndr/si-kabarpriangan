<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AkunPerkiraan;
use App\Models\JurnalUmum;
use App\Models\JurnalUmumDetail;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanKeuanganController extends Controller
{
    public function __construct(protected AccountingService $accountingService)
    {
    }

    /**
     * Normalisasi string periode YYYY-MM agar aman dari query URL tidak valid.
     */
    protected function normalizePeriode(?string $periode): string
    {
        $raw = trim((string) $periode);
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $raw)) {
            return $raw;
        }
        return Carbon::now()->format('Y-m');
    }

    /**
     * Laporan Laba Rugi (100% GL-Driven dari JurnalUmum berstatus POSTED + Sub-Ledger Guard).
     */
    public function labaRugi(Request $request)
    {
        $periode = $this->normalizePeriode($request->input('periode'));
        $startDate = Carbon::parse($periode . '-01')->startOfMonth()->toDateString();
        $endDate = Carbon::parse($periode . '-01')->endOfMonth()->toDateString();

        $glMap = JurnalUmumDetail::whereHas('jurnal', function ($q) use ($startDate, $endDate) {
                $q->where('status', 'posted')
                    ->whereDate('tanggal', '>=', $startDate)
                    ->whereDate('tanggal', '<=', $endDate)
                    ->where(function ($r) {
                        $r->whereNull('referensi')->orWhere('referensi', 'not like', 'CLOSE-%');
                    });
            })
            ->selectRaw('kode_perkiraan, COALESCE(SUM(debet), 0) as total_debet, COALESCE(SUM(kredit), 0) as total_kredit')
            ->groupBy('kode_perkiraan')
            ->get();

        $pendapatanIklan = 0.0;
        $pendapatanSirkulasi = 0.0;
        $pendapatanLain = 0.0;
        $returIklan = 0.0;
        $returSirkulasi = 0.0;
        $hppCetak = 0.0;
        $bebanKasKeluar = 0.0;
        $bebanPenyusutan = 0.0;
        $bebanLain = 0.0;

        $kodeSusut = $this->accountingService->getMappedAccount('beban_penyusutan')['kode'];

        foreach ($glMap as $row) {
            $kode = (string) $row->kode_perkiraan;
            $d = (float) $row->total_debet;
            $k = (float) $row->total_kredit;
            $netKredit = $k - $d;
            $netDebet = $d - $k;

            if (str_starts_with($kode, '4.00.01.') || str_starts_with($kode, '4.00.02.') || str_starts_with($kode, '4.00.03.')) {
                $pendapatanIklan += $netKredit;
            } elseif (str_starts_with($kode, '4.00.04.')) {
                $pendapatanSirkulasi += $netKredit;
            } elseif (str_starts_with($kode, '4.00.05.01.01')) {
                $returIklan += $netDebet;
            } elseif (str_starts_with($kode, '4.00.05.01.02')) {
                $returSirkulasi += $netDebet;
            } elseif (str_starts_with($kode, '4.') || str_starts_with($kode, '7.')) {
                $pendapatanLain += $netKredit;
            } elseif (str_starts_with($kode, '5.')) {
                $hppCetak += $netDebet;
            } elseif ($kode === $kodeSusut || str_starts_with($kode, '6.00.22.')) {
                $bebanPenyusutan += $netDebet;
            } elseif (str_starts_with($kode, '6.')) {
                $bebanKasKeluar += $netDebet;
            } elseif (str_starts_with($kode, '8.') || str_starts_with($kode, '9') || $kode === '99') {
                $bebanLain += $netDebet;
            }
        }

        $totalPendapatanKotor = $pendapatanIklan + $pendapatanSirkulasi;
        $totalRetur = $returIklan + $returSirkulasi;
        $pendapatanBersih = $totalPendapatanKotor - $totalRetur;

        $labaKotor = $pendapatanBersih - $hppCetak;
        $totalBebanOperasional = $bebanKasKeluar + $bebanPenyusutan;
        $labaOperasional = $labaKotor - $totalBebanOperasional;
        $labaBersih = $labaOperasional + $pendapatanLain - $bebanLain;

        $unpostedSummary = $this->accountingService->getUnpostedSubledgerSummary($periode);

        return view('pages.accounting.laporan.laba_rugi', compact(
            'periode',
            'pendapatanIklan',
            'pendapatanSirkulasi',
            'pendapatanLain',
            'totalPendapatanKotor',
            'returIklan',
            'returSirkulasi',
            'totalRetur',
            'pendapatanBersih',
            'hppCetak',
            'labaKotor',
            'bebanKasKeluar',
            'bebanPenyusutan',
            'bebanLain',
            'totalBebanOperasional',
            'labaOperasional',
            'labaBersih',
            'unpostedSummary'
        ));
    }

    /**
     * Neraca Keuangan (100% GL-Driven: Saldo Awal COA + Mutasi Posted s.d. akhir periode).
     */
    public function neraca(Request $request)
    {
        $periode = $this->normalizePeriode($request->input('periode'));
        $endDate = Carbon::parse($periode . '-01')->endOfMonth()->toDateString();

        $masterCoa = AkunPerkiraan::all()
            ->groupBy('kode_perkiraan')
            ->map(function ($group, $kode) {
                $first = $group->first();
                $derivedNormal = (str_starts_with((string) $kode, '1.00.11') || str_starts_with((string) $kode, '4.00.05'))
                    ? AkunPerkiraan::deriveSaldoNormalFromKode((string) $kode)
                    : ($first->saldo_normal ?? AkunPerkiraan::deriveSaldoNormalFromKode((string) $kode));
                return (object) [
                    'kode_perkiraan' => $kode,
                    'saldo_awal'     => (float) $group->sum('saldo_awal'),
                    'saldo_normal'   => $derivedNormal,
                ];
            });
        $glCumulative = JurnalUmumDetail::whereHas('jurnal', fn ($q) => $q->where('status', 'posted')->whereDate('tanggal', '<=', $endDate))
            ->selectRaw('kode_perkiraan, COALESCE(SUM(debet), 0) as total_debet, COALESCE(SUM(kredit), 0) as total_kredit')
            ->groupBy('kode_perkiraan')
            ->get()
            ->keyBy('kode_perkiraan');

        $allCodes = $masterCoa->keys()->merge($glCumulative->keys())->unique();

        $kasOperasional = 0.0;
        $piutangIklan = 0.0;
        $piutangSirkulasi = 0.0;
        $asetLancarLain = 0.0;
        $hargaPerolehanAset = 0.0;
        $akumulasiPenyusutan = 0.0;
        $utangUsaha = 0.0;
        $utangPajak = 0.0;
        $modalSaham = 0.0;
        $labaDitahanGl = 0.0;
        $labaRugiAkumulasiGl = 0.0;

        $kodePiutangIklan = $this->accountingService->getMappedAccount('piutang_iklan')['kode'];
        $kodePiutangSirk = $this->accountingService->getMappedAccount('piutang_sirkulasi')['kode'];

        foreach ($allCodes as $kode) {
            $akun = $masterCoa->get($kode);
            $gl = $glCumulative->get($kode);
            $masterAwal = (float) ($akun?->saldo_awal ?? 0);
            $saldoNormal = $akun?->saldo_normal ?? AkunPerkiraan::deriveSaldoNormalFromKode((string) $kode);
            $isKreditNormal = ($saldoNormal === 'kredit');

            $d = (float) ($gl->total_debet ?? 0) + (!$isKreditNormal && $masterAwal != 0 ? $masterAwal : 0);
            $k = (float) ($gl->total_kredit ?? 0) + ($isKreditNormal && $masterAwal != 0 ? $masterAwal : 0);
            $netDebet = $d - $k;
            $netKredit = $k - $d;

            if (str_starts_with($kode, '1.00.00.') || str_starts_with($kode, '1.00.01.') || str_starts_with($kode, '1.00.02.') || str_starts_with($kode, '1.02.')) {
                $kasOperasional += $netDebet;
            } elseif ($kode === $kodePiutangIklan || str_starts_with($kode, '1.00.04.01.01.01') || str_starts_with($kode, '1.00.04.01.01.02')) {
                $piutangIklan += $netDebet;
            } elseif ($kode === $kodePiutangSirk || str_starts_with($kode, '1.00.04.')) {
                $piutangSirkulasi += $netDebet;
            } elseif (str_starts_with($kode, '1.00.05.') || str_starts_with($kode, '1.00.06.') || str_starts_with($kode, '1.00.07.') || str_starts_with($kode, '1.00.08.')) {
                $asetLancarLain += $netDebet;
            } elseif (str_starts_with($kode, '1.00.10.')) {
                $hargaPerolehanAset += $netDebet;
            } elseif (str_starts_with($kode, '1.00.11.')) {
                $akumulasiPenyusutan += $netKredit;
            } elseif (str_starts_with($kode, '1.')) {
                $asetLancarLain += $netDebet;
            } elseif (str_starts_with($kode, '2.00.03.')) {
                $utangPajak += $netKredit;
            } elseif (str_starts_with($kode, '2.')) {
                $utangUsaha += $netKredit;
            } elseif (str_starts_with($kode, '3.00.01')) {
                $modalSaham += $netKredit;
            } elseif (str_starts_with($kode, '3.')) {
                $labaDitahanGl += $netKredit;
            } elseif (str_starts_with($kode, '4.') || str_starts_with($kode, '7.')) {
                $labaRugiAkumulasiGl += $netKredit;
            } elseif (str_starts_with($kode, '5.') || str_starts_with($kode, '6.') || str_starts_with($kode, '8.') || str_starts_with($kode, '9') || $kode === '99') {
                $labaRugiAkumulasiGl -= $netDebet;
            }
        }

        // Gabungkan aset lancar lain (termasuk PPh 23 / Biaya Dibayar Dimuka / Persediaan) ke piutang atau tampilkan proporsional tanpa merusak keseimbangan
        $totalAsetLancar = $kasOperasional + $piutangIklan + $piutangSirkulasi + $asetLancarLain;

        // Nilai buku aset tetap dari akun perolehan (1.00.10.*) dikurangi akumulasi penyusutan (1.00.11.*)
        $nilaiBukuAset = $hargaPerolehanAset - $akumulasiPenyusutan;
        $totalAset = $totalAsetLancar + $nilaiBukuAset;

        $totalKewajiban = $utangUsaha + $utangPajak;
        $labaDitahan = $labaDitahanGl + $labaRugiAkumulasiGl;
        $totalEkuitas = $modalSaham + $labaDitahan;
        $selisihNeraca = $totalAset - ($totalKewajiban + $totalEkuitas);
        $isSeimbang = abs($selisihNeraca) < 1.0;

        $unpostedSummary = $this->accountingService->getUnpostedSubledgerSummary($periode);

        return view('pages.accounting.laporan.neraca', compact(
            'periode',
            'kasOperasional',
            'piutangIklan',
            'piutangSirkulasi',
            'asetLancarLain',
            'totalAsetLancar',
            'hargaPerolehanAset',
            'akumulasiPenyusutan',
            'nilaiBukuAset',
            'totalAset',
            'utangUsaha',
            'utangPajak',
            'totalKewajiban',
            'modalSaham',
            'labaDitahan',
            'totalEkuitas',
            'selisihNeraca',
            'isSeimbang',
            'unpostedSummary'
        ));
    }

    /**
     * Cek apakah kode perkiraan termasuk akun Kas / Bank / Setara Kas (sesuai pengelompokan Neraca).
     */
    protected function isCashOrBankCode(string $kode): bool
    {
        return str_starts_with($kode, '1.00.00')
            || str_starts_with($kode, '1.00.01')
            || str_starts_with($kode, '1.00.02')
            || str_starts_with($kode, '1.02.');
    }

    /**
     * Hitung Arus Kas Metode Langsung berbasis 100% General Ledger (PSAK 2)
     * agar Saldo Akhir Kas Arus Kas selalu rekonsiliasi 100% dengan Kas & Bank pada Neraca.
     */
    protected function computeGlCashFlowPeriod(string $periode): array
    {
        $start = Carbon::parse($periode . '-01')->startOfMonth()->toDateString();
        $end = Carbon::parse($periode . '-01')->endOfMonth()->toDateString();

        $saldoAwalCoaKas = (float) AkunPerkiraan::where(function ($q) {
                $q->where('kode_perkiraan', 'like', '1.00.00%')
                  ->orWhere('kode_perkiraan', 'like', '1.00.01%')
                  ->orWhere('kode_perkiraan', 'like', '1.00.02%')
                  ->orWhere('kode_perkiraan', 'like', '1.02.%');
            })
            ->sum('saldo_awal');

        $glOpeningNet = (float) JurnalUmumDetail::whereHas('jurnal', fn ($q) => $q->where('status', 'posted')->whereDate('tanggal', '<', $start))
            ->where(function ($q) {
                $q->where('kode_perkiraan', 'like', '1.00.00%')
                  ->orWhere('kode_perkiraan', 'like', '1.00.01%')
                  ->orWhere('kode_perkiraan', 'like', '1.00.02%')
                  ->orWhere('kode_perkiraan', 'like', '1.02.%');
            })
            ->selectRaw('COALESCE(SUM(debet - kredit), 0) as net')
            ->value('net');

        $saldoAwalKas = $saldoAwalCoaKas + $glOpeningNet;

        $jurnals = JurnalUmum::with('details')
            ->where('status', 'posted')
            ->whereDate('tanggal', '>=', $start)
            ->whereDate('tanggal', '<=', $end)
            ->where(function ($q) {
                $q->whereNull('referensi')->orWhere('referensi', 'not like', 'CLOSE-%');
            })
            ->whereHas('details', function ($q) {
                $q->where('kode_perkiraan', 'like', '1.00.00%')
                  ->orWhere('kode_perkiraan', 'like', '1.00.01%')
                  ->orWhere('kode_perkiraan', 'like', '1.00.02%')
                  ->orWhere('kode_perkiraan', 'like', '1.02.%');
            })
            ->get();

        $penerimaanIklan = 0.0;
        $penerimaanSirkulasi = 0.0;
        $penerimaanLainnya = 0.0;
        $pengeluaranKomisi = 0.0;
        $pengeluaranOperasionalLain = 0.0;
        $pembelianAsetTetap = 0.0;
        $pelepasanAsetTetap = 0.0;
        $arusKasPendanaan = 0.0;

        foreach ($jurnals as $jurnal) {
            $cashDelta = 0.0;
            $counterparties = [];

            foreach ($jurnal->details as $d) {
                $kode = (string) $d->kode_perkiraan;
                if ($this->isCashOrBankCode($kode)) {
                    $cashDelta += ((float) $d->debet - (float) $d->kredit);
                } else {
                    $counterparties[] = $d;
                }
            }

            if (abs($cashDelta) < 0.005) {
                continue;
            }

            $isPendanaan = false;
            $isInvestasi = false;
            $isSirkulasi = ($jurnal->sumber === 'sirkulasi');
            $isIklan = false;
            $isKomisi = str_contains(mb_strtolower((string) $jurnal->keterangan), 'komisi')
                || str_contains(mb_strtolower((string) $jurnal->keterangan), 'insentif');

            foreach ($counterparties as $cp) {
                $cpKode = (string) $cp->kode_perkiraan;
                $cpNama = mb_strtolower((string) $cp->nama_perkiraan);
                if (str_starts_with($cpKode, '3.') || str_starts_with($cpKode, '2.04.')) {
                    $isPendanaan = true;
                } elseif (str_starts_with($cpKode, '1.00.10') || str_starts_with($cpKode, '7.00.01.01.03')) {
                    $isInvestasi = true;
                } elseif (str_starts_with($cpKode, '1.00.04.01.01.00') || str_starts_with($cpKode, '4.00.04')) {
                    $isSirkulasi = true;
                } elseif (
                    str_starts_with($cpKode, '1.00.04.01.01.01')
                    || str_starts_with($cpKode, '2.00.01')
                    || str_starts_with($cpKode, '4.00.01')
                    || str_starts_with($cpKode, '4.00.02')
                    || str_starts_with($cpKode, '4.00.03')
                ) {
                    $isIklan = true;
                }
                if (str_contains($cpNama, 'komisi') || str_contains($cpNama, 'insentif')) {
                    $isKomisi = true;
                }
            }

            if ($isPendanaan) {
                $arusKasPendanaan += $cashDelta;
            } elseif ($isInvestasi) {
                if ($cashDelta < 0) {
                    $pembelianAsetTetap += abs($cashDelta);
                } else {
                    $pelepasanAsetTetap += $cashDelta;
                }
            } elseif ($cashDelta > 0) {
                if ($isSirkulasi) {
                    $penerimaanSirkulasi += $cashDelta;
                } elseif ($isIklan || str_contains((string) $jurnal->referensi, 'KAS-IKL')) {
                    $penerimaanIklan += $cashDelta;
                } else {
                    $penerimaanLainnya += $cashDelta;
                }
            } else {
                $out = abs($cashDelta);
                if ($isKomisi) {
                    $pengeluaranKomisi += $out;
                } else {
                    $pengeluaranOperasionalLain += $out;
                }
            }
        }

        $penerimaanPelanggan = $penerimaanIklan + $penerimaanSirkulasi + $penerimaanLainnya;
        $pembayaranOperasional = $pengeluaranKomisi + $pengeluaranOperasionalLain;
        $arusKasOperasi = $penerimaanPelanggan - $pembayaranOperasional;
        $arusKasInvestasi = $pelepasanAsetTetap - $pembelianAsetTetap;
        $kenaikanBersihKas = $arusKasOperasi + $arusKasInvestasi + $arusKasPendanaan;
        $saldoAkhirKas = $saldoAwalKas + $kenaikanBersihKas;

        return [
            'penerimaanPelanggan'        => $penerimaanPelanggan,
            'penerimaanIklan'            => $penerimaanIklan,
            'penerimaanSirkulasi'        => $penerimaanSirkulasi,
            'penerimaanLainnya'          => $penerimaanLainnya,
            'pembayaranOperasional'      => $pembayaranOperasional,
            'pengeluaranKomisi'          => $pengeluaranKomisi,
            'pengeluaranOperasionalLain' => $pengeluaranOperasionalLain,
            'pembelianAsetTetap'         => $pembelianAsetTetap,
            'pelepasanAsetTetap'         => $pelepasanAsetTetap,
            'arusKasOperasi'             => $arusKasOperasi,
            'arusKasInvestasi'           => $arusKasInvestasi,
            'arusKasPendanaan'           => $arusKasPendanaan,
            'kenaikanBersihKas'          => $kenaikanBersihKas,
            'saldoAwalKas'               => $saldoAwalKas,
            'saldoAkhirKas'              => $saldoAkhirKas,
        ];
    }

    public function arusKas(Request $request)
    {
        $periode = $this->normalizePeriode($request->input('periode'));
        $periodeStart = Carbon::parse($periode . '-01')->startOfMonth()->toDateString();
        $periodeEnd = Carbon::parse($periode . '-01')->endOfMonth()->toDateString();
        $prevPeriode = Carbon::parse($periode . '-01')->subMonth()->format('Y-m');

        $curr = $this->computeGlCashFlowPeriod($periode);
        $prev = $this->computeGlCashFlowPeriod($prevPeriode);

        $penerimaanPelanggan = $curr['penerimaanPelanggan'];
        $penerimaanIklan = $curr['penerimaanIklan'];
        $penerimaanSirkulasi = $curr['penerimaanSirkulasi'];
        $penerimaanLainnya = $curr['penerimaanLainnya'];
        $pembayaranOperasional = $curr['pembayaranOperasional'];
        $pengeluaranKomisi = $curr['pengeluaranKomisi'];
        $pengeluaranOperasionalLain = $curr['pengeluaranOperasionalLain'];
        $pembelianAsetTetap = $curr['pembelianAsetTetap'];
        $pelepasanAsetTetap = $curr['pelepasanAsetTetap'];
        $arusKasOperasi = $curr['arusKasOperasi'];
        $arusKasInvestasi = $curr['arusKasInvestasi'];
        $arusKasPendanaan = $curr['arusKasPendanaan'];
        $kenaikanBersihKas = $curr['kenaikanBersihKas'];
        $saldoAwalKas = $curr['saldoAwalKas'];
        $saldoAkhirKas = $curr['saldoAkhirKas'];

        $prevTotalKasMasuk = $prev['penerimaanPelanggan'];
        $prevPenerimaanIklan = $prev['penerimaanIklan'];
        $prevPenerimaanSirkulasi = $prev['penerimaanSirkulasi'];
        $prevPenerimaanLainnya = $prev['penerimaanLainnya'];
        $prevTotalKasKeluar = $prev['pembayaranOperasional'];
        $prevPengeluaranKomisi = $prev['pengeluaranKomisi'];
        $prevPengeluaranOps = $prev['pengeluaranOperasionalLain'];
        $prevPembelianAset = $prev['pembelianAsetTetap'];
        $prevPelepasanAset = $prev['pelepasanAsetTetap'];
        $prevArusKasOperasi = $prev['arusKasOperasi'];
        $prevArusKasInvestasi = $prev['arusKasInvestasi'];
        $prevArusKasPendanaan = $prev['arusKasPendanaan'];
        $prevKenaikanBersihKas = $prev['kenaikanBersihKas'];
        $prevSaldoAwalKas = $prev['saldoAwalKas'];
        $prevSaldoAkhirKas = $prev['saldoAkhirKas'];

        $neracaKasBank = (float) ($this->neraca($request)->getData()['kasOperasional'] ?? $saldoAkhirKas);
        $isRekonsiliasiKlop = abs($saldoAkhirKas - $neracaKasBank) < 1.0;

        $kmScope = fn () => $this->accountingService->kasMasukAktif();
        $kkScope = fn () => $this->accountingService->kasKeluarBebanAktif();
        $transaksiMasuk = $kmScope()
            ->whereRaw('DATE(COALESCE(tanggal_terima, tgl_transaksi)) BETWEEN ? AND ?', [$periodeStart, $periodeEnd])
            ->orderByDesc('tgl_transaksi')
            ->orderByDesc('id')
            ->take(20)
            ->get();

        $transaksiKeluar = $kkScope()
            ->whereDate('tanggal_keluar', '>=', $periodeStart)
            ->whereDate('tanggal_keluar', '<=', $periodeEnd)
            ->orderByDesc('tanggal_keluar')
            ->orderByDesc('id')
            ->take(20)
            ->get();

        return view('pages.accounting.laporan.arus_kas', compact(
            'periode',
            'prevPeriode',
            'penerimaanPelanggan',
            'penerimaanIklan',
            'penerimaanSirkulasi',
            'penerimaanLainnya',
            'pembayaranOperasional',
            'pengeluaranKomisi',
            'pengeluaranOperasionalLain',
            'pembelianAsetTetap',
            'pelepasanAsetTetap',
            'arusKasOperasi',
            'arusKasInvestasi',
            'arusKasPendanaan',
            'kenaikanBersihKas',
            'saldoAwalKas',
            'saldoAkhirKas',
            'neracaKasBank',
            'isRekonsiliasiKlop',
            'prevTotalKasMasuk',
            'prevPenerimaanIklan',
            'prevPenerimaanSirkulasi',
            'prevPenerimaanLainnya',
            'prevTotalKasKeluar',
            'prevPengeluaranKomisi',
            'prevPengeluaranOps',
            'prevPembelianAset',
            'prevPelepasanAset',
            'prevArusKasOperasi',
            'prevArusKasInvestasi',
            'prevArusKasPendanaan',
            'prevKenaikanBersihKas',
            'prevSaldoAwalKas',
            'prevSaldoAkhirKas',
            'transaksiMasuk',
            'transaksiKeluar'
        ));
    }

    public function ekuitas(Request $request)
    {
        $periode = $this->normalizePeriode($request->input('periode'));
        $startDate = Carbon::parse($periode . '-01')->startOfMonth()->toDateString();
        $endDate = Carbon::parse($periode . '-01')->endOfMonth()->toDateString();
        $lrData = $this->labaRugi($request)->getData();
        $neracaData = $this->neraca($request)->getData();

        $masterModalAwal = (float) AkunPerkiraan::where('kode_perkiraan', 'like', '3.00.01%')->sum('saldo_awal');
        $glModalSebelum = (float) JurnalUmumDetail::whereHas('jurnal', fn ($q) => $q->where('status', 'posted')->whereDate('tanggal', '<', $startDate))
            ->where('kode_perkiraan', 'like', '3.00.01%')
            ->selectRaw('COALESCE(SUM(kredit) - SUM(debet), 0) as net')
            ->value('net');
        $penambahanModal = (float) JurnalUmumDetail::whereHas('jurnal', fn ($q) => $q->where('status', 'posted')->whereDate('tanggal', '>=', $startDate)->whereDate('tanggal', '<=', $endDate))
            ->where('kode_perkiraan', 'like', '3.00.01%')
            ->selectRaw('COALESCE(SUM(kredit) - SUM(debet), 0) as net')
            ->value('net');

        $priveDividen = (float) JurnalUmumDetail::whereHas('jurnal', fn ($q) => $q->where('status', 'posted')->whereDate('tanggal', '>=', $startDate)->whereDate('tanggal', '<=', $endDate))
            ->where('kode_perkiraan', 'like', '3.00.04%')
            ->selectRaw('COALESCE(SUM(debet) - SUM(kredit), 0) as net')
            ->value('net');

        // Hitung Saldo Awal Laba Ditahan langsung dari GL (saldo_awal 3.00.02/03/04 + mutasi ekuitas & laba rugi < startDate)
        $masterLabaDitahanAwal = (float) AkunPerkiraan::where(function ($q) {
                $q->where('kode_perkiraan', 'like', '3.00.02%')
                  ->orWhere('kode_perkiraan', 'like', '3.00.03%');
            })->sum('saldo_awal')
            - (float) AkunPerkiraan::where('kode_perkiraan', 'like', '3.00.04%')->sum('saldo_awal');

        $priorGlRows = JurnalUmumDetail::whereHas('jurnal', fn ($q) => $q->where('status', 'posted')->whereDate('tanggal', '<', $startDate))
            ->where(function ($q) {
                $q->where('kode_perkiraan', 'like', '3.00.02%')
                  ->orWhere('kode_perkiraan', 'like', '3.00.03%')
                  ->orWhere('kode_perkiraan', 'like', '3.00.04%')
                  ->orWhere('kode_perkiraan', 'like', '4.%')
                  ->orWhere('kode_perkiraan', 'like', '5.%')
                  ->orWhere('kode_perkiraan', 'like', '6.%')
                  ->orWhere('kode_perkiraan', 'like', '7.%')
                  ->orWhere('kode_perkiraan', 'like', '8.%')
                  ->orWhere('kode_perkiraan', 'like', '9%')
                  ->orWhere('kode_perkiraan', '99');
            })
            ->selectRaw('COALESCE(SUM(kredit) - SUM(debet), 0) as net')
            ->value('net');

        $masterNominalAwal = (float) AkunPerkiraan::where(function ($q) {
                $q->where('kode_perkiraan', 'like', '4.%')
                  ->orWhere('kode_perkiraan', 'like', '7.%');
            })->sum('saldo_awal')
            - (float) AkunPerkiraan::where(function ($q) {
                $q->where('kode_perkiraan', 'like', '5.%')
                  ->orWhere('kode_perkiraan', 'like', '6.%')
                  ->orWhere('kode_perkiraan', 'like', '8.%')
                  ->orWhere('kode_perkiraan', 'like', '9%')
                  ->orWhere('kode_perkiraan', '99');
            })->sum('saldo_awal');

        $labaDitahanAwal = $masterLabaDitahanAwal + $masterNominalAwal + (float) $priorGlRows;

        $koreksiEkuitas = (float) JurnalUmumDetail::whereHas('jurnal', function ($q) use ($startDate, $endDate) {
                $q->where('status', 'posted')
                    ->whereDate('tanggal', '>=', $startDate)
                    ->whereDate('tanggal', '<=', $endDate)
                    ->where(function ($r) {
                        $r->whereNull('referensi')->orWhere('referensi', 'not like', 'CLOSE-%');
                    });
            })
            ->where(function ($q) {
                $q->where('kode_perkiraan', 'like', '3.00.02%')
                  ->orWhere('kode_perkiraan', 'like', '3.00.03%');
            })
            ->selectRaw('COALESCE(SUM(kredit) - SUM(debet), 0) as net')
            ->value('net');

        $labaBersih = (float) ($lrData['labaBersih'] ?? $lrData['labaOperasional'] ?? 0);
        $totalEkuitasNeraca = (float) ($neracaData['totalEkuitas'] ?? 0);
        $modalAwal = $masterModalAwal + $glModalSebelum;
        $modalSahamAkhir = $modalAwal + $penambahanModal;
        $modalAkhir = $modalSahamAkhir + $labaDitahanAwal + $koreksiEkuitas + $labaBersih - $priveDividen;

        return view('pages.accounting.laporan.ekuitas', compact(
            'periode',
            'modalAwal',
            'penambahanModal',
            'modalSahamAkhir',
            'labaDitahanAwal',
            'koreksiEkuitas',
            'labaBersih',
            'priveDividen',
            'totalEkuitasNeraca',
            'modalAkhir'
        ));
    }

    public function rincianBeban(Request $request)
    {
        $periode = $this->normalizePeriode($request->input('periode'));
        $startDate = Carbon::parse($periode . '-01')->startOfMonth()->toDateString();
        $endDate = Carbon::parse($periode . '-01')->endOfMonth()->toDateString();

        $daftarBeban = $this->accountingService->kasKeluarBebanAktif()
            ->whereDate('tanggal_keluar', '>=', $startDate)
            ->whereDate('tanggal_keluar', '<=', $endDate)
            ->latest('id')
            ->get();

        $totalBeban = (float) $daftarBeban->sum(fn ($b) => (float) ($b->nominal_keluar ?: $b->jumlah_keluar ?: 0));

        $glBebanSummary = JurnalUmumDetail::whereHas('jurnal', function ($q) use ($startDate, $endDate) {
                $q->where('status', 'posted')
                    ->whereDate('tanggal', '>=', $startDate)
                    ->whereDate('tanggal', '<=', $endDate);
            })
            ->where(fn ($q) => $q->where('kode_perkiraan', 'like', '5.%')->orWhere('kode_perkiraan', 'like', '6.%'))
            ->selectRaw('kode_perkiraan, MAX(nama_perkiraan) as nama_perkiraan, COALESCE(SUM(debet) - SUM(kredit), 0) as total_gl')
            ->groupBy('kode_perkiraan')
            ->orderByDesc('total_gl')
            ->get();

        return view('pages.accounting.laporan.rincian_beban', compact(
            'periode',
            'daftarBeban',
            'totalBeban',
            'glBebanSummary'
        ));
    }

    public function cetakNeraca(Request $request)
    {
        $response = $this->neraca($request);
        return view('pages.accounting.laporan.cetak.neraca', $response->getData());
    }

    public function cetakLabaRugi(Request $request)
    {
        $response = $this->labaRugi($request);
        return view('pages.accounting.laporan.cetak.laba_rugi', $response->getData());
    }

    public function cetakArusKas(Request $request)
    {
        $response = $this->arusKas($request);
        return view('pages.accounting.laporan.cetak.arus_kas', $response->getData());
    }

    public function cetakEkuitas(Request $request)
    {
        $response = $this->ekuitas($request);
        return view('pages.accounting.laporan.cetak.ekuitas', $response->getData());
    }

    public function cetakRincianBeban(Request $request)
    {
        $response = $this->rincianBeban($request);
        return view('pages.accounting.laporan.cetak.rincian_beban', $response->getData());
    }
}
