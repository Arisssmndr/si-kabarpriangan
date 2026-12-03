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
            $koran = TransaksiKoran::with('pelanggan')
                ->whereBetween('tanggal_transaksikoran', [$tglMulai, $tglSelesai])
                ->latest('id')
                ->get()
                ->map(function ($item) use ($kodeUmIklan, $kodePiutangIklan) {
                    $isUm = ($item->piutang_transaksikoran == 0 || strtolower((string) $item->jenis_pembayaran) === 'tunai' || str_contains(strtolower((string) $item->jenis_pembayaran), 'muka'));
                    $item->kode_perkiraan_display = $isUm ? $kodeUmIklan : $kodePiutangIklan;
                    $item->tipe_akun_display = $isUm ? 'Uang Muka' : 'Piutang';
                    return $item;
                });

            $online = \App\Models\TransaksiOnline::whereBetween('tanggal_transaksionline', [$tglMulai, $tglSelesai])
                ->latest('id')
                ->get()
                ->map(function ($item) use ($kodeUmIklan, $kodePiutangIklan) {
                    $isUm = ((float) ($item->piutang_transaksionline ?? 0) <= 0);
                    $item->nofakturkoran = $item->nofakturonline;
                    $item->tanggal_transaksikoran = $item->tanggal_transaksionline;
                    $item->nama_pemasangkoran = $item->nama_pemasangonline . ' (Online)';
                    $item->harga_transaksikoran = $item->harga_transaksionline ?? $item->totaltagihan_transaksionline;
                    $item->ppn_transaksikoran = $item->ppn_transaksionline ?? 0;
                    $item->totaltagihan_transaksikoran = $item->totaltagihan_transaksionline ?? 0;
                    $item->kode_perkiraan_display = $isUm ? $kodeUmIklan : $kodePiutangIklan;
                    $item->tipe_akun_display = $isUm ? 'Uang Muka' : 'Piutang';
                    return $item;
                });

            $tv = \App\Models\TransaksiPriangan::whereBetween('tanggal_transaksipriangan', [$tglMulai, $tglSelesai])
                ->latest('id')
                ->get()
                ->map(function ($item) use ($kodeUmIklan, $kodePiutangIklan) {
                    $isUm = ((float) ($item->piutang_transaksipriangan ?? 0) <= 0);
                    $item->nofakturkoran = $item->nofakturpriangan;
                    $item->tanggal_transaksikoran = $item->tanggal_transaksipriangan;
                    $item->nama_pemasangkoran = $item->nama_pemasangpriangan . ' (TV)';
                    $item->harga_transaksikoran = $item->harga_transaksipriangan ?? $item->totaltagihan_transaksipriangan;
                    $item->ppn_transaksikoran = $item->ppn_transaksipriangan ?? 0;
                    $item->totaltagihan_transaksikoran = $item->totaltagihan_transaksipriangan ?? 0;
                    $item->kode_perkiraan_display = $isUm ? $kodeUmIklan : $kodePiutangIklan;
                    $item->tipe_akun_display = $isUm ? 'Uang Muka' : 'Piutang';
                    return $item;
                });

            $data = $koran->concat($online)->concat($tv)->sortByDesc('tanggal_transaksikoran')->values();
            $totalNominal = $data->sum('totaltagihan_transaksikoran');
        } elseif ($tab === 'pembayaran') {
            $data = $this->accountingService->kasMasukAktif()
                ->where('tipe_transaksi', 'iklan')
                ->whereBetween(\DB::raw('COALESCE(tgl_transaksi, tanggal_terima)'), [$tglMulai, $tglSelesai])
                ->latest('id')
                ->get()
                ->map(function ($km) {
                    $nom = (float) ($km->jumlah_dibayar ?? $km->jumlah_diterima ?? 0);
                    $km->nokwitansi = $km->no_kuitansi ?: $km->no_bkm ?: ('KI-' . $km->id);
                    $km->tanggal_bayar = $km->tgl_transaksi ?? $km->tanggal_terima;
                    $km->nofaktur = $km->no_faktur_ref ?: '-';
                    $km->nama_penyetor = $km->terima_dari ?: $km->nama_pembayar ?: '-';
                    $km->nominal_bayar = $nom;
                    $km->potongan_pph23 = (float) ($km->potongan_pph23 ?? 0);
                    return $km;
                });
            $totalNominal = $data->sum('nominal_bayar');

            foreach ($data as $p) {
                $tglFaktur = $p->tanggal_bayar;
                $mKey = $tglFaktur ? Carbon::parse($tglFaktur)->format('Y-m') : date('Y-m');
                $mLabel = $tglFaktur ? Carbon::parse($tglFaktur)->translatedFormat('F Y') : date('F Y');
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
            $koran = TransaksiKoran::with('pelanggan')
                ->where('piutang_transaksikoran', '>', 0)
                ->latest('id')
                ->get()
                ->map(function ($item) use ($kodePiutangIklan) {
                    $item->kode_perkiraan_display = $kodePiutangIklan;
                    $item->tipe_akun_display = 'Piutang';
                    return $item;
                });
            $online = \App\Models\TransaksiOnline::where('piutang_transaksionline', '>', 0)
                ->latest('id')
                ->get()
                ->map(function ($item) use ($kodePiutangIklan) {
                    $item->nofakturkoran = $item->nofakturonline;
                    $item->tanggal_transaksikoran = $item->tanggal_transaksionline;
                    $item->nama_pemasangkoran = $item->nama_pemasangonline . ' (Online)';
                    $item->totaltagihan_transaksikoran = $item->totaltagihan_transaksionline ?? 0;
                    $item->piutang_transaksikoran = $item->piutang_transaksionline ?? 0;
                    $item->kode_perkiraan_display = $kodePiutangIklan;
                    $item->tipe_akun_display = 'Piutang';
                    return $item;
                });
            $tv = \App\Models\TransaksiPriangan::where('piutang_transaksipriangan', '>', 0)
                ->latest('id')
                ->get()
                ->map(function ($item) use ($kodePiutangIklan) {
                    $item->nofakturkoran = $item->nofakturpriangan;
                    $item->tanggal_transaksikoran = $item->tanggal_transaksipriangan;
                    $item->nama_pemasangkoran = $item->nama_pemasangpriangan . ' (TV)';
                    $item->totaltagihan_transaksikoran = $item->totaltagihan_transaksipriangan ?? 0;
                    $item->piutang_transaksikoran = $item->piutang_transaksipriangan ?? 0;
                    $item->kode_perkiraan_display = $kodePiutangIklan;
                    $item->tipe_akun_display = 'Piutang';
                    return $item;
                });
            $data = $koran->concat($online)->concat($tv)->sortByDesc('tanggal_transaksikoran')->values();
            $totalNominal = $data->sum('piutang_transaksikoran');
        } elseif ($tab === 'saldo_piutang') {
            $data = TransaksiKoran::with(['pelanggan', 'pembayaranList'])
                ->where(function ($q) use ($tglMulai, $tglSelesai) {
                    $q->whereBetween('tanggal_transaksikoran', [$tglMulai, $tglSelesai])
                      ->orWhere('piutang_transaksikoran', '>', 0);
                })
                ->latest('id')
                ->get();

            foreach ($data as $item) {
                $isUm = ($item->piutang_transaksikoran == 0 || strtolower((string) $item->jenis_pembayaran) === 'tunai' || str_contains(strtolower((string) $item->jenis_pembayaran), 'muka'));
                $item->kode_perkiraan_display = $isUm ? $kodeUmIklan : $kodePiutangIklan;
                $item->tipe_akun_display = $isUm ? 'Uang Muka' : 'Piutang';
            }
            $totalNominal = $data->sum('piutang_transaksikoran');
        } elseif ($tab === 'piutang_ae') {
            $transaksiAe = TransaksiKoran::where('piutang_transaksikoran', '>', 0)->get();
            $grouped = $transaksiAe->groupBy(fn ($item) => $item->sales_iklankoran ?: 'Tanpa AE / Kantor Pusat');

            $data = collect();
            foreach ($grouped as $aeNama => $items) {
                $data->push((object) [
                    'nama_ae'       => $aeNama,
                    'jumlah_faktur' => $items->count(),
                    'total_tagihan' => $items->sum('totaltagihan_transaksikoran'),
                    'total_bayar'   => $items->sum('jumlahbayar_transaksikoran'),
                    'sisa_piutang'  => $items->sum('piutang_transaksikoran'),
                ]);
            }
            $data = $data->sortByDesc('sisa_piutang')->values();
            $totalNominal = $data->sum('sisa_piutang');
        } elseif ($tab === 'insentif_ae') {
            $data = TransaksiKoran::where('insentif_transaksikoran', '>', 0)
                ->whereBetween('tanggal_transaksikoran', [$tglMulai, $tglSelesai])
                ->latest('id')
                ->get();
            $totalNominal = $data->sum('insentif_transaksikoran');
        } elseif ($tab === 'space_iklan') {
            $data = TransaksiKoran::whereBetween('tanggal_transaksikoran', [$tglMulai, $tglSelesai])
                ->latest('id')
                ->get();

            $totalNominal = $data->sum('totaltagihan_transaksikoran');
            $totalMmk = $data->sum(fn ($item) => ($item->lebar_kolom ?? 1) * ($item->tinggi_mm ?? 1) * ($item->total_muatkoran ?? 1));
            $extraSummary['total_mmk'] = $totalMmk;
            $extraSummary['total_muat'] = $data->sum('total_muatkoran');
        } elseif ($tab === 'stock_opname') {
            $data = StokOpnameFaktur::whereBetween('tanggal_opname', [$tglMulai, $tglSelesai])
                ->latest('tanggal_opname')
                ->get();
            if ($data->isEmpty()) {
                $extraSummary['total_terbit'] = TransaksiKoran::count();
                $extraSummary['total_lunas'] = TransaksiKoran::where('piutang_transaksikoran', 0)->count();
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
            'tglMulai',
            'tglSelesai',
            'data',
            'totalNominal',
            'rekapAsalBulan',
            'extraSummary'
        ));
    }

    public function cetakSubledgerIklan(Request $request)
    {
        $response = $this->cetakIklan($request);
        return view('pages.accounting.cetak.cetak_iklan', $response->getData());
    }

    public function cetakSirkulasi(Request $request)
    {
        $tab = $request->input('tab', 'penjualan');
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
                ->where(function ($q) {
                    $q->where('kode_bagian', '02')
                      ->orWhere('tipe_transaksi', 'sirkulasi');
                })
                ->where(function ($q) use ($tglMulai, $tglSelesai) {
                    $q->whereBetween('tgl_transaksi', [$tglMulai, $tglSelesai])
                      ->orWhereBetween('tanggal_terima', [$tglMulai, $tglSelesai]);
                })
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
