<?php

namespace App\Http\Controllers\Sirkulasi;

use App\Http\Controllers\Controller;
use App\Models\KasMasuk;
use App\Services\KalenderNasionalService;
use App\Services\SirkulasiDataService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __construct(protected SirkulasiDataService $sirkulasi)
    {
    }

    /**
     * Dashboard Operasional & Finansial Divisi Sirkulasi (Filter Periode Lengkap).
     */
    public function index(Request $request)
    {
        $range = $request->input('range', 'month');
        $now = Carbon::now();
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();
        $todayStr = $today->toDateString();

        switch ($range) {
            case 'today':
                $startDate = $todayStr;
                $endDate = $todayStr;
                $rangeTitle = 'Hari Ini';
                $rangeSub = $now->translatedFormat('d M Y');
                break;
            case '7days':
            case 'week':
                $range = '7days';
                $startDate = $now->copy()->subDays(6)->toDateString();
                $endDate = $todayStr;
                $rangeTitle = '7 Hari Terakhir';
                $rangeSub = Carbon::parse($startDate)->translatedFormat('d M') . ' - ' . $now->translatedFormat('d M Y');
                break;
            case '30days':
                $startDate = $now->copy()->subDays(29)->toDateString();
                $endDate = $todayStr;
                $rangeTitle = '30 Hari Terakhir';
                $rangeSub = Carbon::parse($startDate)->translatedFormat('d M') . ' - ' . $now->translatedFormat('d M Y');
                break;
            case 'last_month':
                $subMonth = $now->copy()->subMonth();
                $startDate = $subMonth->copy()->startOfMonth()->toDateString();
                $endDate = $subMonth->copy()->endOfMonth()->toDateString();
                $rangeTitle = 'Bulan Lalu';
                $rangeSub = $subMonth->translatedFormat('F Y');
                break;
            case 'year':
                $startDate = $now->copy()->startOfYear()->toDateString();
                $endDate = $now->copy()->endOfYear()->toDateString();
                $rangeTitle = 'Tahun Ini';
                $rangeSub = $now->translatedFormat('Y');
                break;
            case 'custom':
                $startDate = $request->input('dari', $now->copy()->startOfMonth()->toDateString());
                $endDate = $request->input('sampai', $todayStr);
                if (Carbon::parse($startDate)->gt(Carbon::parse($endDate))) {
                    [$startDate, $endDate] = [$endDate, $startDate];
                }
                $rangeTitle = 'Pilih Tanggal';
                $rangeSub = Carbon::parse($startDate)->translatedFormat('d M') . ' - ' . Carbon::parse($endDate)->translatedFormat('d M Y');
                break;
            case 'month':
            default:
                $range = 'month';
                $startDate = $now->copy()->startOfMonth()->toDateString();
                $endDate = $now->copy()->endOfMonth()->toDateString();
                $rangeTitle = 'Bulan Ini';
                $rangeSub = $now->translatedFormat('F Y');
                break;
        }

        $dari = $startDate;
        $sampai = $endDate;
        $daysInRange = max(1, Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) + 1);

        $daftarAgen = $this->sirkulasi->getDaftarAgen();
        $aktifAgens = $daftarAgen->where('status', 'aktif');
        $totalAgen = $daftarAgen->count();
        $totalAgenAktif = $aktifAgens->count();
        $totalAgenNonAktif = $daftarAgen->where('status', 'non-aktif')->count();

        $wilayahList = $this->sirkulasi->getDaftarWilayah();
        $jurusanList = $this->sirkulasi->getDaftarJurusan();
        $totalWilayah = $wilayahList->count();
        $totalJurusan = $jurusanList->count();

        $totalPiutang = (int) $daftarAgen->sum('saldo_piutang');
        $jumlahAgenPiutang = (int) $daftarAgen->where('saldo_piutang', '>', 0)->count();

        $agenBesar = $aktifAgens->where('kategori', '11');
        $subAgen = $aktifAgens->where('kategori', '99');

        $cfg = $this->sirkulasi->getConfig();
        $hargaLangganan = (int) ($cfg['harga_langganan'] ?? 3000);
        $hargaEceran = (int) ($cfg['harga_eceran'] ?? 3000);

        $dailyStatsForAgens = static function (Collection $agens, array $jatahMap) use ($hargaLangganan, $hargaEceran): array {
            $kirim = 0;
            $omset = 0;
            $langganan = 0;
            $konsinyasi = 0;
            $gratis = 0;

            foreach ($agens as $ag) {
                $custom = $jatahMap[$ag->id] ?? null;
                if ($custom) {
                    $l = (int) ($custom['langganan'] ?? 0);
                    $k = (int) ($custom['konsinyasi'] ?? 0);
                    $g = (int) ($custom['gratis'] ?? 0) + (int) ($custom['pengenalan'] ?? 0);
                    $jatahHari = $l + $k + $g;
                } else {
                    $jatahHari = 0;
                    $l = 0;
                    $k = 0;
                    $g = 0;
                }

                $kirim += $jatahHari;
                $omset += ($l * $hargaLangganan) + ($k * $hargaEceran);
                $langganan += $l;
                $konsinyasi += $k;
                $gratis += $g;
            }

            return [
                'kirim'      => $kirim,
                'retur'      => 0,
                'nett'       => $kirim,
                'omset'      => $omset,
                'langganan'  => $langganan,
                'konsinyasi' => $konsinyasi,
                'gratis'     => $gratis,
            ];
        };

        $todayMap = SirkulasiDataService::getJatahHarianMap($todayStr);
        $todayStatsBesar = $dailyStatsForAgens($agenBesar, $todayMap);
        $todayStatsSub = $dailyStatsForAgens($subAgen, $todayMap);
        $baseHarianBesar = $todayStatsBesar;
        $baseHarianSub = $todayStatsSub;

        $oplahHarian = $todayStatsBesar['kirim'] + $todayStatsSub['kirim'];
        $totalReturHarian = 0;
        $penjualanHariIni = $todayStatsBesar['omset'] + $todayStatsSub['omset'];
        $efektivitasDistribusi = 100.0;

        $totalKirimPeriode = 0;
        $totalRetur = 0;
        $totalTerjualPeriode = 0;
        $omsetBesar = 0;
        $omsetSub = 0;
        $eksBesarPeriode = 0;
        $eksSubPeriode = 0;
        $porsiLangganan = 0;
        $porsiKonsinyasi = 0;
        $porsiGratis = 0;
        $dayMapCache = [$todayStr => $todayMap];

        $cursor = Carbon::parse($startDate);
        $endCursor = Carbon::parse($endDate);
        while ($cursor->lte($endCursor)) {
            $dStr = $cursor->toDateString();
            if (!isset($dayMapCache[$dStr])) {
                $dayMapCache[$dStr] = SirkulasiDataService::getJatahHarianMap($dStr);
            }
            $dayMap = $dayMapCache[$dStr];
            $stBesar = $dailyStatsForAgens($agenBesar, $dayMap);
            $stSub = $dailyStatsForAgens($subAgen, $dayMap);

            $omsetBesar += $stBesar['omset'];
            $omsetSub += $stSub['omset'];
            $eksBesarPeriode += $stBesar['kirim'];
            $eksSubPeriode += $stSub['kirim'];
            $totalKirimPeriode += $stBesar['kirim'] + $stSub['kirim'];
            $totalTerjualPeriode += $stBesar['nett'] + $stSub['nett'];
            $porsiLangganan += $stBesar['langganan'] + $stSub['langganan'];
            $porsiKonsinyasi += $stBesar['konsinyasi'] + $stSub['konsinyasi'];
            $porsiGratis += $stBesar['gratis'] + $stSub['gratis'];

            $cursor->addDay();
        }

        $wilayahNonKomersil = $wilayahList->whereIn('kode', ['09', '10']);
        $eksNonKomersilHarian = $todayStatsBesar['gratis'] + $todayStatsSub['gratis'];
        $eksNonKomersilPeriode = $porsiGratis;

        $totalOmset = $omsetBesar + $omsetSub;

        $totalBayarKasir = 0;
        $jumlahSetoranKasir = 0;
        if (Schema::hasTable('kas_masuks')) {
            $kasSirkulasiQ = KasMasuk::where('tipe_transaksi', 'sirkulasi')
                ->whereBetween('tgl_transaksi', [$startDate, $endDate]);
            $totalBayarKasir = (int) (clone $kasSirkulasiQ)->sum('jumlah_dibayar');
            $jumlahSetoranKasir = (int) (clone $kasSirkulasiQ)->count();
        }

        $piutangBesar = (int) $agenBesar->sum('saldo_piutang');
        $piutangSub = (int) $subAgen->sum('saldo_piutang');
        $pctBesar = $totalOmset > 0 ? round(($omsetBesar / $totalOmset) * 100) : 0;
        $pctSub = $totalOmset > 0 ? round(($omsetSub / $totalOmset) * 100) : 0;
        $totalEksSemua = max(1, $totalKirimPeriode + $eksNonKomersilPeriode);
        $pctNonKomersil = round(($eksNonKomersilPeriode / $totalEksSemua) * 100);

        $channels = [
            'besar' => [
                'nama'      => '11 - Agen Besar',
                'count'     => $agenBesar->count(),
                'unit'      => 'Agen',
                'percent'   => $pctBesar,
                'omzet'     => $omsetBesar,
                'kirim_eks' => $eksBesarPeriode,
                'piutang'   => $piutangBesar,
                'info_ops'  => 'Tarif standar: Rp ' . number_format($hargaLangganan, 0, ',', '.') . ' / eks &bull; Harian: ' . number_format($baseHarianBesar['kirim'], 0, ',', '.') . ' eks',
                'route_new' => 'sirkulasi.jatah.edit',
                'route_tx'  => route('sirkulasi.tabel.agen', ['kategori' => '11']),
            ],
            'sub' => [
                'nama'      => '99 - Sub Agen & Kios',
                'count'     => $subAgen->count(),
                'unit'      => 'Mitra',
                'percent'   => $pctSub,
                'omzet'     => $omsetSub,
                'kirim_eks' => $eksSubPeriode,
                'piutang'   => $piutangSub,
                'info_ops'  => 'Tarif konsinyasi: Rp ' . number_format($hargaEceran, 0, ',', '.') . ' / eks &bull; Harian: ' . number_format($baseHarianSub['kirim'], 0, ',', '.') . ' eks',
                'route_new' => 'sirkulasi.jatah.edit',
                'route_tx'  => route('sirkulasi.tabel.agen', ['kategori' => '99']),
            ],
            'khusus' => [
                'nama'      => 'Gratis & Perkenalan',
                'count'     => $wilayahNonKomersil->sum('total_agen'),
                'unit'      => 'Titik',
                'percent'   => $pctNonKomersil,
                'omzet'     => 0,
                'kirim_eks' => $eksNonKomersilPeriode,
                'piutang'   => 0,
                'info_ops'  => 'Bukti iklan, redaksi &amp; perkenalan &bull; Harian: ' . number_format($eksNonKomersilHarian, 0, ',', '.') . ' eks',
                'route_new' => 'sirkulasi.cetak.pemasaran',
                'route_tx'  => route('sirkulasi.tabel.wilayah'),
            ],
        ];

        $isTodayClosed = $this->sirkulasi->isTanggalJatahLocked($todayStr);

        $dailyLabels = [];
        $dailyBesar = [];
        $dailySub = [];

        if ($range === 'year' || $daysInRange > 31) {
            $curMonth = Carbon::parse($startDate)->startOfMonth();
            $endMonth = Carbon::parse($endDate)->endOfMonth();

            while ($curMonth->lte($endMonth)) {
                $dailyLabels[] = $curMonth->translatedFormat('M Y');
                $mStart = $curMonth->copy()->startOfMonth();
                $mEnd = $curMonth->copy()->endOfMonth();
                $mOmsetBesar = 0;
                $mOmsetSub = 0;

                $mCur = $mStart->copy();
                while ($mCur->lte($mEnd)) {
                    $d = $mCur->toDateString();
                    $cMap = $dayMapCache[$d] ?? SirkulasiDataService::getJatahHarianMap($d);
                    $stB = $dailyStatsForAgens($agenBesar, $cMap);
                    $stS = $dailyStatsForAgens($subAgen, $cMap);
                    $mOmsetBesar += $stB['omset'];
                    $mOmsetSub += $stS['omset'];
                    $mCur->addDay();
                }

                $dailyBesar[] = $mOmsetBesar;
                $dailySub[] = $mOmsetSub;
                $curMonth->addMonth();
            }
        } elseif ($range === 'today' || $daysInRange === 1) {
            $dailyLabels = [$now->translatedFormat('d M Y')];
            $dailyBesar[] = $todayStatsBesar['omset'];
            $dailySub[] = $todayStatsSub['omset'];
        } else {
            $curDay = Carbon::parse($startDate);
            $endDay = Carbon::parse($endDate);

            while ($curDay->lte($endDay)) {
                $d = $curDay->toDateString();
                $dailyLabels[] = $curDay->translatedFormat('d M');
                $cMap = $dayMapCache[$d] ?? SirkulasiDataService::getJatahHarianMap($d);
                $stB = $dailyStatsForAgens($agenBesar, $cMap);
                $stS = $dailyStatsForAgens($subAgen, $cMap);
                $dailyBesar[] = $stB['omset'];
                $dailySub[] = $stS['omset'];
                $curDay->addDay();
            }
        }

        $chartTitle = 'Grafik Tren Penjualan Koran (' . $rangeTitle . ')';
        $chartSub = 'Nilai estimasi penjualan Agen Besar (11) dan Sub Agen (99) periode ' . strtolower($rangeTitle) . ' (' . $rangeSub . ')';

        $wilayahLeaderboard = $wilayahList->map(function ($w) use ($aktifAgens, $dayMapCache, $hargaLangganan, $hargaEceran, $daysInRange) {
            $agIds = $aktifAgens->where('wilayah_kode', $w->kode)->pluck('id')->all();
            $oplahPeriode = 0;
            $estimasiOmset = 0;
            foreach ($dayMapCache as $dMap) {
                foreach ($agIds as $aid) {
                    $row = $dMap[$aid] ?? null;
                    if (!is_array($row)) {
                        continue;
                    }
                    $l = (int) ($row['langganan'] ?? 0);
                    $k = (int) ($row['konsinyasi'] ?? 0);
                    $p = (int) ($row['pengenalan'] ?? 0);
                    $g = (int) ($row['gratis'] ?? 0);
                    $oplahPeriode += ($l + $k + $p + $g);
                    $estimasiOmset += ($l * $hargaLangganan) + ($k * $hargaEceran);
                }
            }

            return (object) [
                'kode'           => $w->kode,
                'nama'           => $w->nama,
                'tipe'           => $w->tipe,
                'total_agen'     => (int) $w->total_agen,
                'alokasi_harian' => (int) round($oplahPeriode / max(1, $daysInRange)),
                'oplah_periode'  => $oplahPeriode,
                'estimasi_omset' => $estimasiOmset,
            ];
        })->sortByDesc('oplah_periode')->take(6)->values();

        $totalJatahMix = max(1, $porsiLangganan + $porsiKonsinyasi + $porsiGratis);
        $komposisiDistribusi = [
            'langganan'  => ['eks' => $porsiLangganan, 'pct' => round(($porsiLangganan / $totalJatahMix) * 100)],
            'konsinyasi' => ['eks' => $porsiKonsinyasi, 'pct' => round(($porsiKonsinyasi / $totalJatahMix) * 100)],
            'gratis'     => ['eks' => $porsiGratis, 'pct' => round(($porsiGratis / $totalJatahMix) * 100)],
        ];

        $bulanKey = Carbon::parse($endDate)->format('Y-m');
        $periodStart = Carbon::parse($startDate)->toDateString();
        $periodEnd = Carbon::parse($endDate)->toDateString();

        $jatahAgg = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('sirkulasi_jatah_harians')) {
            $jatahRows = \App\Models\SirkulasiJatahHarian::whereBetween('tanggal', [$periodStart, $periodEnd])
                ->selectRaw('agen_id, SUM(langganan) as langganan, SUM(konsinyasi) as konsinyasi, SUM(pengenalan) as pengenalan, SUM(gratis) as gratis')
                ->groupBy('agen_id')
                ->get();
            foreach ($jatahRows as $jr) {
                $jatahAgg[(int) $jr->agen_id] = [
                    'langganan'  => (int) $jr->langganan,
                    'konsinyasi' => (int) $jr->konsinyasi,
                    'pengenalan' => (int) $jr->pengenalan,
                    'gratis'     => (int) $jr->gratis,
                ];
            }
        }

        $recentFaktur = $aktifAgens->map(function ($agen) use ($jatahAgg) {
            $agg = $jatahAgg[$agen->id] ?? ['langganan' => 0, 'konsinyasi' => 0, 'pengenalan' => 0, 'gratis' => 0];
            $kirim = $agg['langganan'] + $agg['konsinyasi'] + $agg['pengenalan'] + $agg['gratis'];

            return (object) [
                'id'           => $agen->id,
                'kode_agen'    => $agen->kode_agen,
                'nama_agen'    => $agen->nama_agen,
                'kategori'     => $agen->kategori,
                'wilayah_nama' => $agen->wilayah_nama,
                'jurusan_kode' => $agen->jurusan_kode,
                'jurusan_nama' => $agen->jurusan_nama,
                'langganan'    => $agg['langganan'],
                'konsinyasi'   => $agg['konsinyasi'],
                'pengenalan'   => $agg['pengenalan'],
                'gratis'       => $agg['gratis'],
                'kirim'        => $kirim,
            ];
        })->sortByDesc('kirim')->take(8)->values();

        $kalenderService = app(KalenderNasionalService::class);
        $kalenderAwal = $kalenderService->getKalenderBulan((int) date('Y'), (int) date('n'));

        return view('pages.sirkulasi.dashboard', compact(
            'range',
            'rangeTitle',
            'rangeSub',
            'dari',
            'sampai',
            'daysInRange',
            'today',
            'tomorrow',
            'oplahHarian',
            'totalKirimPeriode',
            'totalTerjualPeriode',
            'totalReturHarian',
            'totalRetur',
            'efektivitasDistribusi',
            'totalOmset',
            'penjualanHariIni',
            'totalBayarKasir',
            'jumlahSetoranKasir',
            'totalPiutang',
            'jumlahAgenPiutang',
            'totalAgen',
            'totalAgenAktif',
            'totalAgenNonAktif',
            'totalWilayah',
            'totalJurusan',
            'isTodayClosed',
            'channels',
            'dailyLabels',
            'dailyBesar',
            'dailySub',
            'chartTitle',
            'chartSub',
            'wilayahLeaderboard',
            'komposisiDistribusi',
            'recentFaktur',
            'kalenderAwal'
        ));
    }
}
