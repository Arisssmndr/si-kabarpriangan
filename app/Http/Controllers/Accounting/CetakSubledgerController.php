<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Agen;
use App\Models\KoreksiPiutang;
use App\Models\PembayaranIklan;
use App\Models\StokOpnameFaktur;
use App\Models\TransaksiKoran;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CetakSubledgerController extends Controller
{
    public function __construct(protected AccountingService $accountingService)
    {
    }

    public function cetakIklan(Request $request)
    {
        $tab = $request->input('tab', 'penjualan');
        $periodeType = $request->input('periode_type', 'bulanan');
        $statusCutoff = $request->input('status_cutoff', 'cutoff');
        $onlyCutoff = ($statusCutoff !== 'all');

        if ($request->has('tgl_mulai') && $request->has('tgl_selesai')) {
            $tglMulai = $request->input('tgl_mulai');
            $tglSelesai = $request->input('tgl_selesai');
        } else {
            if ($periodeType === 'harian') {
                $tglMulai = Carbon::today()->toDateString();
                $tglSelesai = Carbon::today()->toDateString();
            } elseif ($periodeType === 'tahunan') {
                $tglMulai = Carbon::today()->startOfYear()->toDateString();
                $tglSelesai = Carbon::today()->endOfYear()->toDateString();
            } else {
                $tglMulai = Carbon::today()->startOfMonth()->toDateString();
                $tglSelesai = Carbon::today()->toDateString();
            }
        }

        $data = collect();
        $totalNominal = 0;
        $rekapAsalBulan = [];
        $extraSummary = [];
        $kodeUmIklan = $this->accountingService->getMappedAccount('uang_muka_iklan')['kode'];
        $kodePiutangIklan = $this->accountingService->getMappedAccount('piutang_iklan')['kode'];

        if ($tab === 'penjualan') {
            $data = $this->fetchNormalizedIklanTransaksi(
                $onlyCutoff,
                $kodeUmIklan,
                $kodePiutangIklan,
                [$tglMulai, $tglSelesai],
                false
            );
            $totalNominal = $data->sum('totaltagihan_transaksikoran');
        } elseif ($tab === 'pembayaran') {
            $data = $this->accountingService->kasMasukAktif()
                ->with('transaksiKoran')
                ->when($onlyCutoff, fn ($q) => $q->where('is_pulled_accounting', true))
                ->where(function ($q) {
                    $q->where('kode_bagian', '01')
                      ->orWhere('tipe_transaksi', 'iklan');
                })
                ->whereRaw('DATE(COALESCE(tgl_transaksi, tanggal_terima)) BETWEEN ? AND ?', [$tglMulai, $tglSelesai])
                ->latest('id')
                ->get()
                ->map(function ($km) {
                    $nom = (float) ($km->jumlah_dibayar ?? $km->jumlah_diterima ?? 0);
                    $km->nokwitansi = $km->no_kuitansi ?: $km->no_bkm ?: ('KI-' . $km->id);
                    $km->tanggal_bayar = $km->tgl_transaksi ?? $km->tanggal_terima;
                    $km->nofaktur = $km->no_faktur_ref ?: ($km->transaksiKoran?->nofakturkoran ?? '-');
                    $km->nama_penyetor = $km->terima_dari ?: $km->nama_pembayar ?: '-';
                    $km->nominal_bayar = $nom;
                    $km->potongan_pph23 = (float) ($km->potongan_pph23 ?? 0);
                    $km->tanggal_faktur_asal_display = $km->transaksiKoran?->tanggal_muatkoran ?? $km->transaksiKoran?->tanggal_transaksikoran ?? null;
                    return $km;
                });
            $totalNominal = $data->sum('nominal_bayar');

            foreach ($data as $p) {
                if (!empty($p->bulan_faktur_asal) && !empty($p->tahun_faktur_asal)) {
                    $mKey = sprintf('%04d-%02d', (int) $p->tahun_faktur_asal, (int) $p->bulan_faktur_asal);
                    $mLabel = Carbon::parse($mKey . '-01')->translatedFormat('F Y');
                } else {
                    $tglFaktur = $p->tanggal_faktur_asal_display ?? $p->tanggal_bayar;
                    $mKey = $tglFaktur ? Carbon::parse($tglFaktur)->format('Y-m') : date('Y-m');
                    $mLabel = $tglFaktur ? Carbon::parse($tglFaktur)->translatedFormat('F Y') : date('F Y');
                }
                if (!isset($rekapAsalBulan[$mKey])) {
                    $rekapAsalBulan[$mKey] = [
                        'periode_key' => $mKey,
                        'label'       => strtoupper($mLabel),
                        'total'       => 0,
                        'count'       => 0,
                    ];
                }
                $rekapAsalBulan[$mKey]['total'] += (float) $p->nominal_bayar;
                $rekapAsalBulan[$mKey]['count']++;
            }
            ksort($rekapAsalBulan);
        } elseif ($tab === 'piutang') {
            $data = $this->fetchNormalizedIklanTransaksi(
                $onlyCutoff,
                $kodeUmIklan,
                $kodePiutangIklan,
                null,
                true,
                null,
                true
            );
            $totalNominal = $data->sum('piutang_transaksikoran');
        } elseif ($tab === 'saldo_piutang') {
            $data = $this->fetchNormalizedIklanTransaksi(
                $onlyCutoff,
                $kodeUmIklan,
                $kodePiutangIklan,
                null,
                false,
                [$tglMulai, $tglSelesai]
            );
            $totalNominal = $data->sum('piutang_transaksikoran');
        } elseif ($tab === 'piutang_ae') {
            $koranAe = TransaksiKoran::when($onlyCutoff, fn ($q) => $q->where('is_pulled_akuntansi', true))
                ->where(fn ($q) => $q->whereNull('status_order')->orWhere('status_order', '!=', 'Batal'))
                ->where('piutang_transaksikoran', '>', 0)
                ->get()
                ->map(fn ($r) => (object) [
                    'sales'   => $r->sales_iklankoran ?: 'Tanpa AE / Kantor Pusat',
                    'tagihan' => (float) $r->totaltagihan_transaksikoran,
                    'bayar'   => (float) $r->jumlahbayar_transaksikoran,
                    'piutang' => (float) $r->piutang_transaksikoran,
                ]);
            $onlineAe = \App\Models\TransaksiOnline::when($onlyCutoff, fn ($q) => $q->where('is_pulled_akuntansi', true))
                ->where(fn ($q) => $q->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))
                ->where('piutang_transaksionline', '>', 0)
                ->get()
                ->map(fn ($r) => (object) [
                    'sales'   => $r->sales_iklanonline ?: 'Tanpa AE / Kantor Pusat',
                    'tagihan' => (float) $r->totaltagihan_transaksionline,
                    'bayar'   => (float) $r->jumlahbayar_transaksionline,
                    'piutang' => (float) $r->piutang_transaksionline,
                ]);
            $tvAe = \App\Models\TransaksiPriangan::when($onlyCutoff, fn ($q) => $q->where('is_pulled_akuntansi', true))
                ->where(fn ($q) => $q->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))
                ->where('piutang_transaksipriangan', '>', 0)
                ->get()
                ->map(fn ($r) => (object) [
                    'sales'   => $r->sales_iklanpriangan ?: 'Tanpa AE / Kantor Pusat',
                    'tagihan' => (float) $r->totaltagihan_transaksipriangan,
                    'bayar'   => (float) $r->jumlahbayar_transaksipriangan,
                    'piutang' => (float) $r->piutang_transaksipriangan,
                ]);
            $grouped = $koranAe->concat($onlineAe)->concat($tvAe)->groupBy('sales');

            $data = collect();
            foreach ($grouped as $aeNama => $items) {
                $data->push((object) [
                    'nama_ae'       => $aeNama,
                    'jumlah_faktur' => $items->count(),
                    'total_tagihan' => $items->sum('tagihan'),
                    'total_bayar'   => $items->sum('bayar'),
                    'sisa_piutang'  => $items->sum('piutang'),
                ]);
            }
            $data = $data->sortByDesc('sisa_piutang')->values();
            $totalNominal = $data->sum('sisa_piutang');
        } elseif ($tab === 'insentif_ae') {
            $data = TransaksiKoran::when($onlyCutoff, fn ($q) => $q->where('is_pulled_akuntansi', true))
                ->where(fn ($q) => $q->whereNull('status_order')->orWhere('status_order', '!=', 'Batal'))
                ->where('insentif_transaksikoran', '>', 0)
                ->whereRaw('DATE(COALESCE(tanggal_muatkoran, tanggal_transaksikoran)) BETWEEN ? AND ?', [$tglMulai, $tglSelesai])
                ->latest('id')
                ->get()
                ->map(function ($item) {
                    $item->tanggal_transaksikoran = $item->tanggal_muatkoran ?: $item->tanggal_transaksikoran;
                    return $item;
                });
            $totalNominal = $data->sum('insentif_transaksikoran');
        } elseif ($tab === 'space_iklan') {
            $data = TransaksiKoran::when($onlyCutoff, fn ($q) => $q->where('is_pulled_akuntansi', true))
                ->where(fn ($q) => $q->whereNull('status_order')->orWhere('status_order', '!=', 'Batal'))
                ->whereRaw('DATE(COALESCE(tanggal_muatkoran, tanggal_transaksikoran)) BETWEEN ? AND ?', [$tglMulai, $tglSelesai])
                ->latest('id')
                ->get()
                ->map(function ($item) {
                    $item->tanggal_transaksikoran = $item->tanggal_muatkoran ?: $item->tanggal_transaksikoran;
                    return $item;
                });

            $totalNominal = $data->sum('totaltagihan_transaksikoran');
            $totalMmk = $data->sum(fn ($item) => ($item->lebar_kolom ?? 1) * ($item->tinggi_mm ?? 1) * ($item->total_muatkoran ?? 1));
            $extraSummary['total_mmk'] = $totalMmk;
            $extraSummary['total_muat'] = $data->sum('total_muatkoran');
        } elseif ($tab === 'stock_opname') {
            $data = StokOpnameFaktur::whereBetween('tanggal_opname', [$tglMulai, $tglSelesai])
                ->latest('tanggal_opname')
                ->get();
            if ($data->isEmpty()) {
                $opnameBase = TransaksiKoran::when($onlyCutoff, fn ($q) => $q->where('is_pulled_akuntansi', true));
                $extraSummary['total_terbit'] = (clone $opnameBase)->count();
                $extraSummary['total_lunas'] = (clone $opnameBase)->where('piutang_transaksikoran', 0)->count();
                $extraSummary['total_batal'] = TransaksiKoran::whereNotNull('alasan_batal')->count();
            }
            $totalNominal = $data->sum('jumlah_terpakai');
        } elseif ($tab === 'koreksi') {
            $data = KoreksiPiutang::where('jenis', 'iklan')
                ->whereBetween('tanggal_koreksi', [$tglMulai, $tglSelesai])
                ->latest('id')
                ->get();
            $totalNominal = $data->sum('jumlah_koreksi');
        }

        return view('pages.accounting.cetak.iklan', compact(
            'tab',
            'periodeType',
            'statusCutoff',
            'tglMulai',
            'tglSelesai',
            'data',
            'totalNominal',
            'rekapAsalBulan',
            'extraSummary'
        ));
    }

    /**
     * Ambil dan normalkan daftar transaksi iklan multi-kanal (Koran, Online, TV) berdasarkan tanggal muat & status cut-off.
     */
    protected function fetchNormalizedIklanTransaksi(
        bool $onlyCutoff,
        string $kodeUmIklan,
        string $kodePiutangIklan,
        ?array $muatDateRange = null,
        bool $onlyPiutangPositif = false,
        ?array $orPiutangPositifWithMuatRange = null,
        bool $forcePiutangAccount = false
    ) {
        $koranQuery = TransaksiKoran::with($onlyPiutangPositif ? ['pelanggan'] : ['pelanggan', 'pembayaranList'])
            ->when($onlyCutoff, fn ($q) => $q->where('is_pulled_akuntansi', true))
            ->where(fn ($q) => $q->whereNull('status_order')->orWhere('status_order', '!=', 'Batal'));

        if ($muatDateRange !== null) {
            $koranQuery->whereRaw('DATE(COALESCE(tanggal_muatkoran, tanggal_transaksikoran)) BETWEEN ? AND ?', $muatDateRange);
        }
        if ($onlyPiutangPositif) {
            $koranQuery->where('piutang_transaksikoran', '>', 0);
        }
        if ($orPiutangPositifWithMuatRange !== null) {
            $koranQuery->where(function ($q) use ($orPiutangPositifWithMuatRange) {
                $q->whereRaw('DATE(COALESCE(tanggal_muatkoran, tanggal_transaksikoran)) BETWEEN ? AND ?', $orPiutangPositifWithMuatRange)
                  ->orWhere('piutang_transaksikoran', '>', 0);
            });
        }

        $koran = $koranQuery->latest('id')->get()->map(function ($item) use ($kodeUmIklan, $kodePiutangIklan, $forcePiutangAccount) {
            $isUm = !$forcePiutangAccount && ($item->piutang_transaksikoran == 0 || strtolower((string) $item->jenis_pembayaran) === 'tunai' || str_contains(strtolower((string) $item->jenis_pembayaran), 'muka'));
            $item->tanggal_transaksikoran = $item->tanggal_muatkoran ?: $item->tanggal_transaksikoran;
            $item->kode_perkiraan_display = $isUm ? $kodeUmIklan : $kodePiutangIklan;
            $item->tipe_akun_display = $isUm ? 'Uang Muka' : 'Piutang';
            return $item;
        });

        $onlineQuery = \App\Models\TransaksiOnline::when($onlyCutoff, fn ($q) => $q->where('is_pulled_akuntansi', true))
            ->where(fn ($q) => $q->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'));

        if ($muatDateRange !== null) {
            $onlineQuery->whereRaw('DATE(COALESCE(tanggal_muatiklanonline, tanggal_transaksionline)) BETWEEN ? AND ?', $muatDateRange);
        }
        if ($onlyPiutangPositif) {
            $onlineQuery->where('piutang_transaksionline', '>', 0);
        }
        if ($orPiutangPositifWithMuatRange !== null) {
            $onlineQuery->where(function ($q) use ($orPiutangPositifWithMuatRange) {
                $q->whereRaw('DATE(COALESCE(tanggal_muatiklanonline, tanggal_transaksionline)) BETWEEN ? AND ?', $orPiutangPositifWithMuatRange)
                  ->orWhere('piutang_transaksionline', '>', 0);
            });
        }

        $online = $onlineQuery->latest('id')->get()->map(function ($item) use ($kodeUmIklan, $kodePiutangIklan, $forcePiutangAccount) {
            $isUm = !$forcePiutangAccount && ((float) ($item->piutang_transaksionline ?? 0) <= 0);
            $item->nofakturkoran = $item->nofakturonline;
            $item->tanggal_transaksikoran = $item->tanggal_muatiklanonline ?: $item->tanggal_transaksionline;
            $item->nama_pemasangkoran = $item->nama_pemasangonline . ' (Online)';
            $item->harga_transaksikoran = max(0, (float) ($item->totaltagihan_transaksionline ?? 0) - (float) ($item->ppn_transaksionline ?? 0));
            $item->ppn_transaksikoran = $item->ppn_transaksionline ?? 0;
            $item->totaltagihan_transaksikoran = $item->totaltagihan_transaksionline ?? 0;
            $item->jumlahbayar_transaksikoran = $item->jumlahbayar_transaksionline ?? 0;
            $item->piutang_transaksikoran = $item->piutang_transaksionline ?? 0;
            $item->kode_perkiraan_display = $isUm ? $kodeUmIklan : $kodePiutangIklan;
            $item->tipe_akun_display = $isUm ? 'Uang Muka' : 'Piutang';
            return $item;
        });

        $tvQuery = \App\Models\TransaksiPriangan::when($onlyCutoff, fn ($q) => $q->where('is_pulled_akuntansi', true))
            ->where(fn ($q) => $q->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'));

        if ($muatDateRange !== null) {
            $tvQuery->whereRaw('DATE(COALESCE(tanggal_muatiklanpriangan, tanggal_transaksipriangan)) BETWEEN ? AND ?', $muatDateRange);
        }
        if ($onlyPiutangPositif) {
            $tvQuery->where('piutang_transaksipriangan', '>', 0);
        }
        if ($orPiutangPositifWithMuatRange !== null) {
            $tvQuery->where(function ($q) use ($orPiutangPositifWithMuatRange) {
                $q->whereRaw('DATE(COALESCE(tanggal_muatiklanpriangan, tanggal_transaksipriangan)) BETWEEN ? AND ?', $orPiutangPositifWithMuatRange)
                  ->orWhere('piutang_transaksipriangan', '>', 0);
            });
        }

        $tv = $tvQuery->latest('id')->get()->map(function ($item) use ($kodeUmIklan, $kodePiutangIklan, $forcePiutangAccount) {
            $isUm = !$forcePiutangAccount && ((float) ($item->piutang_transaksipriangan ?? 0) <= 0);
            $item->nofakturkoran = $item->nofakturpriangan;
            $item->tanggal_transaksikoran = $item->tanggal_muatiklanpriangan ?: $item->tanggal_transaksipriangan;
            $item->nama_pemasangkoran = $item->nama_pemasangpriangan . ' (TV)';
            $item->harga_transaksikoran = max(0, (float) ($item->totaltagihan_transaksipriangan ?? 0) - (float) ($item->ppn_transaksipriangan ?? 0));
            $item->ppn_transaksikoran = $item->ppn_transaksipriangan ?? 0;
            $item->totaltagihan_transaksikoran = $item->totaltagihan_transaksipriangan ?? 0;
            $item->jumlahbayar_transaksikoran = $item->jumlahbayar_transaksipriangan ?? 0;
            $item->piutang_transaksikoran = $item->piutang_transaksipriangan ?? 0;
            $item->kode_perkiraan_display = $isUm ? $kodeUmIklan : $kodePiutangIklan;
            $item->tipe_akun_display = $isUm ? 'Uang Muka' : 'Piutang';
            return $item;
        });

        return $koran->concat($online)->concat($tv)->sortByDesc('tanggal_transaksikoran')->values();
    }

    public function cetakSubledgerIklan(Request $request)
    {
        $response = $this->cetakIklan($request);
        return view('pages.accounting.cetak.cetak_iklan', $response->getData());
    }

    public function cetakSirkulasi(Request $request)
    {
        $tab = $request->input('tab', 'penjualan');
        $statusCutoff = $request->input('status_cutoff', 'cutoff');
        $onlyCutoff = ($statusCutoff !== 'all');
        $tglMulai = $request->input('tgl_mulai', Carbon::today()->startOfMonth()->toDateString());
        $tglSelesai = $request->input('tgl_selesai', Carbon::today()->toDateString());

        $data = collect();
        $totalNominal = 0;
        $totalEksemplar = 0;
        $perAgenCalc = [];
        $pricing = $this->accountingService->getSirkulasiPricing();
        $hargaKoran = $pricing['harga_eceran'];
        $estimasiHari = max(1, Carbon::parse($tglMulai)->diffInDays(Carbon::parse($tglSelesai)) + 1);

        if ($tab === 'penjualan' || $tab === 'peredaran') {
            $calc = $this->accountingService->hitungOmsetSirkulasiRange($tglMulai, $tglSelesai);
            $data = $calc['daftar_agen'];
            $perAgenCalc = $calc['per_agen'];
            $totalEksemplar = $calc['total_eks'];
            $totalNominal = $calc['total_nominal'];
            $hargaKoran = $calc['harga_rata'];
            $estimasiHari = $calc['hari'];
        } elseif ($tab === 'pembayaran') {
            $data = $this->accountingService->kasMasukAktif()
                ->with('agen')
                ->when($onlyCutoff, fn ($q) => $q->where('is_pulled_accounting', true))
                ->where(function ($q) {
                    $q->where('kode_bagian', '02')
                      ->orWhere('tipe_transaksi', 'sirkulasi');
                })
                ->whereRaw('DATE(COALESCE(tgl_transaksi, tanggal_terima)) BETWEEN ? AND ?', [$tglMulai, $tglSelesai])
                ->latest('id')
                ->get();
            $totalNominal = $data->sum('jumlah_dibayar');
        } elseif ($tab === 'piutang') {
            $data = Agen::where('saldo_piutang', '>', 0)->orderByDesc('saldo_piutang')->get();
            $totalNominal = $data->sum('saldo_piutang');
        } elseif ($tab === 'retur') {
            $data = KoreksiPiutang::where('jenis', 'sirkulasi')
                ->whereBetween('tanggal_koreksi', [$tglMulai, $tglSelesai])
                ->latest('id')
                ->get();
            $totalNominal = $data->sum('jumlah_koreksi');
        }

        return view('pages.accounting.cetak.sirkulasi', compact(
            'tab',
            'statusCutoff',
            'tglMulai',
            'tglSelesai',
            'data',
            'totalNominal',
            'totalEksemplar',
            'perAgenCalc',
            'hargaKoran',
            'estimasiHari'
        ));
    }

    public function cetakSubledgerSirkulasi(Request $request)
    {
        $response = $this->cetakSirkulasi($request);
        return view('pages.accounting.cetak.cetak_sirkulasi', $response->getData());
    }
}
