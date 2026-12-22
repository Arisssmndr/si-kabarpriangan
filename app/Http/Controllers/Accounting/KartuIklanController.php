<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AuditLogAkuntansi;
use App\Models\DailyCutoff;
use App\Models\Faktur;
use App\Models\JurnalUmum;
use App\Models\JurnalUmumDetail;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\KoreksiPiutang;
use App\Models\LogHitungAkuntansi;
use App\Models\MemoUnlock;
use App\Models\PaketIklan;
use App\Models\PenugasanInkaso;
use App\Models\PeriodeAkuntansi;
use App\Models\ShiftKasir;
use App\Models\SistemConfig;
use App\Models\TransaksiKoran;
use App\Models\TransaksiOnline;
use App\Models\TransaksiPriangan;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\FakturSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KartuIklanController extends Controller
{
    public function __construct(protected AccountingService $accountingService)
    {
    }

    public function iklanHitungPenjualan(Request $request)
    {
        $tanggalPilihan = $request->input('tanggal', Carbon::today()->toDateString());
        $sudahDihitung = LogHitungAkuntansi::sudahDihitung('penjualan_iklan', $tanggalPilihan);
        $logHitung = LogHitungAkuntansi::where('jenis', 'penjualan_iklan')
            ->whereDate('tanggal_transaksi', $tanggalPilihan)
            ->first();

        $q = trim((string) $request->input('q', ''));
        $kanal = $request->input('kanal', 'all');
        $status = $request->input('status', 'all');

        $kodeUmIklan = $this->accountingService->getMappedAccount('uang_muka_iklan')['kode'];
        $kodePiutangIklan = $this->accountingService->getMappedAccount('piutang_iklan')['kode'];

        $daftarFaktur = collect();

        // 1. Kanal Koran (Strict Pull: hanya tampilkan transaksi yang sudah ditarik Akuntansi)
        if ($kanal === 'all' || $kanal === 'koran') {
            $queryKoran = TransaksiKoran::whereDate('tanggal_muatkoran', $tanggalPilihan)
                ->where('status_order', '!=', 'Batal')
                ->where('is_pulled_akuntansi', true);

            if ($q !== '') {
                $queryKoran->where(function ($sub) use ($q) {
                    $sub->where('nofakturkoran', 'like', "%{$q}%")
                        ->orWhere('nama_pemasangkoran', 'like', "%{$q}%");
                });
            }

            if ($status === 'lunas') {
                $queryKoran->where(function ($sub) {
                    $sub->where('piutang_transaksikoran', '<=', 0)
                        ->orWhere('jenis_pembayaran', 'like', '%tunai%')
                        ->orWhere('jenis_pembayaran', 'like', '%muka%');
                });
            } elseif ($status === 'piutang') {
                $queryKoran->where('piutang_transaksikoran', '>', 0);
            }

            foreach ($queryKoran->get() as $item) {
                $isUm = ($item->piutang_transaksikoran <= 0 || strtolower((string) $item->jenis_pembayaran) === 'tunai' || str_contains(strtolower((string) $item->jenis_pembayaran), 'muka'));
                $daftarFaktur->push((object) [
                    'id'                     => $item->id,
                    'no_faktur'              => $item->nofakturkoran,
                    'tanggal'                => $item->tanggal_muatkoran,
                    'tanggal_order'          => $item->tanggal_transaksikoran,
                    'kode_perkiraan_display' => $isUm ? $kodeUmIklan : $kodePiutangIklan,
                    'tipe_akun_display'      => $isUm ? 'Uang Muka' : 'Piutang',
                    'nama_pemasang'          => $item->nama_pemasangkoran,
                    'jenis_iklan'            => 'Koran (' . ($item->kategori_form ?: 'Display') . ')',
                    'kanal'                  => 'koran',
                    'tarif_bruto'            => (float) $item->harga_transaksikoran,
                    'ppn'                    => (float) $item->ppn_transaksikoran,
                    'total_netto'            => (float) $item->totaltagihan_transaksikoran,
                    'piutang'                => (float) $item->piutang_transaksikoran,
                    'is_lunas'               => $isUm,
                ]);
            }
        }

        // 2. Kanal Online (Strict Pull: hanya tampilkan transaksi yang sudah ditarik Akuntansi)
        if ($kanal === 'all' || $kanal === 'online') {
            $queryOnline = TransaksiOnline::where(function ($sub) use ($tanggalPilihan) {
                $sub->whereDate('tanggal_muatiklanonline', $tanggalPilihan)
                    ->orWhere(function ($nested) use ($tanggalPilihan) {
                        $nested->whereNull('tanggal_muatiklanonline')
                               ->whereDate('tanggal_transaksionline', $tanggalPilihan);
                    });
            })->where(fn ($sub) => $sub->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))
              ->where('is_pulled_akuntansi', true);

            if ($q !== '') {
                $queryOnline->where(function ($sub) use ($q) {
                    $sub->where('nofakturonline', 'like', "%{$q}%")
                        ->orWhere('nama_pemasangonline', 'like', "%{$q}%");
                });
            }

            if ($status === 'lunas') {
                $queryOnline->where('piutang_transaksionline', '<=', 0);
            } elseif ($status === 'piutang') {
                $queryOnline->where('piutang_transaksionline', '>', 0);
            }

            foreach ($queryOnline->get() as $item) {
                $isUm = ($item->piutang_transaksionline <= 0);
                $daftarFaktur->push((object) [
                    'id'                     => $item->id,
                    'no_faktur'              => $item->nofakturonline,
                    'tanggal'                => $item->tanggal_muatiklanonline ?: $item->tanggal_transaksionline,
                    'tanggal_order'          => $item->tanggal_transaksionline,
                    'kode_perkiraan_display' => $isUm ? $kodeUmIklan : $kodePiutangIklan,
                    'tipe_akun_display'      => $isUm ? 'Uang Muka' : 'Piutang',
                    'nama_pemasang'          => $item->nama_pemasangonline,
                    'jenis_iklan'            => 'Online Web Portal',
                    'kanal'                  => 'online',
                    'tarif_bruto'            => max(0, (float) $item->totaltagihan_transaksionline - (float) $item->ppn_transaksionline),
                    'ppn'                    => (float) $item->ppn_transaksionline,
                    'total_netto'            => (float) $item->totaltagihan_transaksionline,
                    'piutang'                => (float) $item->piutang_transaksionline,
                    'is_lunas'               => $isUm,
                ]);
            }
        }

        // 3. Kanal Priangan TV (Strict Pull: hanya tampilkan transaksi yang sudah ditarik Akuntansi)
        if ($kanal === 'all' || $kanal === 'priangan' || $kanal === 'tv') {
            $queryTv = TransaksiPriangan::where(function ($sub) use ($tanggalPilihan) {
                $sub->whereDate('tanggal_muatiklanpriangan', $tanggalPilihan)
                    ->orWhere(function ($nested) use ($tanggalPilihan) {
                        $nested->whereNull('tanggal_muatiklanpriangan')
                               ->whereDate('tanggal_transaksipriangan', $tanggalPilihan);
                    });
            })->where(fn ($sub) => $sub->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))
              ->where('is_pulled_akuntansi', true);

            if ($q !== '') {
                $queryTv->where(function ($sub) use ($q) {
                    $sub->where('nofakturpriangan', 'like', "%{$q}%")
                        ->orWhere('nama_pemasangpriangan', 'like', "%{$q}%");
                });
            }

            if ($status === 'lunas') {
                $queryTv->where('piutang_transaksipriangan', '<=', 0);
            } elseif ($status === 'piutang') {
                $queryTv->where('piutang_transaksipriangan', '>', 0);
            }

            foreach ($queryTv->get() as $item) {
                $isUm = ($item->piutang_transaksipriangan <= 0);
                $daftarFaktur->push((object) [
                    'id'                     => $item->id,
                    'no_faktur'              => $item->nofakturpriangan,
                    'tanggal'                => $item->tanggal_muatiklanpriangan ?: $item->tanggal_transaksipriangan,
                    'tanggal_order'          => $item->tanggal_transaksipriangan,
                    'kode_perkiraan_display' => $isUm ? $kodeUmIklan : $kodePiutangIklan,
                    'tipe_akun_display'      => $isUm ? 'Uang Muka' : 'Piutang',
                    'nama_pemasang'          => $item->nama_pemasangpriangan,
                    'jenis_iklan'            => 'Priangan TV Broadcast',
                    'kanal'                  => 'priangan',
                    'tarif_bruto'            => max(0, (float) $item->totaltagihan_transaksipriangan - (float) $item->ppn_transaksipriangan),
                    'ppn'                    => (float) $item->ppn_transaksipriangan,
                    'total_netto'            => (float) $item->totaltagihan_transaksipriangan,
                    'piutang'                => (float) $item->piutang_transaksipriangan,
                    'is_lunas'               => $isUm,
                ]);
            }
        }

        $daftarKoran = $daftarFaktur;
        $totalCount = $daftarFaktur->count();
        $totalBruto = (float) $daftarFaktur->sum('tarif_bruto');
        $totalPpn = (float) $daftarFaktur->sum('ppn');
        $totalNetto = (float) $daftarFaktur->sum('total_netto');
        $totalNominal = $totalNetto;
        $totalFaktur = $totalCount;

        $jamCutoff = SistemConfig::getJamCutoff();
        $isPastCutoff = SistemConfig::isPastCutoff();
        $isLocked = DailyCutoff::isDateLocked($tanggalPilihan);
        $todayAsia = Carbon::today('Asia/Jakarta')->toDateString();
        $isToday = ($tanggalPilihan === $todayAsia);
        $isPastDate = ($tanggalPilihan < $todayAsia);
        $isFutureDate = ($tanggalPilihan > $todayAsia);
        $isCutoffPassedForDate = $isPastDate || ($isToday && ($isPastCutoff || $isLocked));

        $logTarik = LogHitungAkuntansi::where('jenis', 'tarik_penjualan_iklan')
            ->whereDate('tanggal_transaksi', $tanggalPilihan)
            ->where('status', 'sukses')
            ->latest('id')
            ->first();

        $allKoranDate = TransaksiKoran::whereDate('tanggal_muatkoran', $tanggalPilihan)
            ->where('status_order', '!=', 'Batal')
            ->get(['id', 'is_pulled_akuntansi']);
        $allOnlineDate = TransaksiOnline::where(function ($sub) use ($tanggalPilihan) {
            $sub->whereDate('tanggal_muatiklanonline', $tanggalPilihan)
                ->orWhere(function ($nested) use ($tanggalPilihan) {
                    $nested->whereNull('tanggal_muatiklanonline')
                        ->whereDate('tanggal_transaksionline', $tanggalPilihan);
                });
        })->where(fn ($sub) => $sub->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))
            ->get(['id', 'is_pulled_akuntansi']);
        $allTvDate = TransaksiPriangan::where(function ($sub) use ($tanggalPilihan) {
            $sub->whereDate('tanggal_muatiklanpriangan', $tanggalPilihan)
                ->orWhere(function ($nested) use ($tanggalPilihan) {
                    $nested->whereNull('tanggal_muatiklanpriangan')
                        ->whereDate('tanggal_transaksipriangan', $tanggalPilihan);
                });
        })->where(fn ($sub) => $sub->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))
            ->get(['id', 'is_pulled_akuntansi']);

        $allDateRows = $allKoranDate->concat($allOnlineDate)->concat($allTvDate);
        $totalTransaksiTanggal = $allDateRows->count();
        $sudahTarikCount = $allDateRows->filter(fn ($row) => (bool) $row->is_pulled_akuntansi)->count();
        $belumTarikCount = $totalTransaksiTanggal - $sudahTarikCount;

        return view('pages.accounting.iklan.hitung_penjualan', compact(
            'tanggalPilihan',
            'sudahDihitung',
            'logHitung',
            'logTarik',
            'totalTransaksiTanggal',
            'sudahTarikCount',
            'belumTarikCount',
            'daftarKoran',
            'daftarFaktur',
            'totalCount',
            'totalBruto',
            'totalPpn',
            'totalNetto',
            'totalNominal',
            'totalFaktur',
            'q',
            'kanal',
            'status',
            'jamCutoff',
            'isPastCutoff',
            'isLocked',
            'isToday',
            'isPastDate',
            'isFutureDate',
            'isCutoffPassedForDate'
        ));
    }

    public function tarikIklanPenjualan(Request $request)
    {
        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());

        $result = $this->accountingService->tarikPenjualanIklan($tanggal, auth()->id());

        if (!$result['success']) {
            return redirect()->route('accounting.iklan.hitung-penjualan', ['tanggal' => $tanggal])
                ->with('error', $result['message']);
        }

        return redirect()->route('accounting.iklan.hitung-penjualan', ['tanggal' => $tanggal])
            ->with('success', $result['message']);
    }

    public function prosesIklanHitungPenjualan(Request $request)
    {
        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());

        $result = $this->accountingService->prosesHitungPenjualanIklan($tanggal, auth()->id());

        if (!$result['success']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->route('accounting.iklan.hitung-penjualan', ['tanggal' => $tanggal])
            ->with('success', $result['message']);
    }

    public function iklanHitungPembayaran(Request $request)
    {
        $tanggalPilihan = $request->input('tanggal', Carbon::today()->toDateString());
        $sudahDihitung = LogHitungAkuntansi::sudahDihitung('pembayaran_iklan', $tanggalPilihan);
        $logHitung = LogHitungAkuntansi::where('jenis', 'pembayaran_iklan')
            ->whereDate('tanggal_transaksi', $tanggalPilihan)
            ->first();

        $todayStr = Carbon::today('Asia/Jakarta')->toDateString();
        $isFutureDate = $tanggalPilihan > $todayStr;
        $hasOpenShift = \App\Models\ShiftKasir::where(function ($sub) use ($tanggalPilihan) {
                $sub->whereDate('tanggal_shift', $tanggalPilihan)
                    ->orWhereDate('tgl_shift', $tanggalPilihan);
            })
            ->whereIn('status', ['open', 'aktif'])
            ->exists();

        $baseTanggalQuery = $this->accountingService->kasMasukAktif()
            ->where(function ($queryScope) {
                $queryScope->where('kode_bagian', '01')
                           ->orWhere('tipe_transaksi', 'iklan');
            })
            ->where(function ($queryDate) use ($tanggalPilihan) {
                $queryDate->whereDate('tgl_transaksi', $tanggalPilihan)
                          ->orWhereDate('tanggal_terima', $tanggalPilihan);
            })
            ->where('jumlah_dibayar', '>', 0);

        $totalTransaksiTanggal = (clone $baseTanggalQuery)->count();
        $belumTarikCount = (clone $baseTanggalQuery)
            ->where(fn ($sub) => $sub->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'))
            ->where(fn ($sub) => $sub->where('status_tarik_akunting', false)->orWhereNull('status_tarik_akunting'))
            ->count();
        $sudahTarikCount = (clone $baseTanggalQuery)
            ->where(fn ($sub) => $sub->where('status_tarik_akunting', true)->orWhere('is_pulled_accounting', true))
            ->count();
        $belumPostingCount = (clone $baseTanggalQuery)
            ->where('status_tarik_akunting', true)
            ->where(fn ($sub) => $sub->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'))
            ->count();

        $q = trim((string) $request->input('q', ''));
        $metode = $request->input('metode', 'all');

        $query = $this->accountingService->kasMasukAktif()
            ->with('transaksiKoran')
            ->where(function ($sub) {
                $sub->where('status_tarik_akunting', true)
                    ->orWhere('is_pulled_accounting', true);
            })
            ->where(function ($queryScope) {
                $queryScope->where('kode_bagian', '01')
                           ->orWhere('tipe_transaksi', 'iklan');
            })
            ->where(function ($queryDate) use ($tanggalPilihan) {
                $queryDate->whereDate('tgl_transaksi', $tanggalPilihan)
                          ->orWhereDate('tanggal_terima', $tanggalPilihan);
            });

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('no_kuitansi', 'like', "%{$q}%")
                    ->orWhere('no_bkm', 'like', "%{$q}%")
                    ->orWhere('no_faktur_ref', 'like', "%{$q}%")
                    ->orWhere('terima_dari', 'like', "%{$q}%")
                    ->orWhere('nama_pembayar', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%");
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

        $daftarBayar = $query->latest('id')->get();
        $fakturRefs = $daftarBayar->map(fn ($b) => $b->no_faktur_ref ?: $b->transaksiKoran?->nofakturkoran)
            ->filter()
            ->unique()
            ->values()
            ->all();
        $installmentMap = $this->accountingService->buildFakturInstallmentMap($fakturRefs);

        $totalCount = $daftarBayar->count();
        $totalBayar = (float) $daftarBayar->sum('jumlah_dibayar');
        $totalPPh = (float) $daftarBayar->sum('potongan_pajak');
        $totalNettoKas = max(0, $totalBayar - $totalPPh);

        return view('pages.accounting.iklan.hitung_pembayaran', compact(
            'tanggalPilihan',
            'sudahDihitung',
            'logHitung',
            'daftarBayar',
            'totalCount',
            'totalBayar',
            'totalPPh',
            'totalNettoKas',
            'q',
            'metode',
            'installmentMap',
            'isFutureDate',
            'hasOpenShift',
            'totalTransaksiTanggal',
            'belumTarikCount',
            'sudahTarikCount',
            'belumPostingCount'
        ));
    }

    public function tarikIklanPembayaran(Request $request)
    {
        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $result = $this->accountingService->tarikPembayaranIklan($tanggal, auth()->id(), false);

        if (!$result['success']) {
            return redirect()->route('accounting.iklan.hitung-pembayaran', ['tanggal' => $tanggal])
                ->with('error', $result['message']);
        }

        return redirect()->route('accounting.iklan.hitung-pembayaran', ['tanggal' => $tanggal])
            ->with('success', $result['message']);
    }

    public function prosesIklanHitungPembayaran(Request $request)
    {
        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $result = $this->accountingService->prosesHitungPembayaranIklan($tanggal, auth()->id(), false);

        if (!$result['success']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->route('accounting.iklan.hitung-pembayaran', ['tanggal' => $tanggal])
            ->with('success', $result['message']);
    }

    public function iklanKoreksi(Request $request)
    {
        $query = KoreksiPiutang::where('jenis', 'iklan');

        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('no_bukti', 'like', "%{$keyword}%")
                  ->orWhere('no_faktur', 'like', "%{$keyword}%")
                  ->orWhere('nama_entitas', 'like', "%{$keyword}%")
                  ->orWhere('keterangan', 'like', "%{$keyword}%")
                  ->orWhere('kategori_alasan', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('media') && $request->media !== 'all') {
            $query->where('media_type', $request->media);
        }

        if ($request->filled('kategori_alasan') && $request->kategori_alasan !== 'all') {
            $query->where('kategori_alasan', $request->kategori_alasan);
        }

        if ($request->filled('dari')) {
            $query->whereDate('tanggal_koreksi', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('tanggal_koreksi', '<=', $request->sampai);
        }
        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal_koreksi', $request->bulan);
        }
        if ($request->filled('tahun')) {
            $query->whereYear('tanggal_koreksi', $request->tahun);
        }

        if ($request->filled('status_piutang') && $request->status_piutang !== 'all') {
            if ($request->status_piutang === 'lunas') {
                $query->where('saldo_setelah_koreksi', '<=', 0);
            } elseif ($request->status_piutang === 'piutang') {
                $query->where('saldo_setelah_koreksi', '>', 0);
            }
        }

        $daftarCn = $query->orderByDesc('id')->paginate(15)->withQueryString();

        $daftarFaktur = collect();

        $fakturKoran = TransaksiKoran::where('status_order', '!=', 'Batal')
            ->where('piutang_transaksikoran', '>', 0)
            ->latest('id')
            ->take(50)
            ->get()
            ->map(fn ($k) => [
                'no_faktur'     => $k->nofakturkoran,
                'media'         => 'Koran Cetak',
                'media_type'    => 'koran',
                'nama'          => $k->nama_pemasangkoran,
                'total_tagihan' => (float) $k->totaltagihan_transaksikoran,
                'sisa_piutang'  => (float) $k->piutang_transaksikoran,
                'ppn_nominal'   => (float) ($k->ppn_transaksikoran ?? 0),
                'tanggal'       => $k->tanggal_transaksikoran ?? $k->tanggal_muatkoran,
            ]);
        $daftarFaktur = $daftarFaktur->concat($fakturKoran);

        $fakturOnline = TransaksiOnline::where(fn ($q) => $q->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))
            ->whereNull('paket_id')
            ->where('piutang_transaksionline', '>', 0)
            ->latest('id')
            ->take(30)
            ->get()
            ->map(fn ($o) => [
                'no_faktur'     => $o->nofakturonline,
                'media'         => 'Iklan Online',
                'media_type'    => 'online',
                'nama'          => $o->nama_pemasangonline,
                'total_tagihan' => (float) $o->totaltagihan_transaksionline,
                'sisa_piutang'  => (float) $o->piutang_transaksionline,
                'ppn_nominal'   => (float) ($o->ppn_transaksionline ?? 0),
                'tanggal'       => $o->tanggal_transaksionline ?? $o->tanggal_muatiklanonline,
            ]);
        $daftarFaktur = $daftarFaktur->concat($fakturOnline);

        $fakturTv = TransaksiPriangan::where(fn ($q) => $q->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))
            ->whereNull('paket_id')
            ->where('piutang_transaksipriangan', '>', 0)
            ->latest('id')
            ->take(30)
            ->get()
            ->map(fn ($t) => [
                'no_faktur'     => $t->nofakturpriangan,
                'media'         => 'Priangan TV',
                'media_type'    => 'tv',
                'nama'          => $t->nama_pemasangpriangan,
                'total_tagihan' => (float) $t->totaltagihan_transaksipriangan,
                'sisa_piutang'  => (float) $t->piutang_transaksipriangan,
                'ppn_nominal'   => (float) ($t->ppn_transaksipriangan ?? 0),
                'tanggal'       => $t->tanggal_transaksipriangan ?? $t->tanggal_muatiklanpriangan,
            ]);
        $daftarFaktur = $daftarFaktur->concat($fakturTv);

        $fakturPaket = PaketIklan::where('status_order', '!=', 'Batal')
            ->where('piutang', '>', 0)
            ->latest('id')
            ->take(30)
            ->get()
            ->map(fn ($p) => [
                'no_faktur'     => $p->nofaktur_paket,
                'media'         => 'Paket Iklan',
                'media_type'    => 'paket',
                'nama'          => $p->nama_pemasang,
                'total_tagihan' => (float) $p->total_tagihan,
                'sisa_piutang'  => (float) $p->piutang,
                'ppn_nominal'   => (float) ($p->nilai_ppn ?? 0),
                'tanggal'       => $p->tanggal_transaksi,
            ]);
        $daftarFaktur = $daftarFaktur->concat($fakturPaket);

        $nextNoBukti = KoreksiPiutang::generateNoBukti('iklan');

        $activeKoranCount = TransaksiKoran::where('status_order', '!=', 'Batal')->where('piutang_transaksikoran', '>', 0)->count();
        $activeOnlineCount = TransaksiOnline::where('status_produksi', '!=', 'batal')->where('piutang_transaksionline', '>', 0)->count();
        $activeTvCount = TransaksiPriangan::where('status_tayang', '!=', 'batal')->where('piutang_transaksipriangan', '>', 0)->count();
        $activePaketCount = PaketIklan::where('status_order', '!=', 'Batal')->where('piutang', '>', 0)->count();

        $stats = [
            'total_count'   => KoreksiPiutang::where('jenis', 'iklan')->count(),
            'total_nominal' => (float) KoreksiPiutang::where('jenis', 'iklan')->sum('jumlah_koreksi'),
            'total_faktur'  => KoreksiPiutang::where('jenis', 'iklan')->distinct('no_faktur')->count('no_faktur'),
            'faktur_aktif'  => $activeKoranCount + $activeOnlineCount + $activeTvCount + $activePaketCount,
        ];

        return view('pages.accounting.iklan.koreksi', compact('daftarCn', 'daftarFaktur', 'nextNoBukti', 'stats'));
    }

    public function apiCariFakturKoreksi(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $results = collect();

        $fakturs = Faktur::with('customer')
            ->where('kategori', '!=', 'sirkulasi')
            ->where('sisa_piutang', '>', 0)
            ->where('status', '!=', 'batal')
            ->where(function ($sub) use ($q) {
                $sub->where('no_faktur', 'like', "%{$q}%")
                    ->orWhereHas('customer', function ($c) use ($q) {
                        $c->where('nama_customer', 'like', "%{$q}%");
                    });
            })
            ->take(20)
            ->get();

        foreach ($fakturs as $f) {
            $mediaLabel = match (strtolower((string) $f->kategori)) {
                'koran', 'cetak' => 'Koran Cetak',
                'online'         => 'Iklan Online',
                'tv'             => 'Priangan TV',
                'paket'          => 'Paket Lintas Media',
                'iklan'          => 'Faktur Iklan',
                default          => 'Faktur Iklan',
            };
            $results->push([
                'no_faktur'     => $f->no_faktur,
                'media'         => $mediaLabel,
                'media_type'    => strtolower((string) $f->kategori),
                'nama'          => $f->customer->nama_customer ?? 'Klien Faktur',
                'total_tagihan' => (float) $f->total_tagihan,
                'sisa_piutang'  => (float) $f->sisa_piutang,
                'ppn_nominal'   => (float) ($f->ppn_nominal ?? 0),
                'tanggal'       => $f->tanggal_faktur ? $f->tanggal_faktur->format('Y-m-d') : null,
            ]);
        }

        if ($results->isEmpty()) {
            $koranTrx = TransaksiKoran::where('piutang_transaksikoran', '>', 0)
                ->where('status_order', '!=', 'Batal')
                ->where(function ($sub) use ($q) {
                    $sub->where('nofakturkoran', 'like', "%{$q}%")
                        ->orWhere('nama_pemasangkoran', 'like', "%{$q}%");
                })->take(10)->get();

            foreach ($koranTrx as $k) {
                $results->push([
                    'no_faktur'     => $k->nofakturkoran,
                    'media'         => 'Koran Cetak',
                    'media_type'    => 'koran',
                    'nama'          => $k->nama_pemasangkoran,
                    'total_tagihan' => (float) $k->totaltagihan_transaksikoran,
                    'sisa_piutang'  => (float) $k->piutang_transaksikoran,
                    'ppn_nominal'   => (float) ($k->ppn_transaksikoran ?? 0),
                    'tanggal'       => $k->tanggal_transaksikoran ?? $k->tanggal_muatkoran,
                ]);
            }

            $onlineTrx = TransaksiOnline::where('piutang_transaksionline', '>', 0)
                ->where(fn ($sub) => $sub->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))
                ->where(function ($sub) use ($q) {
                    $sub->where('nofakturonline', 'like', "%{$q}%")
                        ->orWhere('nama_pemasangonline', 'like', "%{$q}%");
                })->take(10)->get();

            foreach ($onlineTrx as $o) {
                $results->push([
                    'no_faktur'     => $o->nofakturonline,
                    'media'         => 'Iklan Online',
                    'media_type'    => 'online',
                    'nama'          => $o->nama_pemasangonline,
                    'total_tagihan' => (float) $o->totaltagihan_transaksionline,
                    'sisa_piutang'  => (float) $o->piutang_transaksionline,
                    'ppn_nominal'   => (float) ($o->ppn_transaksionline ?? 0),
                    'tanggal'       => $o->tanggal_transaksionline ?? $o->tanggal_muatiklanonline,
                ]);
            }

            $tvTrx = TransaksiPriangan::where('piutang_transaksipriangan', '>', 0)
                ->where(fn ($sub) => $sub->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))
                ->where(function ($sub) use ($q) {
                    $sub->where('nofakturpriangan', 'like', "%{$q}%")
                        ->orWhere('nama_pemasangpriangan', 'like', "%{$q}%");
                })->take(10)->get();

            foreach ($tvTrx as $t) {
                $results->push([
                    'no_faktur'     => $t->nofakturpriangan,
                    'media'         => 'Priangan TV',
                    'media_type'    => 'tv',
                    'nama'          => $t->nama_pemasangpriangan,
                    'total_tagihan' => (float) $t->totaltagihan_transaksipriangan,
                    'sisa_piutang'  => (float) $t->piutang_transaksipriangan,
                    'ppn_nominal'   => (float) ($t->ppn_transaksipriangan ?? 0),
                    'tanggal'       => $t->tanggal_transaksipriangan ?? $t->tanggal_muatiklanpriangan,
                ]);
            }

            $paketTrx = PaketIklan::where('piutang', '>', 0)
                ->where('status_order', '!=', 'Batal')
                ->where(function ($sub) use ($q) {
                    $sub->where('nofaktur_paket', 'like', "%{$q}%")
                        ->orWhere('nama_pemasang', 'like', "%{$q}%");
                })->take(10)->get();

            foreach ($paketTrx as $p) {
                $results->push([
                    'no_faktur'     => $p->nofaktur_paket,
                    'media'         => 'Paket Lintas Media',
                    'media_type'    => 'paket',
                    'nama'          => $p->nama_pemasang,
                    'total_tagihan' => (float) $p->total_tagihan,
                    'sisa_piutang'  => (float) $p->piutang,
                    'ppn_nominal'   => (float) ($p->nilai_ppn ?? 0),
                    'tanggal'       => $p->tanggal_transaksi?->format('Y-m-d'),
                ]);
            }
        }

        return response()->json($results->values());
    }

    public function storeIklanKoreksi(Request $request)
    {
        if ($request->has('nominal_koreksi') && !$request->filled('jumlah_koreksi')) {
            $request->merge(['jumlah_koreksi' => $request->nominal_koreksi]);
        }
        if ($request->has('alasan') && !$request->filled('keterangan')) {
            $request->merge(['keterangan' => $request->alasan]);
        }

        if ($request->filled('jumlah_koreksi')) {
            $rawNom = trim((string) $request->jumlah_koreksi);
            if (preg_match('/^\d+(\.\d{1,2})?$/', $rawNom)) {
                $cleanNominal = $rawNom;
            } else {
                $cleanNominal = str_replace('.', '', $rawNom);
                $cleanNominal = str_replace(',', '.', $cleanNominal);
            }
            $request->merge(['jumlah_koreksi' => $cleanNominal]);
        }

        $request->validate([
            'no_faktur'        => 'required|string',
            'tanggal'          => 'required|date',
            'jumlah_koreksi'   => 'required|numeric|min:1',
            'kategori_alasan'  => 'nullable|string',
            'keterangan'       => 'required|string|max:500',
        ]);

        $periodeKey = Carbon::parse($request->tanggal)->format('Y-m');
        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->with('error', "Periode {$periodeKey} sudah ditutup (terkunci). Penerbitan nota kredit ditolak.");
        }

        $noFaktur = trim((string) $request->no_faktur);
        $mediaType = 'koran';
        $namaPemasang = '-';
        $alamatPemasang = '-';
        $totalPenjualan = 0.0;
        $sisaSebelum = 0.0;
        $ppnNominal = 0.0;
        $targetFakturId = null;
        $noOrder = null;

        $trxKoran = TransaksiKoran::where('nofakturkoran', $noFaktur)->first();
        $trxOnline = TransaksiOnline::where('nofakturonline', $noFaktur)->first();
        $trxPriangan = TransaksiPriangan::where('nofakturpriangan', $noFaktur)->first();
        $trxPaket = PaketIklan::where('nofaktur_paket', $noFaktur)->first();
        $fakturKeuangan = Faktur::where('no_faktur', $noFaktur)->first();

        if ($trxKoran) {
            $mediaType = 'koran';
            $targetFakturId = $trxKoran->id;
            $namaPemasang = $trxKoran->nama_pemasangkoran;
            $alamatPemasang = $trxKoran->alamat_pemasangkoran;
            $totalPenjualan = (float) $trxKoran->totaltagihan_transaksikoran;
            $sisaSebelum = (float) $trxKoran->piutang_transaksikoran;
            $ppnNominal = (float) ($trxKoran->ppn_transaksikoran ?? 0);
            $noOrder = $trxKoran->no_order ?? $trxKoran->nofakturkoran;
        } elseif ($trxOnline) {
            $mediaType = 'online';
            $targetFakturId = $trxOnline->id;
            $namaPemasang = $trxOnline->nama_pemasangonline;
            $alamatPemasang = $trxOnline->alamat_pemasangonline;
            $totalPenjualan = (float) $trxOnline->totaltagihan_transaksionline;
            $sisaSebelum = (float) $trxOnline->piutang_transaksionline;
            $ppnNominal = (float) ($trxOnline->ppn_transaksionline ?? 0);
            $noOrder = $trxOnline->no_order ?? $trxOnline->nofakturonline;
        } elseif ($trxPriangan) {
            $mediaType = 'tv';
            $targetFakturId = $trxPriangan->id;
            $namaPemasang = $trxPriangan->nama_pemasangpriangan;
            $alamatPemasang = $trxPriangan->alamat_pemasangpriangan;
            $totalPenjualan = (float) $trxPriangan->totaltagihan_transaksipriangan;
            $sisaSebelum = (float) $trxPriangan->piutang_transaksipriangan;
            $ppnNominal = (float) ($trxPriangan->ppn_transaksipriangan ?? 0);
            $noOrder = $trxPriangan->no_order ?? $trxPriangan->nofakturpriangan;
        } elseif ($trxPaket) {
            $mediaType = 'paket';
            $targetFakturId = $trxPaket->id;
            $namaPemasang = $trxPaket->nama_pemasang;
            $alamatPemasang = $trxPaket->alamat_pemasang ?? '-';
            $totalPenjualan = (float) $trxPaket->total_tagihan;
            $sisaSebelum = (float) $trxPaket->piutang;
            $ppnNominal = (float) ($trxPaket->nilai_ppn ?? 0);
            $noOrder = $trxPaket->nofaktur_paket;
        } elseif ($fakturKeuangan) {
            $mediaType = strtolower((string) ($fakturKeuangan->kategori ?: 'faktur'));
            $targetFakturId = $fakturKeuangan->id;
            $namaPemasang = $fakturKeuangan->customer->nama_customer ?? 'Klien Faktur';
            $alamatPemasang = $fakturKeuangan->customer->alamat ?? '-';
            $totalPenjualan = (float) $fakturKeuangan->total_tagihan;
            $sisaSebelum = (float) $fakturKeuangan->sisa_piutang;
            $ppnNominal = (float) ($fakturKeuangan->ppn_nominal ?? 0);
            $noOrder = $fakturKeuangan->no_order ?? $fakturKeuangan->no_faktur;
        } else {
            return redirect()->back()->with('error', "Faktur '{$noFaktur}' tidak ditemukan di seluruh data transaksi iklan.");
        }

        if ($sisaSebelum <= 0) {
            return redirect()->back()->with('error', "Faktur '{$noFaktur}' sudah berstatus LUNAS (sisa piutang Rp 0), tidak dapat diterbitkan Nota Kredit.");
        }

        $akunPiutang = $this->accountingService->getMappedAccount('piutang_iklan');
        $akunRetur = $this->accountingService->getMappedAccount('retur_iklan');
        $akunPpn = $this->accountingService->getMappedAccount('ppn_keluaran');
        $kodePerkiraan = $akunPiutang['kode'];
        $jumlahKoreksi = (float) $request->jumlah_koreksi;

        if ($jumlahKoreksi > $sisaSebelum) {
            return redirect()->back()->withInput()->with('error', "Nilai koreksi (Rp " . number_format($jumlahKoreksi, 0, ',', '.') . ") tidak boleh melebihi sisa piutang faktur saat ini (Rp " . number_format($sisaSebelum, 0, ',', '.') . ").");
        }

        $saldoSetelah = max(0, $sisaSebelum - $jumlahKoreksi);
        $kategoriAlasan = $request->input('kategori_alasan', 'KOMPLAIN_CETAK');

        $koreksiPpn = 0.0;
        if ($kategoriAlasan !== 'HAPUS_PIUTANG' && $ppnNominal > 0 && $totalPenjualan > 0) {
            $maxPpnRatio = min(0.30, max(0.20, (\App\Models\SistemConfig::getPpnPersen() / 100) + 0.05));
            $ppnRatio = min($maxPpnRatio, max(0.0, $ppnNominal / $totalPenjualan));
            $koreksiPpn = round($jumlahKoreksi * $ppnRatio, 2);
        }
        $koreksiDpp = round($jumlahKoreksi - $koreksiPpn, 2);

        DB::transaction(function () use (
            $noFaktur, $request, $mediaType, $namaPemasang, $alamatPemasang,
            $totalPenjualan, $jumlahKoreksi, $saldoSetelah, $kodePerkiraan,
            $akunPiutang, $akunRetur, $akunPpn,
            $koreksiPpn, $koreksiDpp, $kategoriAlasan, $targetFakturId, $noOrder,
            $trxKoran, $trxOnline, $trxPriangan, $trxPaket
        ) {
            $noBukti = KoreksiPiutang::generateNoBukti('iklan', $request->tanggal);

            $gabCnIklan = JurnalUmum::deriveKodeGab('iklan', 'auto', $noBukti);
            $noJurnal = JurnalUmum::generateNomorJurnal($request->tanggal, $gabCnIklan);
            $noUrutCn = JurnalUmum::extractNoUrutFromNoJurnal($noJurnal);
            $ketCn = "Nota Kredit CN ({$kategoriAlasan}) {$noFaktur} - {$namaPemasang}";
            $srcType = $targetFakturId ? \App\Models\Faktur::class : null;

            $jurnal = JurnalUmum::create([
                'no_jurnal'       => $noJurnal,
                'no_urut_jurnal'  => $noUrutCn,
                'tanggal'         => $request->tanggal,
                'tanggal_entry'   => now()->toDateString(),
                'tipe'            => 'auto',
                'sumber'          => 'iklan',
                'kode_jurnal_gab' => $gabCnIklan,
                'jurnal_id_kode'  => JurnalUmum::resolveJurnalIdFromGab($gabCnIklan),
                'referensi'       => $noBukti,
                'source_type'     => $srcType,
                'source_id'       => $targetFakturId,
                'keterangan'      => $ketCn,
                'total_debet'     => $jumlahKoreksi,
                'total_kredit'    => $jumlahKoreksi,
                'is_balanced'     => true,
                'status'          => 'posted',
                'user_id'         => auth()->id() ?? 1,
                'approved_by'     => auth()->id() ?? 1,
                'approved_at'     => now(),
            ]);

            $urutan = 1;
            $akunReturModel = \App\Models\AkunPerkiraan::where('kode_perkiraan', $akunRetur['kode'])->first();
            $akunPpnModel = \App\Models\AkunPerkiraan::where('kode_perkiraan', $akunPpn['kode'])->first();
            $akunPiutangIklanModel = \App\Models\AkunPerkiraan::where('kode_perkiraan', $kodePerkiraan)->first();

            JurnalUmumDetail::create([
                'jurnal_umum_id'    => $jurnal->id,
                'akun_perkiraan_id' => $akunReturModel?->id,
                'kode_bidang'       => $akunReturModel?->kode_bidang ?? '01',
                'kode_perkiraan'    => $akunRetur['kode'],
                'nomor_bukti'       => $noBukti,
                'tanggal_transaksi' => $request->tanggal,
                'nama_perkiraan'    => $akunRetur['nama'],
                'partner_nama'      => $namaPemasang ?: null,
                'debet'             => $koreksiDpp,
                'kredit'            => 0,
                'keterangan_baris'  => $ketCn,
                'urutan'            => $urutan++,
                'no_jurnal_baris'   => $noUrutCn,
                'kode_gab_baris'    => 'CN_I',
                'source_type'       => $srcType,
                'source_id'         => $targetFakturId,
            ]);

            if ($koreksiPpn > 0) {
                JurnalUmumDetail::create([
                    'jurnal_umum_id'    => $jurnal->id,
                    'akun_perkiraan_id' => $akunPpnModel?->id,
                    'kode_bidang'       => $akunPpnModel?->kode_bidang ?? '05',
                    'kode_perkiraan'    => $akunPpn['kode'],
                    'nomor_bukti'       => $noBukti,
                    'tanggal_transaksi' => $request->tanggal,
                    'nama_perkiraan'    => $akunPpn['nama'],
                    'partner_nama'      => $namaPemasang ?: null,
                    'debet'             => $koreksiPpn,
                    'kredit'            => 0,
                    'keterangan_baris'  => $ketCn,
                    'urutan'            => $urutan++,
                    'no_jurnal_baris'   => $noUrutCn,
                    'kode_gab_baris'    => 'CN_I',
                    'source_type'       => $srcType,
                    'source_id'         => $targetFakturId,
                ]);
            }

            JurnalUmumDetail::create([
                'jurnal_umum_id'    => $jurnal->id,
                'akun_perkiraan_id' => $akunPiutangIklanModel?->id,
                'kode_bidang'       => $akunPiutangIklanModel?->kode_bidang ?? '01',
                'kode_perkiraan'    => $kodePerkiraan,
                'nomor_bukti'       => $noBukti,
                'tanggal_transaksi' => $request->tanggal,
                'nama_perkiraan'    => $akunPiutang['nama'],
                'partner_nama'      => $namaPemasang ?: null,
                'debet'             => 0,
                'kredit'            => $jumlahKoreksi,
                'keterangan_baris'  => $ketCn,
                'urutan'            => $urutan++,
                'no_jurnal_baris'   => $noUrutCn,
                'kode_gab_baris'    => 'CN_I',
                'source_type'       => $srcType,
                'source_id'         => $targetFakturId,
            ]);

            KoreksiPiutang::create([
                'no_bukti'              => $noBukti,
                'jenis'                 => 'iklan',
                'media_type'            => $mediaType,
                'kategori_alasan'       => $kategoriAlasan,
                'tanggal_koreksi'       => $request->tanggal,
                'faktur_id'             => $targetFakturId,
                'no_faktur'             => $noFaktur,
                'no_order'              => $noOrder,
                'kode_perkiraan'        => $kodePerkiraan,
                'nama_entitas'          => $namaPemasang,
                'alamat'                => $alamatPemasang,
                'nilai_penjualan'       => $totalPenjualan,
                'jumlah_koreksi'        => $jumlahKoreksi,
                'dpp_koreksi'           => $koreksiDpp,
                'ppn_koreksi'           => $koreksiPpn,
                'saldo_setelah_koreksi' => $saldoSetelah,
                'keterangan'            => $request->keterangan,
                'jurnal_umum_id'        => $jurnal->id,
                'user_id'               => auth()->id() ?? 1,
            ]);

            if ($trxKoran) {
                $trxKoran->piutang_transaksikoran = $saldoSetelah;
                if ($saldoSetelah <= 0) {
                    $trxKoran->status_order = 'Lunas';
                }
                $trxKoran->save();
            } elseif ($trxOnline) {
                $trxOnline->piutang_transaksionline = $saldoSetelah;
                $trxOnline->save();
            } elseif ($trxPriangan) {
                $trxPriangan->piutang_transaksipriangan = $saldoSetelah;
                $trxPriangan->save();
            } elseif ($trxPaket) {
                $piutangPaketAwal = (float) ($trxPaket->piutang ?: $saldoSebelum ?: 1);
                $trxPaket->piutang = $saldoSetelah;
                if ($saldoSetelah <= 0) {
                    $trxPaket->status_order = 'Lunas';
                }
                $trxPaket->save();

                if ($saldoSetelah <= 0) {
                    $trxPaket->transaksiCetak()->update(['piutang_transaksikoran' => 0]);
                    $trxPaket->transaksiOnline()->update(['piutang_transaksionline' => 0]);
                    $trxPaket->transaksiTv()->update(['piutang_transaksipriangan' => 0]);
                } elseif ($piutangPaketAwal > 0) {
                    $rasioSisa = max(0.0, min(1.0, $saldoSetelah / $piutangPaketAwal));
                    if ($c = $trxPaket->transaksiCetak()->first()) {
                        $c->update(['piutang_transaksikoran' => round(((float) $c->piutang_transaksikoran) * $rasioSisa)]);
                    }
                    if ($o = $trxPaket->transaksiOnline()->first()) {
                        $o->update(['piutang_transaksionline' => round(((float) $o->piutang_transaksionline) * $rasioSisa)]);
                    }
                    if ($t = $trxPaket->transaksiTv()->first()) {
                        $t->update(['piutang_transaksipriangan' => round(((float) $t->piutang_transaksipriangan) * $rasioSisa)]);
                    }
                }
            }

            $fakturSync = Faktur::where('no_faktur', $noFaktur)->first();
            if ($fakturSync) {
                $fakturSync->sisa_piutang = max(0, (float) $fakturSync->sisa_piutang - $jumlahKoreksi);
                if ($fakturSync->sisa_piutang <= 0) {
                    $fakturSync->status = 'lunas';
                    $fakturSync->status_bayar = 'lunas';

                    PenugasanInkaso::where('faktur_id', $fakturSync->id)
                        ->where('status_tugas', 'berjalan')
                        ->update(['status_tugas' => 'selesai']);
                }
                $fakturSync->save();
            }

            AuditLogAkuntansi::catat(
                'KOREKSI_CN',
                'IKLAN',
                "Koreksi CN {$noBukti} ({$kategoriAlasan}) untuk faktur {$noFaktur} [{$mediaType}] sebesar Rp " . number_format($jumlahKoreksi, 0, ',', '.') . " (Jurnal: {$noJurnal})"
            );
        });

        return redirect()->route('accounting.iklan.koreksi')
            ->with('success', "Bukti koreksi CN-IKL berhasil disimpan dan otomatis disinkronkan ke Buku Faktur Keuangan & Inkaso.");
    }

    public function cetakIklanKoreksi(?int $id = null)
    {
        if (!$id) {
            return redirect()->route('accounting.iklan.koreksi')
                ->with('error', 'Pilih dokumen Nota Kredit (CN) terlebih dahulu untuk dicetak.');
        }

        $koreksi = KoreksiPiutang::where('jenis', 'iklan')->findOrFail($id);
        return view('pages.accounting.iklan.cetak_koreksi', compact('koreksi'));
    }

    public function iklanBukaData(Request $request)
    {
        $iklanScope = function ($q) {
            $q->whereIn('tujuan_divisi', ['Divisi Akuntansi', 'iklan', 'kasir'])
              ->orWhere(function ($sub) {
                  $sub->whereNull('tujuan_divisi')
                      ->where('nomor_memo', 'not like', '%SRK%')
                      ->where('nomor_memo', 'not like', '%SIRK%')
                      ->where('nomor_memo', 'not like', 'REQ-ULK-%');
              })
              ->orWhere(function ($sub) {
                  $sub->where('nomor_memo', 'like', 'MEMO/%')
                      ->where('nomor_memo', 'not like', 'MEMO/SRK/%')
                      ->where('nomor_memo', 'not like', 'MEMO/KSR/%');
              });
        };

        $query = MemoUnlock::with(['dibukaOleh', 'diresponOleh'])->where($iklanScope);

        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('nomor_memo', 'like', "%{$keyword}%")
                  ->orWhere('nama_pemasang', 'like', "%{$keyword}%")
                  ->orWhere('spesifikasi_iklan', 'like', "%{$keyword}%")
                  ->orWhere('alasan', 'like', "%{$keyword}%")
                  ->orWhere('diketahui_oleh', 'like', "%{$keyword}%");
            });
        }

        $approvedStatuses = MemoUnlock::approvedAccountingStatuses();
        if ($request->filled('status')) {
            if ($request->status === 'pending') {
                $query->where(function ($q) {
                    $q->where('status_akuntansi', 'PENDING')
                      ->orWhereNull('status_akuntansi');
                });
            } elseif ($request->status === 'approved') {
                $query->whereIn('status_akuntansi', $approvedStatuses)
                      ->where('status', 'OPEN');
            } elseif ($request->status === 'closed') {
                $query->whereIn('status_akuntansi', $approvedStatuses)
                      ->where('status', '!=', 'OPEN');
            } elseif ($request->status === 'rejected') {
                $query->whereIn('status_akuntansi', ['REJECTED', 'DITOLAK']);
            }
        }

        if ($request->filled('dari')) {
            $query->whereDate('tanggal_target', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('tanggal_target', '<=', $request->sampai);
        }

        $daftarMemo = $query->latest('id')->paginate(15)->withQueryString();

        $stats = [
            'total'    => MemoUnlock::where($iklanScope)->count(),
            'pending'  => MemoUnlock::where($iklanScope)->where(function ($q) {
                $q->where('status_akuntansi', 'PENDING')
                  ->orWhereNull('status_akuntansi');
            })->count(),
            'approved' => MemoUnlock::where($iklanScope)
                ->whereIn('status_akuntansi', $approvedStatuses)
                ->where('status', 'OPEN')
                ->count(),
            'rejected' => MemoUnlock::where($iklanScope)
                ->whereIn('status_akuntansi', ['REJECTED', 'DITOLAK'])
                ->count(),
        ];

        $nextNoMemo = MemoUnlock::generateNomorMemo();

        $daftarFaktur = TransaksiKoran::where('status_order', '!=', 'Batal')
            ->latest('id')
            ->limit(50)
            ->get(['id', 'nofakturkoran', 'nama_pemasangkoran', 'totaltagihan_transaksikoran', 'tanggal_transaksikoran']);

        return view('pages.accounting.iklan.buka_data', compact('daftarMemo', 'stats', 'nextNoMemo', 'daftarFaktur'));
    }

    public function prosesIklanBukaData(Request $request)
    {
        if ($request->filled('memo_id')) {
            $memo = MemoUnlock::findOrFail($request->memo_id);

            if ($request->input('action') === 'reject' || $request->filled('alasan_penolakan')) {
                if (! $memo->isPending()) {
                    return redirect()->back()->with('error', "Memo {$memo->nomor_memo} sudah diproses sebelumnya.");
                }

                $request->validate([
                    'alasan_penolakan' => 'required|string|min:3|max:500',
                ], [
                    'alasan_penolakan.required' => 'Alasan penolakan wajib diisi agar pemohon mengetahui penyebabnya.',
                ]);

                DB::transaction(function () use ($memo, $request) {
                    $memo->update([
                        'status_akuntansi'      => 'REJECTED',
                        'status'                => 'CLOSED',
                        'direspon_oleh_user_id' => Auth::id(),
                        'ditolak_pada'          => now(),
                        'catatan_akuntansi'     => $request->alasan_penolakan,
                    ]);

                    if ($memo->tujuan_divisi === 'kasir' && !empty($memo->tanggal_target)) {
                        $targetDate = Carbon::parse($memo->tanggal_target)->toDateString();
                        ShiftKasir::where(function ($q) use ($targetDate) {
                            $q->whereDate('tanggal_shift', $targetDate)
                              ->orWhereDate('tgl_shift', $targetDate);
                        })->where('reopen_status', 'requested')->update([
                            'reopen_requested'   => false,
                            'reopen_status'      => 'rejected',
                            'reopen_approved_by' => Auth::id(),
                            'reopen_approved_at' => now(),
                            'reopen_notes'       => 'Ditolak: ' . $request->alasan_penolakan,
                        ]);
                    }

                    AuditLogAkuntansi::catat(
                        'TOLAK_CUTOFF',
                        strtoupper($memo->tujuan_divisi === 'kasir' ? 'KASIR' : 'IKLAN'),
                        "Penolakan buka data cut-off memo {$memo->nomor_memo} target {$memo->tanggal_target}. Alasan: {$request->alasan_penolakan}"
                    );
                });

                return redirect()->back()->with('success', "Memo {$memo->nomor_memo} resmi DITOLAK. Cut-off dan jurnal tetap terkunci.");
            }

            if ($memo->isRejected()) {
                return redirect()->back()->with('error', "Memo {$memo->nomor_memo} sudah pernah ditolak sebelumnya.");
            }

            $targetDate = $memo->tanggal_target ? Carbon::parse($memo->tanggal_target)->toDateString() : null;
            if ($targetDate) {
                $periodeKey = Carbon::parse($targetDate)->format('Y-m');
                if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
                    return redirect()->back()->with('error', "Periode {$periodeKey} sudah ditutup buku (terkunci). Persetujuan buka data ditolak.");
                }
            }

            $catatanAcc = $request->alasan ?: 'Disetujui oleh Akuntansi';

            DB::transaction(function () use ($memo, $targetDate, $catatanAcc) {
                $memo->update([
                    'status_akuntansi'        => 'APPROVED',
                    'status'                  => 'OPEN',
                    'dibuka_pada'             => $memo->dibuka_pada ?? now(),
                    'direspon_oleh_user_id'   => Auth::id(),
                    'diterima_akuntansi_pada' => now(),
                    'catatan_akuntansi'       => $catatanAcc,
                ]);

                if ($targetDate) {
                    if ($memo->tujuan_divisi === 'kasir') {
                        $shifts = ShiftKasir::where(function ($q) use ($targetDate) {
                            $q->whereDate('tanggal_shift', $targetDate)
                              ->orWhereDate('tgl_shift', $targetDate);
                        })->whereIn('status', ['closed', 'ditutup'])->get();

                        // Jalankan unpullPembayaranByDate TERLEBIH DAHULU sebelum mereset is_pulled_accounting
                        // agar rollback Sirkulasi (Agen), BSK Iklan, dan BKK berjalan dengan flag $wasPulled = true.
                        $this->accountingService->unpullPembayaranByDate($targetDate, null, "Persetujuan Buka Kasir {$memo->nomor_memo}: {$catatanAcc}");

                        foreach ($shifts as $sh) {
                            $sh->update([
                                'status'             => 'open',
                                'reopen_requested'   => false,
                                'reopen_status'      => 'approved',
                                'reopen_approved_by' => Auth::id(),
                                'reopen_approved_at' => now(),
                                'reopen_notes'       => $catatanAcc,
                            ]);

                            KasMasuk::where('shift_id', $sh->id)->update([
                                'is_closed'             => false,
                                'is_pulled_accounting'  => false,
                                'status_tarik_akunting' => false,
                            ]);

                            KasKeluar::where('shift_id', $sh->id)->update([
                                'is_closed'             => false,
                                'is_pulled_accounting'  => false,
                                'status_tarik_akunting' => false,
                            ]);
                        }
                    } else {
                        $hasActiveJurnal = LogHitungAkuntansi::sudahDihitung('penjualan_iklan', $targetDate)
                            || JurnalUmum::where('sumber', 'iklan')
                                ->where('referensi', "MUAT/{$targetDate}")
                                ->whereNull('reversed_by_jurnal_id')
                                ->exists();

                        if ($hasActiveJurnal) {
                            $this->accountingService->unpullPenjualanIklanByDate($targetDate, "Persetujuan Memo Buka Data {$memo->nomor_memo}: {$catatanAcc}");
                        }
                    }
                }

                AuditLogAkuntansi::catat(
                    'BUKA_CUTOFF',
                    strtoupper($memo->tujuan_divisi === 'kasir' ? 'KASIR' : 'IKLAN'),
                    "Persetujuan buka data cut-off memo {$memo->nomor_memo} target {$memo->tanggal_target}"
                );
            });

            return redirect()->back()->with('success', "Memo {$memo->nomor_memo} berhasil disetujui. Edisi dibuka dan jurnal terkait disesuaikan.");
        }

        $request->validate([
            'no_faktur'        => 'required|string',
            'alasan'           => 'required|string',
            'tanggal_target'   => 'nullable|date',
            'kategori_urgensi' => 'nullable|string',
        ]);

        $fakturKoran = TransaksiKoran::where('nofakturkoran', $request->no_faktur)->first();
        $fakturOnl   = !$fakturKoran ? TransaksiOnline::where('nofakturonline', $request->no_faktur)->first() : null;
        $fakturTv    = (!$fakturKoran && !$fakturOnl) ? TransaksiPriangan::where('nofakturpriangan', $request->no_faktur)->first() : null;
        $fakturPkt   = (!$fakturKoran && !$fakturOnl && !$fakturTv) ? \App\Models\PaketIklan::where('nofaktur_paket', $request->no_faktur)->first() : null;

        $nomorMemo = $request->no_memo ?: MemoUnlock::generateNomorMemo();
        $inferredTgl = $fakturKoran?->tanggal_muatkoran
            ?: ($fakturOnl?->tanggal_muatiklanonline ?: ($fakturTv?->tanggal_muatiklanpriangan ?: $fakturPkt?->tanggal_transaksi));
        $targetDate = Carbon::parse($request->tanggal_target ?: ($inferredTgl ?: now()->toDateString()))->toDateString();
        $periodeKey = Carbon::parse($targetDate)->format('Y-m');

        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->with('error', "Periode {$periodeKey} sudah ditutup buku (terkunci). Otorisasi buka kunci ditolak.");
        }

        $namaPemasangOto = $fakturKoran?->nama_pemasangkoran
            ?: ($fakturOnl?->nama_pemasangonline
            ?: ($fakturTv?->nama_pemasangpriangan
            ?: ($fakturPkt?->nama_pemasang ?: ($request->nama_pemasang ?: "Faktur: {$request->no_faktur}"))));
        $estimasiOto = (int) ($fakturKoran?->totaltagihan_transaksikoran
            ?? $fakturOnl?->totaltagihan_transaksionline
            ?? $fakturTv?->totaltagihan_transaksipriangan
            ?? $fakturPkt?->total_tagihan
            ?? 0);

        DB::transaction(function () use ($request, $namaPemasangOto, $estimasiOto, $nomorMemo, $targetDate) {
            $memo = MemoUnlock::create([
                'tanggal_target'          => $targetDate,
                'nomor_memo'              => $nomorMemo,
                'kategori_urgensi'        => $request->kategori_urgensi ?: 'SEDANG',
                'nama_pemasang'           => $namaPemasangOto,
                'spesifikasi_iklan'       => "Otorisasi Faktur {$request->no_faktur}",
                'estimasi_nominal'        => $estimasiOto,
                'alasan'                  => $request->alasan,
                'tujuan_divisi'           => 'Divisi Akuntansi',
                'status_akuntansi'        => 'APPROVED',
                'status'                  => 'OPEN',
                'diketahui_oleh'          => auth()->user()?->name ?? 'Staf Akuntansi',
                'dibuka_oleh_user_id'     => auth()->id() ?: (User::first()?->id ?? 1),
                'direspon_oleh_user_id'   => auth()->id(),
                'dibuka_pada'             => now(),
                'diterima_akuntansi_pada' => now(),
                'catatan_akuntansi'       => 'Otorisasi langsung Divisi Akuntansi',
            ]);

            $hasActiveJurnal = LogHitungAkuntansi::sudahDihitung('penjualan_iklan', $targetDate)
                || JurnalUmum::where('sumber', 'iklan')
                    ->where('referensi', "MUAT/{$targetDate}")
                    ->whereNull('reversed_by_jurnal_id')
                    ->exists();

            if ($hasActiveJurnal) {
                $this->accountingService->unpullPenjualanIklanByDate($targetDate, "Otorisasi buka kunci faktur {$request->no_faktur} (Memo: {$memo->nomor_memo})");
            }

            AuditLogAkuntansi::catat(
                'BUKA_CUTOFF',
                'IKLAN',
                "Otorisasi buka kunci data mandiri memo {$memo->nomor_memo} untuk faktur {$request->no_faktur}"
            );
        });

        return redirect()->back()->with('success', "Otorisasi buka kunci faktur {$request->no_faktur} berhasil diterbitkan (Memo: {$nomorMemo}).");
    }

    public function tutupIklanBukaData(Request $request)
    {
        $request->validate([
            'memo_id' => 'required|exists:memo_unlocks,id',
        ]);

        $memo = MemoUnlock::findOrFail($request->memo_id);
        if (! $memo->isOpenActive()) {
            return redirect()->back()->with('error', "Memo {$memo->nomor_memo} tidak berada dalam status terbuka aktif.");
        }

        $memo->update([
            'status'               => 'CLOSED',
            'ditutup_kembali_pada' => now(),
        ]);

        if ($memo->tanggal_target && $memo->tujuan_divisi !== 'kasir') {
            DailyCutoff::markClosed(
                Carbon::parse($memo->tanggal_target)->toDateString(),
                Auth::id(),
                "Dikunci kembali oleh Akuntansi setelah Memo #{$memo->nomor_memo}."
            );
        }

        AuditLogAkuntansi::catat(
            'TUTUP_MEMO_CUTOFF',
            strtoupper($memo->tujuan_divisi === 'kasir' ? 'KASIR' : 'IKLAN'),
            "Penutupan kembali memo {$memo->nomor_memo} oleh Divisi Akuntansi."
        );

        return redirect()->back()->with('success', "Memo {$memo->nomor_memo} resmi ditutup kembali. Data siap ditarik ulang.");
    }

    public function prosesBatalDpInsentif(Request $request)
    {
        $request->validate([
            'no_faktur' => 'nullable|string|max:100',
            'alasan'    => 'nullable|string|max:255',
        ]);

        $noFaktur = trim((string) $request->input('no_faktur', ''));
        $alasan = trim((string) $request->input('alasan', 'Pembatalan pengajuan DP Insentif oleh Divisi Accounting'));

        if ($noFaktur !== '') {
            $jurnal = JurnalUmum::where('referensi', 'like', "%{$noFaktur}%")
                ->where('keterangan', 'like', '%Insentif%')
                ->whereNull('reversed_by_jurnal_id')
                ->latest('id')
                ->first();

            if ($jurnal) {
                $periodeKey = Carbon::parse($jurnal->tanggal)->format('Y-m');
                if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
                    return redirect()->back()->with('error', "Periode {$periodeKey} sudah terkunci.");
                }
                $this->accountingService->reverseJurnal($jurnal, $alasan);
            }
        }

        AuditLogAkuntansi::catat(
            'BATAL_DP_INSENTIF',
            'IKLAN',
            'Pembatalan pengajuan DP Insentif' . ($noFaktur ? " ({$noFaktur})" : '') . ": {$alasan}"
        );

        return redirect()->back()->with('success', 'Pengajuan DP Insentif berhasil dibatalkan dan dicatat ke Audit Log.');
    }

    public function prosesUnpullPembayaranIklan(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
        ]);
        $tanggal = Carbon::parse($request->input('tanggal'))->toDateString();
        $periodeKey = Carbon::parse($tanggal)->format('Y-m');

        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->with('error', "Periode {$periodeKey} sudah ditutup (terkunci). Pembatalan penarikan ditolak.");
        }

        $this->accountingService->unpullPembayaranByDate($tanggal, 'iklan', "Unpull pembayaran kasir tanggal {$tanggal}");
        AuditLogAkuntansi::catat('UNPULL_BAYAR', 'IKLAN', "Buka kunci pembayaran kasir tanggal {$tanggal} (Jurnal terkait di-revert)");

        return redirect()->back()->with('success', "Penarikan pembayaran tanggal {$tanggal} berhasil dibuka dan jurnal GL di-revert.");
    }

    public function iklanBelanja(Request $request)
    {
        $query = $request->input('q');
        $kategori = $request->input('kategori', 'all');
        $statusBayar = $request->input('status_bayar', 'all');
        $dari = $request->input('dari');
        $sampai = $request->input('sampai');

        $builder = TransaksiKoran::where('status_order', '!=', 'Batal')
            ->where('is_pulled_akuntansi', true);

        if ($query) {
            $builder->where(function ($q) use ($query) {
                $q->where('nama_pemasangkoran', 'like', "%{$query}%")
                  ->orWhere('nofakturkoran', 'like', "%{$query}%");
            });
        }

        if ($kategori !== 'all') {
            $builder->where('kategori_form', $kategori);
        }

        if ($statusBayar !== 'all') {
            if ($statusBayar === 'lunas') {
                $builder->where('piutang_transaksikoran', '<=', 0);
            } elseif ($statusBayar === 'piutang') {
                $builder->where('piutang_transaksikoran', '>', 0);
            }
        }

        if ($dari) {
            $builder->whereDate('tanggal_muatkoran', '>=', $dari);
        }
        if ($sampai) {
            $builder->whereDate('tanggal_muatkoran', '<=', $sampai);
        }

        $riwayat = $builder->latest('tanggal_muatkoran')->paginate(20)->withQueryString();

        $baseStatsQuery = TransaksiKoran::where('status_order', '!=', 'Batal')->where('is_pulled_akuntansi', true);
        $stats = [
            'total_transaksi' => (clone $baseStatsQuery)->count(),
            'total_omset'     => (float) (clone $baseStatsQuery)->sum('totaltagihan_transaksikoran'),
            'total_piutang'   => (float) (clone $baseStatsQuery)->sum('piutang_transaksikoran'),
            'total_lunas'     => (clone $baseStatsQuery)->where('piutang_transaksikoran', '<=', 0)->count(),
        ];

        return view('pages.accounting.iklan.belanja', compact('riwayat', 'query', 'kategori', 'statusBayar', 'dari', 'sampai', 'stats'));
    }
}
