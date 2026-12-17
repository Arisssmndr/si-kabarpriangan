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
     * Laporan Laba Rugi (100% GL-Driven: JurnalUmum POSTED dikelompokkan dinamis per Kode Bidang & COA).
     * Mengacu pada format resmi PT. Berkah Pikiran Rakyat (HU. Kabar Priangan) & PSAK 1.
     */
    public function labaRugi(Request $request)
    {
        $this->accountingService->ensureSystemAccountsExist();

        $periode = $this->normalizePeriode($request->input('periode'));
        $periodeCarbon = Carbon::parse($periode . '-01');
        $startDate = $periodeCarbon->copy()->startOfMonth()->toDateString();
        $endDate = $periodeCarbon->copy()->endOfMonth()->toDateString();
        $tahunLaporan = (int) $periodeCarbon->year;
        $bulanLaporanLabel = $periodeCarbon->translatedFormat('F');

        $coaNamesByKode = AkunPerkiraan::selectRaw('kode_perkiraan, MAX(nama_perkiraan) as nama_perkiraan, MAX(kode_bidang) as kode_bidang')
            ->groupBy('kode_perkiraan')
            ->get()
            ->keyBy('kode_perkiraan');

        $glRows = JurnalUmumDetail::whereHas('jurnal', function ($q) use ($startDate, $endDate) {
                $q->where('status', 'posted')
                    ->whereDate('tanggal', '>=', $startDate)
                    ->whereDate('tanggal', '<=', $endDate)
                    ->where(function ($r) {
                        $r->whereNull('referensi')
                          ->orWhere(fn ($x) => $x->where('referensi', 'not like', 'CLOSE-%')->where('referensi', 'not like', 'REV-CLOSE-%'));
                    });
            })
            ->selectRaw('kode_perkiraan, kode_bidang, MAX(nama_perkiraan) as nama_gl, COALESCE(SUM(debet), 0) as total_debet, COALESCE(SUM(kredit), 0) as total_kredit')
            ->groupBy('kode_perkiraan', 'kode_bidang')
            ->orderBy('kode_perkiraan')
            ->get();

        // 1. Penghasilan Usaha
        $pendapatanKoranKotor = 0.0;
        $pendapatanIklanKotor = 0.0;
        $returSirkulasi = 0.0;
        $returIklan = 0.0;

        // 2. Beban Pokok Penjualan (Kepala 5)
        $biayaCetak = 0.0;
        $biayaRedaksi = 0.0;
        $biayaTeknikRedaksi = 0.0;

        // 3. Beban Usaha (Kepala 6) -> Pemasaran & Administrasi
        $bebanPromosi = 0.0;
        $bebanSirkulasi = 0.0;
        $bebanIklan = 0.0;
        $bebanPimpinan = 0.0;
        $bebanKeuangan = 0.0;
        $bebanAkuntansi = 0.0;
        $bebanSdmSekretariat = 0.0;
        $bebanPenyusutan = 0.0;

        // 4. Pendapatan Lain-lain (Kepala 7 & 4 lain)
        $pendapatanKoranSisa = 0.0;
        $pendapatanKaryawan = 0.0;
        $pendapatanJasaIklan = 0.0;
        $pendapatanOnlineLain = 0.0;
        $pendapatanPortalGrup = 0.0;
        $pendapatanLainLainnya = 0.0;

        // 5. Beban Lain-lain (Kepala 8 & 9 / 99)
        $bebanManajemenBpr = 0.0;
        $bebanPengeluaranLain = 0.0;
        $bebanSetoranBpr = 0.0;
        $bebanPengeluaranOnline = 0.0;

        $kodeSusut = $this->accountingService->getMappedAccount('beban_penyusutan')['kode'];

        $lineDetails = [];
        $pushDetail = function (string $key, string $kode, string $nama, float $amount, ?string $bidang = null) use (&$lineDetails) {
            if (abs($amount) < 0.01) {
                return;
            }
            $lineDetails[$key][] = [
                'kode'   => $kode,
                'bidang' => $bidang,
                'nama'   => $nama,
                'amount' => $amount,
            ];
        };

        foreach ($glRows as $row) {
            $kode = (string) $row->kode_perkiraan;
            $coaInfo = $coaNamesByKode->get($kode);
            $bidang = trim((string) ($row->kode_bidang ?: ($coaInfo?->kode_bidang ?? '')));
            $namaAkun = (string) ($row->nama_gl ?: ($coaInfo?->nama_perkiraan ?? $kode));
            $namaLower = mb_strtolower($namaAkun);

            $d = (float) $row->total_debet;
            $k = (float) $row->total_kredit;
            $netKredit = $k - $d;
            $netDebet = $d - $k;

            if (str_starts_with($kode, '4.00.01.') || str_starts_with($kode, '4.00.02.') || str_starts_with($kode, '4.00.03.')) {
                $pendapatanIklanKotor += $netKredit;
                $pushDetail('penjualan_iklan', $kode, $namaAkun, $netKredit, $bidang);
            } elseif (str_starts_with($kode, '4.00.04.')) {
                $pendapatanKoranKotor += $netKredit;
                $pushDetail('penjualan_koran', $kode, $namaAkun, $netKredit, $bidang);
            } elseif (str_starts_with($kode, '4.00.05.01.01')) {
                $returIklan += $netDebet;
                $pushDetail('penjualan_iklan', $kode, 'Retur/CN: ' . $namaAkun, -$netDebet, $bidang);
            } elseif (str_starts_with($kode, '4.00.05.01.02')) {
                $returSirkulasi += $netDebet;
                $pushDetail('penjualan_koran', $kode, 'Retur/CN: ' . $namaAkun, -$netDebet, $bidang);
            } elseif (str_starts_with($kode, '5.')) {
                if ($bidang === '06' || (str_contains($namaLower, 'redaksi') && !str_contains($namaLower, 'teknik') && !str_contains($namaLower, 'tehnik'))) {
                    $biayaRedaksi += $netDebet;
                    $pushDetail('biaya_redaksi', $kode, $namaAkun, $netDebet, $bidang);
                } elseif ($bidang === '08' || str_contains($namaLower, 'teknik') || str_contains($namaLower, 'tehnik')) {
                    $biayaTeknikRedaksi += $netDebet;
                    $pushDetail('biaya_teknik_redaksi', $kode, $namaAkun, $netDebet, $bidang);
                } else {
                    $biayaCetak += $netDebet;
                    $pushDetail('biaya_cetak', $kode, $namaAkun, $netDebet, $bidang);
                }
            } elseif (str_starts_with($kode, '6.')) {
                if ($kode === $kodeSusut || str_starts_with($kode, '6.00.22.')) {
                    $bebanPenyusutan += $netDebet;
                    $bebanKeuangan += $netDebet;
                    $pushDetail('beban_keuangan', $kode, $namaAkun, $netDebet, $bidang);
                } elseif ($bidang === '10') {
                    $bebanPromosi += $netDebet;
                    $pushDetail('beban_promosi', $kode, $namaAkun, $netDebet, $bidang);
                } elseif ($bidang === '02') {
                    $bebanSirkulasi += $netDebet;
                    $pushDetail('beban_sirkulasi', $kode, $namaAkun, $netDebet, $bidang);
                } elseif (in_array($bidang, ['01', '21'], true)) {
                    $bebanIklan += $netDebet;
                    $pushDetail('beban_iklan', $kode, $namaAkun, $netDebet, $bidang);
                } elseif ($bidang === '07') {
                    $bebanPimpinan += $netDebet;
                    $pushDetail('beban_pimpinan', $kode, $namaAkun, $netDebet, $bidang);
                } elseif ($bidang === '04') {
                    $bebanAkuntansi += $netDebet;
                    $pushDetail('beban_akuntansi', $kode, $namaAkun, $netDebet, $bidang);
                } elseif (in_array($bidang, ['03', '20'], true)) {
                    $bebanSdmSekretariat += $netDebet;
                    $pushDetail('beban_sdm_sekretariat', $kode, $namaAkun, $netDebet, $bidang);
                } else {
                    // Bidang 05 (Keuangan) atau fallback umum
                    $bebanKeuangan += $netDebet;
                    $pushDetail('beban_keuangan', $kode, $namaAkun, $netDebet, $bidang);
                }
            } elseif (str_starts_with($kode, '4.') || str_starts_with($kode, '7.')) {
                if (str_starts_with($kode, '7.00.01.01.02') || str_starts_with($kode, '7.00.02.01.02') || str_contains($namaLower, 'koran sisa')) {
                    $pendapatanKoranSisa += $netKredit;
                    $pushDetail('pendapatan_koran_sisa', $kode, $namaAkun, $netKredit, $bidang);
                } elseif (str_starts_with($kode, '7.00.01.01.03') || str_contains($namaLower, 'karyawan')) {
                    $pendapatanKaryawan += $netKredit;
                    $pushDetail('pendapatan_karyawan', $kode, $namaAkun, $netKredit, $bidang);
                } elseif (str_starts_with($kode, '7.00.01.01.04') || str_contains($namaLower, 'jasa iklan')) {
                    $pendapatanJasaIklan += $netKredit;
                    $pushDetail('pendapatan_jasa_iklan', $kode, $namaAkun, $netKredit, $bidang);
                } elseif (str_starts_with($kode, '7.00.01.01.07') || str_contains($namaLower, 'iklan online')) {
                    $pendapatanOnlineLain += $netKredit;
                    $pushDetail('pendapatan_online_lain', $kode, $namaAkun, $netKredit, $bidang);
                } elseif (str_starts_with($kode, '7.00.01.01.08') || str_contains($namaLower, 'portal')) {
                    $pendapatanPortalGrup += $netKredit;
                    $pushDetail('pendapatan_portal_grup', $kode, $namaAkun, $netKredit, $bidang);
                } else {
                    $pendapatanLainLainnya += $netKredit;
                    $pushDetail('pendapatan_lain_lainnya', $kode, $namaAkun, $netKredit, $bidang);
                }
            } elseif (str_starts_with($kode, '8.') || str_starts_with($kode, '9') || $kode === '99') {
                if (str_starts_with($kode, '8.00.01.01.02') || str_contains($namaLower, 'management')) {
                    $bebanManajemenBpr += $netDebet;
                    $pushDetail('beban_manajemen_bpr', $kode, $namaAkun, $netDebet, $bidang);
                } elseif (str_starts_with($kode, '8.00.01.01.04') || str_contains($namaLower, 'setoran')) {
                    $bebanSetoranBpr += $netDebet;
                    $pushDetail('beban_setoran_bpr', $kode, $namaAkun, $netDebet, $bidang);
                } elseif (str_starts_with($kode, '8.00.01.01.05') || str_contains($namaLower, 'portal') || str_contains($namaLower, 'online')) {
                    $bebanPengeluaranOnline += $netDebet;
                    $pushDetail('beban_pengeluaran_online', $kode, $namaAkun, $netDebet, $bidang);
                } else {
                    $bebanPengeluaranLain += $netDebet;
                    $pushDetail('beban_pengeluaran_lain', $kode, $namaAkun, $netDebet, $bidang);
                }
            }
        }

        // Penghasilan Usaha (Net per kanal + agregat kompatibel)
        $pendapatanIklan = $pendapatanIklanKotor;
        $pendapatanSirkulasi = $pendapatanKoranKotor;
        $penjualanKoranNet = $pendapatanKoranKotor - $returSirkulasi;
        $penjualanIklanNet = $pendapatanIklanKotor - $returIklan;
        $totalPendapatanKotor = $pendapatanIklan + $pendapatanSirkulasi;
        $totalRetur = $returIklan + $returSirkulasi;
        $pendapatanBersih = $totalPendapatanKotor - $totalRetur;

        // Beban Pokok Penjualan (HPP)
        $hppCetak = $biayaCetak + $biayaRedaksi + $biayaTeknikRedaksi;
        $labaKotor = $pendapatanBersih - $hppCetak;

        // Beban Usaha KP
        $totalBebanPemasaran = $bebanPromosi + $bebanSirkulasi + $bebanIklan;
        $totalBebanAdministrasi = $bebanPimpinan + $bebanKeuangan + $bebanAkuntansi + $bebanSdmSekretariat;
        $totalBebanOperasional = $totalBebanPemasaran + $totalBebanAdministrasi;
        $bebanKasKeluar = $totalBebanOperasional - $bebanPenyusutan;
        $labaOperasional = $labaKotor - $totalBebanOperasional;

        // Pendapatan & Beban Lain-lain
        $pendapatanLain = $pendapatanKoranSisa + $pendapatanKaryawan + $pendapatanJasaIklan + $pendapatanOnlineLain + $pendapatanPortalGrup + $pendapatanLainLainnya;
        $bebanLain = $bebanManajemenBpr + $bebanPengeluaranLain + $bebanSetoranBpr + $bebanPengeluaranOnline;
        $jumlahPendapatanBebanLain = $pendapatanLain - $bebanLain;
        $labaBersih = $labaOperasional + $jumlahPendapatanBebanLain;

        $unpostedSummary = $this->accountingService->getUnpostedSubledgerSummary($periode);

        return view('pages.accounting.laporan.laba_rugi', compact(
            'periode',
            'tahunLaporan',
            'bulanLaporanLabel',
            'pendapatanIklan',
            'pendapatanSirkulasi',
            'penjualanKoranNet',
            'penjualanIklanNet',
            'totalPendapatanKotor',
            'returIklan',
            'returSirkulasi',
            'totalRetur',
            'pendapatanBersih',
            'biayaCetak',
            'biayaRedaksi',
            'biayaTeknikRedaksi',
            'hppCetak',
            'labaKotor',
            'bebanPromosi',
            'bebanSirkulasi',
            'bebanIklan',
            'totalBebanPemasaran',
            'bebanPimpinan',
            'bebanKeuangan',
            'bebanAkuntansi',
            'bebanSdmSekretariat',
            'totalBebanAdministrasi',
            'bebanKasKeluar',
            'bebanPenyusutan',
            'totalBebanOperasional',
            'labaOperasional',
            'pendapatanKoranSisa',
            'pendapatanKaryawan',
            'pendapatanJasaIklan',
            'pendapatanOnlineLain',
            'pendapatanPortalGrup',
            'pendapatanLainLainnya',
            'pendapatanLain',
            'bebanManajemenBpr',
            'bebanPengeluaranLain',
            'bebanSetoranBpr',
            'bebanPengeluaranOnline',
            'bebanLain',
            'jumlahPendapatanBebanLain',
            'labaBersih',
            'unpostedSummary',
            'lineDetails'
        ));
    }

    /**
     * Neraca Keuangan (100% GL-Driven: Saldo Awal COA + Mutasi Posted s.d. akhir periode).
     * Susunan pos mengacu pada format Neraca resmi PT. Berkah Pikiran Rakyat (Kabar Priangan) & PSAK 1.
     */
    public function neraca(Request $request)
    {
        $this->accountingService->ensureSystemAccountsExist();

        $periode = $this->normalizePeriode($request->input('periode'));
        $periodeCarbon = Carbon::parse($periode . '-01');
        $endDate = $periodeCarbon->copy()->endOfMonth()->toDateString();
        $tahunLaporan = (int) $periodeCarbon->year;
        $startOfYear = $periodeCarbon->copy()->startOfYear()->toDateString();
        $bulanLaporanLabel = $periodeCarbon->translatedFormat('F');

        $masterCoa = AkunPerkiraan::all()
            ->groupBy('kode_perkiraan')
            ->map(function ($group, $kode) {
                $first = $group->first();
                $derivedNormal = (str_starts_with((string) $kode, '1.00.11')
                    || str_starts_with((string) $kode, '1.00.04.09')
                    || str_starts_with((string) $kode, '4.00.05'))
                    ? AkunPerkiraan::deriveSaldoNormalFromKode((string) $kode)
                    : ($first->saldo_normal ?? AkunPerkiraan::deriveSaldoNormalFromKode((string) $kode));
                return (object) [
                    'kode_perkiraan' => $kode,
                    'nama_perkiraan' => (string) ($first->nama_perkiraan ?? $kode),
                    'saldo_awal'     => (float) $group->sum('saldo_awal'),
                    'saldo_normal'   => $derivedNormal,
                ];
            });

        $glCumulative = JurnalUmumDetail::whereHas('jurnal', fn ($q) => $q->where('status', 'posted')->whereDate('tanggal', '<=', $endDate))
            ->selectRaw('kode_perkiraan, MAX(nama_perkiraan) as nama_gl, COALESCE(SUM(debet), 0) as total_debet, COALESCE(SUM(kredit), 0) as total_kredit')
            ->groupBy('kode_perkiraan')
            ->get()
            ->keyBy('kode_perkiraan');

        $glPriorYear = JurnalUmumDetail::whereHas('jurnal', fn ($q) => $q->where('status', 'posted')->whereDate('tanggal', '<', $startOfYear))
            ->selectRaw('kode_perkiraan, COALESCE(SUM(debet), 0) as total_debet, COALESCE(SUM(kredit), 0) as total_kredit')
            ->groupBy('kode_perkiraan')
            ->get()
            ->keyBy('kode_perkiraan');

        $glCurrentYear = JurnalUmumDetail::whereHas('jurnal', fn ($q) => $q->where('status', 'posted')->whereDate('tanggal', '>=', $startOfYear)->whereDate('tanggal', '<=', $endDate))
            ->selectRaw('kode_perkiraan, COALESCE(SUM(debet), 0) as total_debet, COALESCE(SUM(kredit), 0) as total_kredit')
            ->groupBy('kode_perkiraan')
            ->get()
            ->keyBy('kode_perkiraan');

        $allCodes = $masterCoa->keys()->merge($glCumulative->keys())->unique()->sort();

        // Aset Lancar
        $kas = 0.0;
        $bank = 0.0;
        $piutangSirkulasi = 0.0;
        $piutangIklan = 0.0;
        $penyisihanPiutang = 0.0;
        $piutangIklanOnline = 0.0;
        $piutangLain = 0.0;
        $bebanDimuka = 0.0;
        $pajakDibayarDimuka = 0.0;
        $asetLancarLainOther = 0.0;

        // Aset Tidak Lancar
        $tanahBangunan = 0.0;
        $kendaraan = 0.0;
        $peralatanKantor = 0.0;
        $kendaraanLeasing = 0.0;
        $akumKendaraan = 0.0;
        $akumKendaraanLeasing = 0.0;
        $akumPeralatan = 0.0;
        $asetPajakTangguhan = 0.0;

        // Kewajiban Lancar
        $hutangUsaha = 0.0;
        $hutangKonsumen = 0.0;
        $hutangPajak = 0.0;
        $kewajibanLancarLain = 0.0;

        // Kewajiban Tidak Lancar
        $hutangAfiliasi = 0.0;
        $hutangPembiayaan = 0.0;
        $hutangPascaKerja = 0.0;
        $hutangTidakLancarLain = 0.0;

        // Ekuitas
        $modalSaham = 0.0;
        $labaDitahanMurni = 0.0;
        $labaPeriodeSebelumnya = 0.0;
        $labaTahunBerjalan = 0.0;

        $kodePiutangIklan = $this->accountingService->getMappedAccount('piutang_iklan')['kode'];
        $kodePiutangSirk = $this->accountingService->getMappedAccount('piutang_sirkulasi')['kode'];

        $lineDetails = [];
        $pushDetail = function (string $key, string $kode, string $nama, float $amount) use (&$lineDetails) {
            if (abs($amount) < 0.01) {
                return;
            }
            $lineDetails[$key][] = [
                'kode'   => $kode,
                'nama'   => $nama,
                'amount' => $amount,
            ];
        };

        foreach ($allCodes as $kode) {
            $kodeStr = (string) $kode;
            $akun = $masterCoa->get($kodeStr);
            $gl = $glCumulative->get($kodeStr);
            $namaAkun = (string) ($akun?->nama_perkiraan ?? $gl?->nama_gl ?? $kodeStr);
            $namaLower = mb_strtolower($namaAkun);

            $masterAwal = (float) ($akun?->saldo_awal ?? 0);
            $saldoNormal = $akun?->saldo_normal ?? AkunPerkiraan::deriveSaldoNormalFromKode($kodeStr);
            $isKreditNormal = ($saldoNormal === 'kredit');

            $d = (float) ($gl->total_debet ?? 0) + (!$isKreditNormal && $masterAwal != 0 ? $masterAwal : 0);
            $k = (float) ($gl->total_kredit ?? 0) + ($isKreditNormal && $masterAwal != 0 ? $masterAwal : 0);
            $netDebet = $d - $k;
            $netKredit = $k - $d;

            if (str_starts_with($kodeStr, '1.00.00')) {
                $kas += $netDebet;
                $pushDetail('kas', $kodeStr, $namaAkun, $netDebet);
            } elseif (str_starts_with($kodeStr, '1.00.01') || str_starts_with($kodeStr, '1.00.02') || str_starts_with($kodeStr, '1.02.')) {
                $bank += $netDebet;
                $pushDetail('bank', $kodeStr, $namaAkun, $netDebet);
            } elseif (str_starts_with($kodeStr, '1.00.04.09') || (str_starts_with($kodeStr, '1.00.04') && (str_contains($namaLower, 'penyisihan') || str_contains($namaLower, 'tak tertagih') || str_contains($namaLower, 'cadangan')))) {
                $penyisihanPiutang += $netKredit;
                $pushDetail('penyisihan_piutang', $kodeStr, $namaAkun, $netKredit);
            } elseif (str_starts_with($kodeStr, '1.00.04.01.01.02') || (str_starts_with($kodeStr, '1.00.04') && (str_contains($namaLower, 'prmn') || str_contains($namaLower, 'online')))) {
                $piutangIklanOnline += $netDebet;
                $pushDetail('piutang_iklan_online', $kodeStr, $namaAkun, $netDebet);
            } elseif ($kodeStr === $kodePiutangSirk || str_starts_with($kodeStr, '1.00.04.01.01.00')) {
                $piutangSirkulasi += $netDebet;
                $pushDetail('piutang_sirkulasi', $kodeStr, $namaAkun, $netDebet);
            } elseif ($kodeStr === $kodePiutangIklan || str_starts_with($kodeStr, '1.00.04.')) {
                $piutangIklan += $netDebet;
                $pushDetail('piutang_iklan', $kodeStr, $namaAkun, $netDebet);
            } elseif (str_starts_with($kodeStr, '1.00.05.')) {
                $piutangLain += $netDebet;
                $pushDetail('piutang_lain', $kodeStr, $namaAkun, $netDebet);
            } elseif (str_starts_with($kodeStr, '1.00.07.') || str_starts_with($kodeStr, '1.00.08.')) {
                $bebanDimuka += $netDebet;
                $pushDetail('beban_dimuka', $kodeStr, $namaAkun, $netDebet);
            } elseif (str_starts_with($kodeStr, '1.00.06.')) {
                $pajakDibayarDimuka += $netDebet;
                $pushDetail('pajak_dibayar_dimuka', $kodeStr, $namaAkun, $netDebet);
            } elseif (str_starts_with($kodeStr, '1.00.10.')) {
                if (str_starts_with($kodeStr, '1.00.10.01.01.01') || str_contains($namaLower, 'tanah') || str_contains($namaLower, 'bangunan') || str_contains($namaLower, 'gedung')) {
                    $tanahBangunan += $netDebet;
                    $pushDetail('tanah_bangunan', $kodeStr, $namaAkun, $netDebet);
                } elseif (str_starts_with($kodeStr, '1.00.10.01.02') || str_contains($namaLower, 'leasing') || str_contains($namaLower, 'sewa pembiayaan')) {
                    $kendaraanLeasing += $netDebet;
                    $pushDetail('kendaraan_leasing', $kodeStr, $namaAkun, $netDebet);
                } elseif (str_starts_with($kodeStr, '1.00.10.01.01.02') || str_contains($namaLower, 'kendaraan')) {
                    $kendaraan += $netDebet;
                    $pushDetail('kendaraan', $kodeStr, $namaAkun, $netDebet);
                } else {
                    $peralatanKantor += $netDebet;
                    $pushDetail('peralatan_kantor', $kodeStr, $namaAkun, $netDebet);
                }
            } elseif (str_starts_with($kodeStr, '1.00.11.')) {
                if (str_starts_with($kodeStr, '1.00.11.01.02') || str_contains($namaLower, 'leasing') || str_contains($namaLower, 'sewa')) {
                    $akumKendaraanLeasing += $netKredit;
                    $pushDetail('akum_kendaraan_leasing', $kodeStr, $namaAkun, $netKredit);
                } elseif (str_starts_with($kodeStr, '1.00.11.01.01.02') || str_contains($namaLower, 'kendaraan')) {
                    $akumKendaraan += $netKredit;
                    $pushDetail('akum_kendaraan', $kodeStr, $namaAkun, $netKredit);
                } else {
                    $akumPeralatan += $netKredit;
                    $pushDetail('akum_peralatan', $kodeStr, $namaAkun, $netKredit);
                }
            } elseif (str_starts_with($kodeStr, '1.00.12.') || str_starts_with($kodeStr, '1.00.09.')) {
                $asetPajakTangguhan += $netDebet;
                $pushDetail('aset_pajak_tangguhan', $kodeStr, $namaAkun, $netDebet);
            } elseif (str_starts_with($kodeStr, '1.')) {
                if (str_contains($namaLower, 'dimuka') || str_contains($namaLower, 'di muka')) {
                    $bebanDimuka += $netDebet;
                    $pushDetail('beban_dimuka', $kodeStr, $namaAkun, $netDebet);
                } else {
                    $asetLancarLainOther += $netDebet;
                    $piutangLain += $netDebet;
                    $pushDetail('piutang_lain', $kodeStr, $namaAkun, $netDebet);
                }
            } elseif (str_starts_with($kodeStr, '2.00.00.')) {
                $hutangUsaha += $netKredit;
                $pushDetail('hutang_usaha', $kodeStr, $namaAkun, $netKredit);
            } elseif (str_starts_with($kodeStr, '2.00.01.')) {
                $hutangKonsumen += $netKredit;
                $pushDetail('hutang_konsumen', $kodeStr, $namaAkun, $netKredit);
            } elseif (str_starts_with($kodeStr, '2.00.03.')) {
                $hutangPajak += $netKredit;
                $pushDetail('hutang_pajak', $kodeStr, $namaAkun, $netKredit);
            } elseif (str_starts_with($kodeStr, '2.00.')) {
                $kewajibanLancarLain += $netKredit;
                $pushDetail('kewajiban_lancar_lain', $kodeStr, $namaAkun, $netKredit);
            } elseif (str_starts_with($kodeStr, '2.04.')) {
                $hutangAfiliasi += $netKredit;
                $pushDetail('hutang_afiliasi', $kodeStr, $namaAkun, $netKredit);
            } elseif (str_starts_with($kodeStr, '2.01.')) {
                $hutangPembiayaan += $netKredit;
                $pushDetail('hutang_pembiayaan', $kodeStr, $namaAkun, $netKredit);
            } elseif (str_starts_with($kodeStr, '2.02.')) {
                $hutangPascaKerja += $netKredit;
                $pushDetail('hutang_pasca_kerja', $kodeStr, $namaAkun, $netKredit);
            } elseif (str_starts_with($kodeStr, '2.')) {
                $hutangTidakLancarLain += $netKredit;
                $pushDetail('hutang_tidak_lancar_lain', $kodeStr, $namaAkun, $netKredit);
            } elseif (str_starts_with($kodeStr, '3.00.01')) {
                $modalSaham += $netKredit;
                $pushDetail('modal_saham', $kodeStr, $namaAkun, $netKredit);
            } elseif (str_starts_with($kodeStr, '3.00.03')) {
                // Pisah Laba Tahun Berjalan hasil tutup buku bulanan vs periode tahun sebelumnya (bila belum tutup tahun)
                $prior = $glPriorYear->get($kodeStr);
                $curr = $glCurrentYear->get($kodeStr);
                $priorVal = ($isKreditNormal && $masterAwal != 0 ? $masterAwal : ($masterAwal != 0 ? -$masterAwal : 0))
                    + (float) ($prior->total_kredit ?? 0) - (float) ($prior->total_debet ?? 0);
                $currVal = (float) ($curr->total_kredit ?? 0) - (float) ($curr->total_debet ?? 0);

                $labaPeriodeSebelumnya += $priorVal;
                $labaTahunBerjalan += $currVal;
                $pushDetail('laba_periode_sebelumnya', $kodeStr, $namaAkun . ' (Tutup Bulanan Lalu)', $priorVal);
                $pushDetail('laba_tahun_berjalan', $kodeStr, $namaAkun, $currVal);
            } elseif (str_starts_with($kodeStr, '3.')) {
                $labaDitahanMurni += $netKredit;
                $pushDetail('laba_ditahan', $kodeStr, $namaAkun, $netKredit);
            } elseif (str_starts_with($kodeStr, '4.') || str_starts_with($kodeStr, '7.')) {
                $prior = $glPriorYear->get($kodeStr);
                $curr = $glCurrentYear->get($kodeStr);
                $priorVal = ($isKreditNormal && $masterAwal != 0 ? $masterAwal : ($masterAwal != 0 ? -$masterAwal : 0))
                    + (float) ($prior->total_kredit ?? 0) - (float) ($prior->total_debet ?? 0);
                $currVal = (float) ($curr->total_kredit ?? 0) - (float) ($curr->total_debet ?? 0);

                $labaPeriodeSebelumnya += $priorVal;
                $labaTahunBerjalan += $currVal;
            } elseif (str_starts_with($kodeStr, '5.') || str_starts_with($kodeStr, '6.') || str_starts_with($kodeStr, '8.') || str_starts_with($kodeStr, '9') || $kodeStr === '99') {
                $prior = $glPriorYear->get($kodeStr);
                $curr = $glCurrentYear->get($kodeStr);
                $priorDeb = (!$isKreditNormal && $masterAwal != 0 ? $masterAwal : ($masterAwal != 0 ? -$masterAwal : 0))
                    + (float) ($prior->total_debet ?? 0) - (float) ($prior->total_kredit ?? 0);
                $currDeb = (float) ($curr->total_debet ?? 0) - (float) ($curr->total_kredit ?? 0);

                $labaPeriodeSebelumnya -= $priorDeb;
                $labaTahunBerjalan -= $currDeb;
            }
        }

        // Agregasi kompatibel Arus Kas, Ekuitas & Uji Neraca
        $kasOperasional = $kas + $bank;
        $piutangUsahaBersih = $piutangSirkulasi + $piutangIklan - $penyisihanPiutang + $piutangIklanOnline;
        $asetLancarLain = $piutangLain + $bebanDimuka + $pajakDibayarDimuka;
        $totalAsetLancar = $kas + $bank + $piutangUsahaBersih + $asetLancarLain;

        $hargaPerolehanAset = $tanahBangunan + $kendaraan + $peralatanKantor + $kendaraanLeasing;
        $akumulasiPenyusutan = $akumKendaraan + $akumKendaraanLeasing + $akumPeralatan;
        $nilaiBukuAset = $hargaPerolehanAset - $akumulasiPenyusutan;
        $totalAsetTidakLancar = $nilaiBukuAset + $asetPajakTangguhan;
        $totalAset = $totalAsetLancar + $totalAsetTidakLancar;

        $totalKewajibanLancar = $hutangUsaha + $hutangKonsumen + $hutangPajak + $kewajibanLancarLain;
        $totalKewajibanTidakLancar = $hutangAfiliasi + $hutangPembiayaan + $hutangPascaKerja + $hutangTidakLancarLain;
        $totalKewajiban = $totalKewajibanLancar + $totalKewajibanTidakLancar;
        $utangUsaha = $hutangUsaha + $hutangKonsumen + $kewajibanLancarLain + $totalKewajibanTidakLancar;
        $utangPajak = $hutangPajak;

        $labaDitahan = $labaDitahanMurni + $labaPeriodeSebelumnya + $labaTahunBerjalan;
        $totalEkuitas = $modalSaham + $labaDitahan;
        $selisihNeraca = $totalAset - ($totalKewajiban + $totalEkuitas);
        $isSeimbang = abs($selisihNeraca) < 1.0;

        $unpostedSummary = $this->accountingService->getUnpostedSubledgerSummary($periode);

        return view('pages.accounting.laporan.neraca', compact(
            'periode',
            'tahunLaporan',
            'bulanLaporanLabel',
            'kas',
            'bank',
            'kasOperasional',
            'piutangSirkulasi',
            'piutangIklan',
            'penyisihanPiutang',
            'piutangIklanOnline',
            'piutangUsahaBersih',
            'piutangLain',
            'bebanDimuka',
            'pajakDibayarDimuka',
            'asetLancarLain',
            'totalAsetLancar',
            'tanahBangunan',
            'kendaraan',
            'peralatanKantor',
            'kendaraanLeasing',
            'hargaPerolehanAset',
            'akumKendaraan',
            'akumKendaraanLeasing',
            'akumPeralatan',
            'akumulasiPenyusutan',
            'nilaiBukuAset',
            'asetPajakTangguhan',
            'totalAsetTidakLancar',
            'totalAset',
            'hutangUsaha',
            'hutangKonsumen',
            'hutangPajak',
            'kewajibanLancarLain',
            'totalKewajibanLancar',
            'hutangAfiliasi',
            'hutangPembiayaan',
            'hutangPascaKerja',
            'hutangTidakLancarLain',
            'totalKewajibanTidakLancar',
            'utangUsaha',
            'utangPajak',
            'totalKewajiban',
            'modalSaham',
            'labaDitahanMurni',
            'labaPeriodeSebelumnya',
            'labaTahunBerjalan',
            'labaDitahan',
            'totalEkuitas',
            'selisihNeraca',
            'isSeimbang',
            'unpostedSummary',
            'lineDetails'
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
                $q->whereNull('referensi')
                  ->orWhere(fn ($x) => $x->where('referensi', 'not like', 'CLOSE-%')->where('referensi', 'not like', 'REV-CLOSE-%'));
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
                if (str_starts_with($cpKode, '3.') || str_starts_with($cpKode, '2.04.') || str_starts_with($cpKode, '2.01.')) {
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

        $priorGlRows = JurnalUmumDetail::whereHas('jurnal', function ($q) use ($startDate) {
                $q->where('status', 'posted')
                    ->whereDate('tanggal', '<', $startDate)
                    ->where(function ($r) {
                        $r->whereNull('referensi')
                          ->orWhere(fn ($x) => $x->where('referensi', 'not like', 'CLOSE-%')->where('referensi', 'not like', 'REV-CLOSE-%'));
                    });
            })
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
                $q->where(fn ($r) => $r->where('kode_perkiraan', 'like', '4.%')->where('kode_perkiraan', 'not like', '4.00.05%'))
                  ->orWhere('kode_perkiraan', 'like', '7.%');
            })->sum('saldo_awal')
            - (float) AkunPerkiraan::where(function ($q) {
                $q->where('kode_perkiraan', 'like', '4.00.05%')
                  ->orWhere('kode_perkiraan', 'like', '5.%')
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
                        $r->whereNull('referensi')
                          ->orWhere(fn ($x) => $x->where('referensi', 'not like', 'CLOSE-%')->where('referensi', 'not like', 'REV-CLOSE-%'));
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
        $bidang = trim((string) $request->input('bidang', 'all'));
        $startDate = Carbon::parse($periode . '-01')->startOfMonth()->toDateString();
        $endDate = Carbon::parse($periode . '-01')->endOfMonth()->toDateString();

        $daftarBidang = AkunPerkiraan::getDistinctBidang();
        $bidangNames = $daftarBidang->pluck('nama_bidang', 'kode_bidang')->all();
        $coaBidangMap = AkunPerkiraan::pluck('kode_bidang', 'kode_perkiraan')->all();

        $allBkk = $this->accountingService->kasKeluarBebanAktif()
            ->whereDate('tanggal_keluar', '>=', $startDate)
            ->whereDate('tanggal_keluar', '<=', $endDate)
            ->latest('id')
            ->get()
            ->map(function ($b) use ($coaBidangMap, $bidangNames) {
                $kodeBidang = $b->kode_bidang ?: ($coaBidangMap[$b->kode_perkiraan ?? ''] ?? null);
                $b->resolved_kode_bidang = $kodeBidang;
                $b->resolved_nama_bidang = $kodeBidang ? ($bidangNames[$kodeBidang] ?? ('Bidang ' . $kodeBidang)) : '-';
                return $b;
            });

        $daftarBeban = ($bidang !== 'all' && $bidang !== '')
            ? $allBkk->filter(fn ($b) => (string) ($b->resolved_kode_bidang ?? '') === $bidang)->values()
            : $allBkk;

        $totalBeban = (float) $daftarBeban->sum(fn ($b) => (float) ($b->nominal_keluar ?: $b->jumlah_keluar ?: 0));

        $glBebanSummary = JurnalUmumDetail::whereHas('jurnal', function ($q) use ($startDate, $endDate) {
                $q->where('status', 'posted')
                    ->whereDate('tanggal', '>=', $startDate)
                    ->whereDate('tanggal', '<=', $endDate)
                    ->where(function ($r) {
                        $r->whereNull('referensi')
                          ->orWhere(fn ($x) => $x->where('referensi', 'not like', 'CLOSE-%')->where('referensi', 'not like', 'REV-CLOSE-%'));
                    });
            })
            ->where(function ($q) {
                $q->where('kode_perkiraan', 'like', '5.%')
                  ->orWhere('kode_perkiraan', 'like', '6.%')
                  ->orWhere('kode_perkiraan', 'like', '8.%')
                  ->orWhere('kode_perkiraan', 'like', '9%');
            })
            ->when($bidang !== 'all' && $bidang !== '', fn ($q) => $q->where('kode_bidang', $bidang))
            ->selectRaw('kode_perkiraan, kode_bidang, MAX(nama_perkiraan) as nama_perkiraan, COALESCE(SUM(debet) - SUM(kredit), 0) as total_gl')
            ->groupBy('kode_perkiraan', 'kode_bidang')
            ->orderByDesc('total_gl')
            ->get()
            ->map(function ($row) use ($bidangNames) {
                $row->nama_bidang = $row->kode_bidang ? ($bidangNames[$row->kode_bidang] ?? ('Bidang ' . $row->kode_bidang)) : '-';
                return $row;
            });

        $totalBebanGl = (float) $glBebanSummary->sum('total_gl');

        return view('pages.accounting.laporan.rincian_beban', compact(
            'periode',
            'bidang',
            'daftarBidang',
            'daftarBeban',
            'totalBeban',
            'glBebanSummary',
            'totalBebanGl'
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
