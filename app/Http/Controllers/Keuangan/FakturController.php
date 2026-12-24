<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Agen;
use App\Models\Customer;
use App\Models\Faktur;
use App\Models\KasMasuk;
use App\Models\KasTransaksi;
use App\Models\LogHitungAkuntansi;
use App\Models\PembayaranFaktur;
use App\Models\ShiftKasir;
use App\Models\TransaksiKoran;
use App\Models\TransaksiOnline;
use App\Models\TransaksiPriangan;
use App\Models\User;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FakturController extends Controller
{
    /**
     * Sinkronkan penerimaan langsung di Modul Faktur ke KasMasuk agar tertarik ke GL Accounting.
     */
    protected function recordKasMasukForFakturPayment(
        Faktur $faktur,
        PembayaranFaktur $bayar,
        float $nominal,
        string $metodeBayar,
        string $tanggalBayar,
        string $namaPelanggan,
        string $keterangan
    ): void {
        if ($nominal <= 0 || KasMasuk::where('no_kuitansi_sementara', $bayar->no_kwitansi)->exists()) {
            return;
        }

        $isSirkulasi = strtolower((string) $faktur->kategori) === 'sirkulasi';
        $kodeBagian = $isSirkulasi ? '02' : '01';
        $acctService = app(AccountingService::class);
        $akun = $acctService->getMappedAccount($isSirkulasi ? 'piutang_sirkulasi' : 'piutang_iklan');
        $userId = Auth::id() ?? 1;
        $openShift = ShiftKasir::whereDate('tanggal_shift', $tanggalBayar)->whereIn('status', ['open', 'aktif'])->latest('id')->first();
        $noKuitansi = KasMasuk::generateNoKuitansi($kodeBagian);

        $km = KasMasuk::create([
            'no_kuitansi'           => $noKuitansi,
            'no_bkm'                => $noKuitansi,
            'jenis_dokumen'         => $metodeBayar === 'transfer' ? 'BBM' : 'BKM',
            'shift_id'              => $openShift?->id,
            'tanggal_terima'        => $tanggalBayar,
            'tgl_transaksi'         => $tanggalBayar,
            'kode_bagian'           => $kodeBagian,
            'kode_perkiraan'        => $akun['kode'],
            'nama_perkiraan'        => $akun['nama'],
            'terima_dari'           => $namaPelanggan,
            'nama_pembayar'         => $namaPelanggan,
            'no_faktur_ref'         => $faktur->no_faktur,
            'tipe_transaksi'        => $isSirkulasi ? 'sirkulasi' : 'iklan',
            'metode_bayar'          => $metodeBayar,
            'jumlah_tagihan'        => (float) $faktur->total_tagihan,
            'total_tagihan'         => (float) $faktur->total_tagihan,
            'jumlah_diterima'       => $nominal,
            'jumlah_dibayar'        => $nominal,
            'sisa_piutang'          => (float) $faktur->sisa_piutang,
            'status_bayar'          => (float) $faktur->sisa_piutang <= 0 ? 'lunas' : 'uang_muka',
            'status_pembayaran'     => (float) $faktur->sisa_piutang <= 0 ? 'lunas' : 'sebagian',
            'is_cicilan'            => (float) $faktur->sisa_piutang > 0,
            'no_kuitansi_sementara' => $bayar->no_kwitansi,
            'keterangan'            => $keterangan,
            'kasir_id'              => $userId,
            'user_id'               => $userId,
            'is_closed'             => $openShift === null,
            'is_pulled_accounting'  => false,
            'status_tarik_akunting' => false,
        ]);

        if ($openShift) {
            $openShift->total_ki = (float) $openShift->total_ki + $nominal;
            $openShift->total_masuk = (float) $openShift->total_masuk + $nominal;
            $openShift->saldo_akhir_teoritis = (float) $openShift->saldo_awal_fisik + (float) $openShift->total_ki - (float) $openShift->total_ko;
            $openShift->save();
        }
    }

    /**
     * Sinkronisasi Otomatis Seluruh Transaksi Divisi Iklan ke Modul Faktur Keuangan.
     * Staf Faktur tidak perlu menginput manual karena transaksi dibuat langsung oleh Front Office Iklan.
     */
    protected function autoSyncFromIklan(): void
    {
        $existingNos = Faktur::pluck('no_faktur')->toArray();

        // 1. Sinkronisasi Iklan Koran (termasuk rincian dalam paket)
        $korans = TransaksiKoran::with('pelanggan')
            ->whereNotNull('nofakturkoran')
            ->where('nofakturkoran', '!=', '')
            ->whereNotIn('nofakturkoran', $existingNos)
            ->get();

        foreach ($korans as $k) {
            \App\Services\FakturSyncService::syncFromTransaksi($k, 'koran');
        }

        // 2. Sinkronisasi Iklan Online (termasuk rincian dalam paket)
        $onlines = TransaksiOnline::with('pelanggan')
            ->whereNotNull('nofakturonline')
            ->where('nofakturonline', '!=', '')
            ->whereNotIn('nofakturonline', $existingNos)
            ->get();

        foreach ($onlines as $o) {
            \App\Services\FakturSyncService::syncFromTransaksi($o, 'online');
        }

        // 3. Sinkronisasi Priangan TV (termasuk rincian dalam paket)
        $priangans = TransaksiPriangan::with('pelanggan')
            ->whereNotNull('nofakturpriangan')
            ->where('nofakturpriangan', '!=', '')
            ->whereNotIn('nofakturpriangan', $existingNos)
            ->get();

        foreach ($priangans as $p) {
            \App\Services\FakturSyncService::syncFromTransaksi($p, 'tv');
        }
    }

    /**
     * Dashboard & Pemantauan Faktur Iklan (Sesuai Struktur Menu DOS faktur1.exe).
     * Modul ini murni untuk pemantauan data transaksi iklan dan penugasan piutang ke Inkaso.
     */
    /**
     * Dapatkan konteks tanggal dan nomor faktur yang sedang ditahan karena dibuka oleh Accounting / Kasir Re-Open.
     */
    protected function getAccountingHoldContext(): array
    {
        return app(AccountingService::class)->getFakturAccountingHoldContext();
    }

    /**
     * Terapkan guard pada query Faktur:
     * Saat data di Kasir / Iklan / Sirkulasi sedang dibuka oleh Accounting (atau di-unpull untuk revisi dan belum ditarik ulang),
     * faktur terkait disembunyikan sementara dari modul Faktur hingga ditutup ulang & ditarik kembali.
     */
    protected function applyAccountingHoldGuard($query, ?array $hold = null)
    {
        return app(AccountingService::class)->applyFakturAccountingHoldGuard($query, $hold);
    }

    public function index(Request $request)
    {
        // Auto-sync real-time dinonaktifkan: Data penjualan iklan harus melalui
        // proses Cut-Off di Divisi Iklan dan ditarik/diverifikasi oleh Accounting terlebih dahulu.
        // $this->autoSyncFromIklan();

        $holdContext = $this->getAccountingHoldContext();

        $allowedTabs = [
            'keseluruhan',
            'susulan',
            'rekap_tanggal',
            'rekap_bulan',
            'tunai',
            'piutang',
            'stopper_bonus',
            'stock_opname',
            'stok_opname',
        ];

        $tab = $request->get('tab', 'keseluruhan');
        if (!in_array($tab, $allowedTabs)) {
            $tab = 'keseluruhan';
        }

        // Jika memilih menu/tab Stock Opname, arahkan langsung ke submodul 7 dimensi laporan Stok Opname
        if (in_array($tab, ['stock_opname', 'stok_opname'])) {
            return $this->stokOpname($request);
        }

        $now = Carbon::now();
        $tahun = (int) $request->get('tahun', $now->year);
        $bulan = (int) $request->get('bulan', $now->month);
        $statusSubmenu = $request->get('status', 'keseluruhan'); // 'lunas', 'belum_lunas', 'keseluruhan'

        $dariTanggal = $request->get('dari_tanggal', $now->copy()->startOfMonth()->toDateString());
        $sampaiTanggal = $request->get('sampai_tanggal', $now->copy()->endOfMonth()->toDateString());

        // Base Query Khusus Divisi Iklan (hanya faktur resmi yang sudah ditarik & diposting ke Jurnal Umum)
        $query = \App\Models\JurnalUmum::applyPostedGlFilter(
            $this->applyAccountingHoldGuard(
                Faktur::with(['customer', 'creator', 'penugasanAktif.petugas'])
                    ->where('kategori', 'iklan')
                    ->where('is_pulled_akuntansi', true),
                $holdContext
            ),
            'faktur.no_faktur',
            'JP_I'
        );

        // Pencarian teks global
        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('no_faktur', 'like', "%{$q}%")
                    ->orWhere('sales_nama', 'like', "%{$q}%")
                    ->orWhereHas('customer', function ($c) use ($q) {
                        $c->where('nama_customer', 'like', "%{$q}%")
                          ->orWhere('alamat', 'like', "%{$q}%");
                    });
            });
        }

        // =====================================================================
        // FILTER BERDASARKAN TAB MENU SESUAI FOTO DOS APLIKASI
        // =====================================================================

        // 1. FAKTUR IKLAN KESELURUHAN
        if ($tab === 'keseluruhan') {
            if ($statusSubmenu === 'lunas') {
                $query->where('status', 'lunas');
            } elseif ($statusSubmenu === 'belum_lunas') {
                $query->where('status', '!=', 'lunas');
            }
        }

        // 2. FAKTUR IKLAN SUSULAN
        elseif ($tab === 'susulan') {
            $query->where('tipe_faktur', 'susulan');
            if ($statusSubmenu === 'lunas') {
                $query->where('status', 'lunas');
            } elseif ($statusSubmenu === 'belum_lunas') {
                $query->where('status', '!=', 'lunas');
            }
        }

        // 3. REKAP FAKTUR IKLAN / TANGGAL
        elseif ($tab === 'rekap_tanggal') {
            $query->whereBetween('tanggal_faktur', [$dariTanggal, $sampaiTanggal]);
            if ($statusSubmenu === 'lunas') {
                $query->where('status', 'lunas');
            } elseif ($statusSubmenu === 'belum_lunas') {
                $query->where('status', '!=', 'lunas');
            }
        }

        // 4. REKAP FAKTUR IKLAN / BULAN
        elseif ($tab === 'rekap_bulan') {
            $query->whereYear('tanggal_faktur', $tahun)
                  ->whereMonth('tanggal_faktur', $bulan);
            if ($statusSubmenu === 'lunas') {
                $query->where('status', 'lunas');
            } elseif ($statusSubmenu === 'belum_lunas') {
                $query->where('status', '!=', 'lunas');
            }
        }

        // 5. REKAP FAKTUR IKLAN TUNAI / BULAN
        elseif ($tab === 'tunai') {
            $query->where('status', 'lunas');
            if ($request->filled('bulan')) {
                $query->whereYear('tanggal_faktur', $tahun)->whereMonth('tanggal_faktur', $bulan);
            }
        }

        // 6. REKAP FAKTUR IKLAN PIUTANG / BULAN (Aging & Penugasan ke Inkaso)
        elseif ($tab === 'piutang') {
            $query->where('sisa_piutang', '>', 0)->where('status', '!=', 'lunas');

            if ($request->filled('status_inkaso')) {
                if ($request->status_inkaso === 'sudah') {
                    $query->whereHas('penugasanAktif');
                } elseif ($request->status_inkaso === 'belum') {
                    $query->whereDoesntHave('penugasanAktif');
                }
            }

            // Filter Umur Piutang (Aging)
            $aging = $request->get('aging');
            if ($aging === '0-30') {
                $query->whereRaw('DATEDIFF(CURRENT_DATE, tanggal_faktur) BETWEEN 0 AND 30');
            } elseif ($aging === '31-60') {
                $query->whereRaw('DATEDIFF(CURRENT_DATE, tanggal_faktur) BETWEEN 31 AND 60');
            } elseif ($aging === '61-90') {
                $query->whereRaw('DATEDIFF(CURRENT_DATE, tanggal_faktur) BETWEEN 61 AND 90');
            } elseif ($aging === '>90') {
                $query->whereRaw('DATEDIFF(CURRENT_DATE, tanggal_faktur) > 90');
            }
        }

        // 7. REKAP STOPPER / BONUS / BULAN / TIDAK BERNILAI
        elseif ($tab === 'stopper_bonus') {
            $query->where(function ($q) {
                $q->whereIn('tipe_faktur', ['stopper', 'bonus'])
                  ->orWhere('is_bonus', true);
            });
            if ($request->filled('tipe_faktur')) {
                $query->where('tipe_faktur', $request->tipe_faktur);
            }
        }

        // 8. STOCK OPNAME FAKTUR IKLAN
        elseif ($tab === 'stock_opname') {
            $query->whereYear('tanggal_faktur', $tahun);
            if ($request->filled('bulan')) {
                $query->whereMonth('tanggal_faktur', $bulan);
            }
        }

        // Eksekusi data faktur
        $fakturs = $query->latest('tanggal_faktur')->latest('id')->paginate(15)->withQueryString();
        $installmentMap = app(AccountingService::class)->buildFakturInstallmentMap(
            $fakturs->pluck('no_faktur')->all()
        );

        // Metrik Ringkas KPI Iklan
        $baseIklan = \App\Models\JurnalUmum::applyPostedGlFilter(
            $this->applyAccountingHoldGuard(
                Faktur::where('kategori', 'iklan')->where('is_pulled_akuntansi', true),
                $holdContext
            ),
            'faktur.no_faktur',
            'JP_I'
        );
        $totalFakturCount   = (clone $baseIklan)->count();
        $totalTagihanSum    = (float) (clone $baseIklan)->sum('total_tagihan');
        $totalTerbayarSum   = (float) (clone $baseIklan)->sum('total_terbayar');
        $totalPiutangSum    = (float) (clone $baseIklan)->sum('sisa_piutang');
        $fakturLunasCount   = (clone $baseIklan)->where('status', 'lunas')->count();
        $fakturPiutangCount = (clone $baseIklan)->where('status', '!=', 'lunas')->count();

        // Daftar AE / Sales
        $aeList = Faktur::where('kategori', 'iklan')
            ->whereNotNull('sales_nama')
            ->where('sales_nama', '!=', '')
            ->distinct()
            ->pluck('sales_nama')
            ->toArray();

        $heldOpenDates = $holdContext['held_dates'];

        return view('pages.keuangan.faktur.index', compact(
            'tab',
            'fakturs',
            'totalFakturCount',
            'totalTagihanSum',
            'totalTerbayarSum',
            'totalPiutangSum',
            'fakturLunasCount',
            'fakturPiutangCount',
            'aeList',
            'tahun',
            'bulan',
            'statusSubmenu',
            'dariTanggal',
            'sampaiTanggal',
            'heldOpenDates',
            'installmentMap'
        ));
    }

    /**
     * Form Penerbitan Faktur Baru (Iklan & Sirkulasi).
     */
    public function create(?Request $request = null)
    {
        $request = $request ?? request();
        $kategoriDefault   = $request->get('kategori', 'iklan');
        $tipeFakturDefault = $request->get('tipe_faktur', 'reguler');
        $customers         = Customer::orderBy('nama_customer')->get();

        $period = date('Ym');
        if ($kategoriDefault === 'sirkulasi') {
            if ($tipeFakturDefault === 'susulan') {
                $prefix = 'INV-SRK-SUS-';
            } elseif ($tipeFakturDefault === 'insidentil') {
                $prefix = 'INV-SRK-INS-';
            } else {
                $prefix = 'INV-SRK-';
            }
        } else {
            if ($tipeFakturDefault === 'susulan') {
                $prefix = 'INV-IKL-SUS-';
            } elseif ($tipeFakturDefault === 'stopper') {
                $prefix = 'INV-IKL-STP-';
            } elseif ($tipeFakturDefault === 'bonus') {
                $prefix = 'INV-IKL-BNS-';
            } else {
                $prefix = 'INV-IKL-';
            }
        }

        $count = Faktur::where('no_faktur', 'like', "{$prefix}{$period}-%")->count() + 1;
        $noFakturSuggested = $prefix . $period . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);

        // Suggested numbers for different types
        $countIklReg = Faktur::where('no_faktur', 'like', "INV-IKL-{$period}-%")->count() + 1;
        $suggestedIklReguler = "INV-IKL-{$period}-" . str_pad($countIklReg, 3, '0', STR_PAD_LEFT);

        $countIklSus = Faktur::where('no_faktur', 'like', "INV-IKL-SUS-{$period}-%")->count() + 1;
        $suggestedIklSusulan = "INV-IKL-SUS-{$period}-" . str_pad($countIklSus, 3, '0', STR_PAD_LEFT);

        $countIklStp = Faktur::where('no_faktur', 'like', "INV-IKL-STP-{$period}-%")->count() + 1;
        $suggestedIklStopper = "INV-IKL-STP-{$period}-" . str_pad($countIklStp, 3, '0', STR_PAD_LEFT);

        $countIklBns = Faktur::where('no_faktur', 'like', "INV-IKL-BNS-{$period}-%")->count() + 1;
        $suggestedIklBonus = "INV-IKL-BNS-{$period}-" . str_pad($countIklBns, 3, '0', STR_PAD_LEFT);

        $countSrkReg = Faktur::where('no_faktur', 'like', "INV-SRK-{$period}-%")->count() + 1;
        $suggestedSrkReguler = "INV-SRK-{$period}-" . str_pad($countSrkReg, 3, '0', STR_PAD_LEFT);

        $countSrkSus = Faktur::where('no_faktur', 'like', "INV-SRK-SUS-{$period}-%")->count() + 1;
        $suggestedSrkSusulan = "INV-SRK-SUS-{$period}-" . str_pad($countSrkSus, 3, '0', STR_PAD_LEFT);

        $countSrkIns = Faktur::where('no_faktur', 'like', "INV-SRK-INS-{$period}-%")->count() + 1;
        $suggestedSrkInsidentil = "INV-SRK-INS-{$period}-" . str_pad($countSrkIns, 3, '0', STR_PAD_LEFT);

        // Ambil daftar AE
        $aeList = User::whereIn('role', ['iklan', 'petugas_inkaso'])->pluck('name')
            ->merge(Faktur::whereNotNull('sales_nama')->pluck('sales_nama'))
            ->merge(TransaksiKoran::pluck('sales_iklankoran'))
            ->merge(TransaksiOnline::pluck('sales_iklanonline'))
            ->merge(TransaksiPriangan::pluck('sales_iklanpriangan'))
            ->filter()->unique()->values()->toArray();

        // Ambil daftar Faktur Iklan untuk autocomplete / bantuan pilihan
        $fakturKoran = TransaksiKoran::latest('id')->take(20)->get()->map(function($t) {
            return [
                'no_faktur' => $t->nofakturkoran,
                'media'     => 'Koran',
                'pemasang'  => $t->nama_pemasangkoran,
                'sales'     => $t->sales_iklankoran,
                'tagihan'   => (float) $t->totaltagihan_transaksikoran,
                'piutang'   => (float) $t->piutang_transaksikoran,
                'tanggal'   => $t->tanggal_transaksikoran,
            ];
        });
        $fakturOnline = TransaksiOnline::latest('id')->take(20)->get()->map(function($t) {
            return [
                'no_faktur' => $t->nofakturonline,
                'media'     => 'Online',
                'pemasang'  => $t->nama_pemasangonline,
                'sales'     => $t->sales_iklanonline,
                'tagihan'   => (float) $t->totaltagihan_transaksionline,
                'piutang'   => (float) $t->piutang_transaksionline,
                'tanggal'   => $t->tanggal_transaksionline,
            ];
        });
        $fakturPriangan = TransaksiPriangan::latest('id')->take(20)->get()->map(function($t) {
            return [
                'no_faktur' => $t->nofakturpriangan,
                'media'     => 'Priangan TV',
                'pemasang'  => $t->nama_pemasangpriangan,
                'sales'     => $t->sales_iklanpriangan,
                'tagihan'   => (float) $t->totaltagihan_transaksipriangan,
                'piutang'   => (float) $t->piutang_transaksipriangan,
                'tanggal'   => $t->tanggal_transaksipriangan,
            ];
        });
        $fakturIklanList = $fakturKoran->merge($fakturOnline)->merge($fakturPriangan)->sortByDesc('tanggal')->values();

        return view('pages.keuangan.faktur.create', compact(
            'customers',
            'kategoriDefault',
            'tipeFakturDefault',
            'noFakturSuggested',
            'suggestedIklReguler',
            'suggestedIklSusulan',
            'suggestedIklStopper',
            'suggestedIklBonus',
            'suggestedSrkReguler',
            'suggestedSrkSusulan',
            'suggestedSrkInsidentil',
            'aeList',
            'fakturIklanList'
        ));
    }

    /**
     * Simpan Penerbitan Faktur Baru.
     */
    public function store(Request $request)
    {
        $request->validate([
            'no_faktur'        => 'required|string|unique:faktur,no_faktur',
            'customer_id'      => 'required|exists:customers,id',
            'kategori'         => 'required|in:iklan,sirkulasi',
            'tipe_faktur'      => 'nullable|in:reguler,susulan,insidentil,stopper,bonus',
            'tanggal_faktur'   => 'required|date',
            'jatuh_tempo'      => 'required|date|after_or_equal:tanggal_faktur',
            'item_nama'        => 'required|array|min:1',
            'item_qty'         => 'required|array|min:1',
            'item_harga'       => 'required|array|min:1',
            'tipe_pembayaran'  => 'required|in:lunas_langsung,cicilan_tempo',
            'nominal_dp'       => 'nullable|numeric|min:0',
            'metode_bayar'     => 'required|in:tunai,transfer',
            'catatan'          => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $tipeFaktur = $request->input('tipe_faktur', 'reguler');
            if ($request->kategori === 'sirkulasi') {
                if (!in_array($tipeFaktur, ['reguler', 'susulan', 'insidentil'])) {
                    $tipeFaktur = 'reguler';
                }
            } else {
                if (!in_array($tipeFaktur, ['reguler', 'susulan', 'stopper', 'bonus'])) {
                    $tipeFaktur = 'reguler';
                }
            }

            // 1. Susun Rincian Biaya
            $rincianBiaya = [];
            $totalTagihan = 0.0;
            $totalLangganan = 0;
            $totalEceran = 0;
            foreach ($request->item_nama as $index => $nama) {
                if (trim($nama) === '') continue;
                $langganan = (int) ($request->item_langganan[$index] ?? 0);
                $eceran    = (int) ($request->item_eceran[$index] ?? 0);
                $qty = ($langganan + $eceran) > 0 ? ($langganan + $eceran) : max(1, (float) ($request->item_qty[$index] ?? 1));
                $harga = max(0, (float) ($request->item_harga[$index] ?? 0));
                $subtotal = $qty * $harga;
                $totalTagihan += $subtotal;
                $totalLangganan += $langganan;
                $totalEceran += $eceran;

                $rincianBiaya[] = [
                    'item'      => $nama,
                    'langganan' => $langganan,
                    'eceran'    => $eceran,
                    'qty'       => $qty,
                    'harga'     => $harga,
                    'subtotal'  => $subtotal,
                ];
            }

            if (empty($rincianBiaya) || $totalTagihan <= 0) {
                return back()->withInput()->with('error', 'Minimal harus ada 1 item transaksi dengan harga lebih dari 0.');
            }

            $userId = Auth::id() ?? 1;
            $customer = Customer::findOrFail($request->customer_id);

            // 2. Evaluasi Logika Pembayaran
            if ($request->tipe_pembayaran === 'lunas_langsung') {
                $totalTerbayar = $totalTagihan;
                $sisaPiutang   = 0.0;
                $status        = 'lunas';

                $faktur = Faktur::create([
                    'no_faktur'      => $request->no_faktur,
                    'customer_id'    => $customer->id,
                    'sales_nama'     => $request->sales_nama,
                    'kategori'       => $request->kategori,
                    'tipe_faktur'    => $tipeFaktur,
                    'tanggal_faktur' => $request->tanggal_faktur,
                    'jatuh_tempo'    => $request->jatuh_tempo,
                    'rincian_biaya'  => $rincianBiaya,
                    'total_tagihan'  => $totalTagihan,
                    'total_terbayar' => $totalTerbayar,
                    'sisa_piutang'   => $sisaPiutang,
                    'langganan_eks'  => $totalLangganan > 0 ? $totalLangganan : null,
                    'eceran_eks'     => $totalEceran > 0 ? $totalEceran : null,
                    'status'              => $status,
                    'is_pulled_akuntansi' => true,
                    'pulled_at'           => Carbon::now(),
                    'created_by'          => $userId,
                    'catatan'             => $request->catatan,
                ]);

                // Catat Kwitansi Pelunasan
                $kwitansiNo = 'KW-' . date('Ym') . '-' . str_pad(PembayaranFaktur::count() + 1, 4, '0', STR_PAD_LEFT);
                $bayar = PembayaranFaktur::create([
                    'no_kwitansi'         => $kwitansiNo,
                    'faktur_id'           => $faktur->id,
                    'penugasan_inkaso_id' => null,
                    'tanggal_bayar'       => $request->tanggal_faktur,
                    'nominal_bayar'       => $totalTagihan,
                    'metode_bayar'        => $request->metode_bayar,
                    'tipe_bayar'          => 'lunas_langsung',
                    'diterima_oleh'       => $userId,
                    'catatan'             => 'Pelunasan 100% langsung saat penerbitan faktur',
                ]);

                // Mutasi Kas Masuk Otomatis
                KasTransaksi::catatMutasi(
                    'masuk',
                    'Pelunasan Faktur ' . ucfirst($request->kategori),
                    $totalTagihan,
                    'Pelunasan langsung Faktur ' . $faktur->no_faktur . ' (' . $customer->nama_customer . ')',
                    $bayar,
                    $userId,
                    $request->tanggal_faktur
                );

                $this->recordKasMasukForFakturPayment(
                    $faktur,
                    $bayar,
                    (float) $totalTagihan,
                    (string) $request->metode_bayar,
                    (string) $request->tanggal_faktur,
                    (string) $customer->nama_customer,
                    "Pelunasan Faktur {$faktur->no_faktur} ({$kwitansiNo})"
                );

                $pesan = 'Faktur ' . $faktur->no_faktur . ' berhasil diterbitkan dan LUNAS.';
            } else {
                $dp = (float) ($request->nominal_dp ?? 0);
                if ($dp > $totalTagihan) {
                    $dp = $totalTagihan;
                }

                $totalTerbayar = $dp;
                $sisaPiutang   = max(0, $totalTagihan - $dp);
                $status        = ($sisaPiutang <= 0) ? 'lunas' : (($dp > 0) ? 'cicilan' : 'belum_bayar');

                $faktur = Faktur::create([
                    'no_faktur'      => $request->no_faktur,
                    'customer_id'    => $customer->id,
                    'sales_nama'     => $request->sales_nama,
                    'kategori'       => $request->kategori,
                    'tipe_faktur'    => $tipeFaktur,
                    'tanggal_faktur' => $request->tanggal_faktur,
                    'jatuh_tempo'    => $request->jatuh_tempo,
                    'rincian_biaya'  => $rincianBiaya,
                    'total_tagihan'  => $totalTagihan,
                    'total_terbayar' => $totalTerbayar,
                    'sisa_piutang'   => $sisaPiutang,
                    'langganan_eks'  => $totalLangganan > 0 ? $totalLangganan : null,
                    'eceran_eks'     => $totalEceran > 0 ? $totalEceran : null,
                    'status'              => $status,
                    'is_pulled_akuntansi' => true,
                    'pulled_at'           => Carbon::now(),
                    'created_by'          => $userId,
                    'catatan'             => $request->catatan,
                ]);

                // Jika ada DP, catat kwitansi & kas masuk
                if ($dp > 0) {
                    $kwitansiNo = 'KW-' . date('Ym') . '-' . str_pad(PembayaranFaktur::count() + 1, 4, '0', STR_PAD_LEFT);
                    $bayarDp = PembayaranFaktur::create([
                        'no_kwitansi'         => $kwitansiNo,
                        'faktur_id'           => $faktur->id,
                        'penugasan_inkaso_id' => null,
                        'tanggal_bayar'       => $request->tanggal_faktur,
                        'nominal_bayar'       => $dp,
                        'metode_bayar'        => $request->metode_bayar,
                        'tipe_bayar'          => 'cicilan_inkaso',
                        'diterima_oleh'       => $userId,
                        'catatan'             => 'Uang Muka (DP) saat penerbitan faktur',
                    ]);

                    KasTransaksi::catatMutasi(
                        'masuk',
                        'Uang Muka (DP) Faktur ' . ucfirst($request->kategori),
                        $dp,
                        'Penerimaan DP Faktur ' . $faktur->no_faktur . ' (' . $customer->nama_customer . ')',
                        $bayarDp,
                        $userId,
                        $request->tanggal_faktur
                    );

                    $this->recordKasMasukForFakturPayment(
                        $faktur,
                        $bayarDp,
                        (float) $dp,
                        (string) $request->metode_bayar,
                        (string) $request->tanggal_faktur,
                        (string) $customer->nama_customer,
                        "DP Faktur {$faktur->no_faktur} ({$kwitansiNo})"
                    );
                }

                $pesan = 'Faktur ' . $faktur->no_faktur . ' berhasil diterbitkan dengan sisa piutang Rp ' . number_format($sisaPiutang, 0, ',', '.') . '.';
            }

            return redirect()->route('keuangan.faktur.show', $faktur->id)->with('success', $pesan);
        });
    }

    /**
     * Tampilan Detail Rincian Faktur Iklan & Riwayat Pembayaran.
     */
    public function show($id)
    {
        $faktur = Faktur::with([
            'customer',
            'creator',
            'pembayaran.penerima',
        ])->findOrFail($id);

        $holdContext = $this->getAccountingHoldContext();
        $accountingService = app(AccountingService::class);
        $isHeldByAccounting = $accountingService->isFakturHeldByAccounting($faktur, $holdContext);
        $heldOpenDates = $holdContext['held_dates'];
        $installmentSummary = $accountingService->buildFakturInstallmentMap([$faktur->no_faktur])[$faktur->no_faktur] ?? [
            'total_count'         => 0,
            'pulled_count'        => 0,
            'unpulled_count'      => 0,
            'pulled_nominal'      => 0,
            'unpulled_nominal'    => 0,
            'pending_bsk_count'   => 0,
            'pending_bsk_nominal' => 0,
            'items'               => [],
            'pending_bsk_items'   => [],
        ];

        return view('pages.keuangan.faktur.show', compact(
            'faktur',
            'isHeldByAccounting',
            'heldOpenDates',
            'installmentSummary'
        ));
    }

    /**
     * Catat Pembayaran / Pelunasan Faktur (Iklan maupun Sirkulasi).
     */
    public function catatPembayaran(Request $request, $id)
    {
        $request->validate([
            'nominal_bayar'   => 'required|numeric|min:1',
            'tanggal_bayar'   => 'required|date',
            'metode_bayar'    => 'required|in:tunai,transfer',
            'catatan'         => 'nullable|string|max:255',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $faktur = Faktur::lockForUpdate()->findOrFail($id);

            if (app(AccountingService::class)->isFakturHeldByAccounting($faktur)) {
                return back()->with('error', "Faktur {$faktur->no_faktur} sedang ditahan sementara karena cut-off / kasir tanggal terkait sedang dibuka oleh Accounting. Pembayaran ditolak hingga ditutup ulang dan ditarik oleh Accounting.");
            }

            $nominal = (float) $request->nominal_bayar;
            if ($nominal > (float) $faktur->sisa_piutang) {
                return back()->with('error', 'Nominal bayar (Rp ' . number_format($nominal, 0, ',', '.') . ') melebihi sisa piutang faktur (Rp ' . number_format($faktur->sisa_piutang, 0, ',', '.') . ').');
            }

            $userId = Auth::id() ?? 1;

            // 1. Generate Nomor Kwitansi Resmi Format KW-YYYYMM-XXXX
            $period = date('Ym');
            $prefixKwitansi = 'KW-' . $period . '-';
            $nextSeq = PembayaranFaktur::where('no_kwitansi', 'like', "{$prefixKwitansi}%")->count() + 1;
            do {
                $kwitansiNo = $prefixKwitansi . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
                $nextSeq++;
            } while (PembayaranFaktur::where('no_kwitansi', $kwitansiNo)->exists());

            $isLunas = ($nominal >= (float) $faktur->sisa_piutang);

            // 2. Simpan Riwayat Pembayaran Faktur
            $bayar = PembayaranFaktur::create([
                'no_kwitansi'   => $kwitansiNo,
                'faktur_id'     => $faktur->id,
                'tanggal_bayar' => $request->tanggal_bayar,
                'nominal_bayar' => $nominal,
                'metode_bayar'  => $request->metode_bayar,
                'tipe_bayar'    => $isLunas ? 'lunas_langsung' : 'cicilan_inkaso',
                'diterima_oleh' => $userId,
                'catatan'       => $request->catatan ?? ($isLunas ? 'Pelunasan Faktur ' . $faktur->no_faktur : 'Cicilan Tagihan Faktur ' . $faktur->no_faktur),
            ]);

            // 3. Update Faktur
            $faktur->total_terbayar = (float) $faktur->total_terbayar + $nominal;
            $faktur->sisa_piutang   = max(0, (float) $faktur->sisa_piutang - $nominal);
            if ($faktur->sisa_piutang <= 0) {
                $faktur->status = 'lunas';
                $faktur->status_bayar = 'lunas';
            } else {
                $faktur->status = 'cicilan';
                $faktur->status_bayar = 'sebagian';
            }
            $faktur->save();
            \App\Services\FakturSyncService::syncPaymentBackToSource($faktur);

            // 4. Jika Sirkulasi, sesuaikan Saldo Piutang Agen jika terdaftar
            if ($faktur->kategori === 'sirkulasi' && $faktur->customer) {
                $agen = Agen::where('nama_agen', 'like', '%' . $faktur->customer->nama_customer . '%')
                    ->orWhere('kode_agen', $faktur->customer->identitas)
                    ->first();
                if ($agen) {
                    $agen->saldo_piutang = max(0, (float) $agen->saldo_piutang - $nominal);
                    $agen->save();
                }
            }

            // 5. Catat Mutasi Kas Masuk ke Buku Kas (Treasury)
            $kategoriKas = 'Pelunasan Faktur ' . ucfirst($faktur->kategori);
            KasTransaksi::catatMutasi(
                'masuk',
                $kategoriKas,
                $nominal,
                'Pembayaran Faktur ' . $faktur->no_faktur . ' (' . ($faktur->customer->nama_customer ?? 'Umum') . ') - Kwitansi ' . $kwitansiNo,
                $bayar,
                $userId,
                $bayar->tanggal_bayar->toDateString()
            );

            $this->recordKasMasukForFakturPayment(
                $faktur,
                $bayar,
                $nominal,
                (string) $request->metode_bayar,
                $bayar->tanggal_bayar->toDateString(),
                (string) ($faktur->customer->nama_customer ?? 'Umum'),
                "Pembayaran Faktur {$faktur->no_faktur} ({$kwitansiNo})"
            );

            return back()->with('success', "Pembayaran Faktur {$faktur->no_faktur} sebesar Rp " . number_format($nominal, 0, ',', '.') . " berhasil dicatat dengan Kwitansi {$kwitansiNo}! Status faktur sekarang: " . strtoupper($faktur->status));
        });
    }

    /**
     * Update Pembagian Oplah Sirkulasi (Langganan, Eceran, Gratis, Retur).
     */
    public function updateOplah(Request $request, $id)
    {
        $faktur = Faktur::findOrFail($id);

        $request->validate([
            'langganan_eks' => 'nullable|integer|min:0',
            'eceran_eks'    => 'nullable|integer|min:0',
            'gratis_eks'    => 'nullable|integer|min:0',
            'retur_eks'     => 'nullable|integer|min:0',
            'retur_nominal' => 'nullable|numeric|min:0',
        ]);

        $langganan = (int) $request->input('langganan_eks', 0);
        $eceran    = (int) $request->input('eceran_eks', 0);
        $gratis    = (int) $request->input('gratis_eks', 0);
        $returEks  = (int) $request->input('retur_eks', 0);
        $returNom  = (float) $request->input('retur_nominal', 0);

        $faktur->langganan_eks = $langganan;
        $faktur->eceran_eks    = $eceran;
        $faktur->gratis_eks    = $gratis;
        $faktur->retur_eks     = $returEks;
        $faktur->retur_nominal = $returNom;

        // Update item rincian_biaya agar tersimpan sinkron
        if (!empty($faktur->rincian_biaya) && is_array($faktur->rincian_biaya)) {
            $rincian = $faktur->rincian_biaya;
            if (isset($rincian[0])) {
                $rincian[0]['langganan'] = $langganan;
                $rincian[0]['eceran']    = $eceran;
                $rincian[0]['gratis']    = $gratis;
                $totalQty = $langganan + $eceran;
                if ($totalQty > 0) {
                    $rincian[0]['qty'] = $totalQty;
                    $rincian[0]['subtotal'] = $totalQty * (float) ($rincian[0]['harga'] ?? 0);
                    $faktur->total_tagihan = $rincian[0]['subtotal'];
                    $faktur->sisa_piutang = max(0, $faktur->total_tagihan - $faktur->total_terbayar - $returNom);
                    if ($faktur->sisa_piutang <= 0) {
                        $faktur->status = 'lunas';
                    } elseif ($faktur->total_terbayar > 0) {
                        $faktur->status = 'cicilan';
                    } else {
                        $faktur->status = 'belum_bayar';
                    }
                }
            }
            $faktur->rincian_biaya = $rincian;
        }

        $faktur->save();

        return redirect()->route('keuangan.faktur.show', $faktur->id)->with('success', 'Rincian pembagian oplah koran (Langganan & Eceran) berhasil disimpan!');
    }

    /**
     * Cetak Lembar Order Transaksi Iklan (Sesuai Foto Slip Dokumen Dot-Matrix).
     */
    public function cetak($id)
    {
        $faktur = Faktur::with(['customer', 'creator', 'pembayaran'])->findOrFail($id);

        // Ambil data detail transaksi divisi jika ada
        $txKoran = TransaksiKoran::with('iklankoran')->where('nofakturkoran', $faktur->no_faktur)->first();
        $txOnline = TransaksiOnline::with('iklanonline')->where('nofakturonline', $faktur->no_faktur)->first();
        $txPriangan = TransaksiPriangan::with('iklanpriangan')->where('nofakturpriangan', $faktur->no_faktur)->first();

        return view('pages.keuangan.faktur.cetak', compact('faktur', 'txKoran', 'txOnline', 'txPriangan'));
    }

    /**
     * Cetak Surat Penugasan Penagihan Lapangan (Inkaso) untuk Faktur Piutang.
     * Mendukung 1 s/d maksimal 10 Faktur dalam 1 Surat Penugasan Inkaso.
     */
    public function cetakSuratTugas(Request $request, $id)
    {
        $fakturUtama = Faktur::with(['customer', 'creator'])->findOrFail($id);
        $namaPetugas = trim($request->input('petugas', ''));

        // Ambil daftar ID faktur dari parameter faktur_ids (comma-separated atau array), maksimal 10 faktur
        $rawIds = $request->input('faktur_ids', '');
        if (is_array($rawIds)) {
            $parsedIds = $rawIds;
        } elseif (is_string($rawIds) && trim($rawIds) !== '') {
            $parsedIds = explode(',', $rawIds);
        } else {
            $parsedIds = [$id];
        }

        $selectedIds = collect($parsedIds)
            ->map(fn ($v) => (int) trim((string) $v))
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->take(10)
            ->values();

        if ($selectedIds->isEmpty()) {
            $selectedIds = collect([(int) $id]);
        }

        $holdContext = $this->getAccountingHoldContext();
        if (app(AccountingService::class)->isFakturHeldByAccounting($fakturUtama, $holdContext)) {
            return redirect()->route('keuangan.faktur.index')->with('error', "Faktur {$fakturUtama->no_faktur} sedang ditahan sementara karena cut-off / kasir sedang dibuka oleh Accounting.");
        }

        $fakturs = $this->applyAccountingHoldGuard(
                Faktur::with(['customer', 'creator'])->whereIn('id', $selectedIds->all()),
                $holdContext
            )
            ->get()
            ->sortBy(fn ($f) => $selectedIds->search($f->id))
            ->values();

        if ($fakturs->isEmpty()) {
            $fakturs = collect([$fakturUtama]);
        }

        $faktur = $fakturs->first();

        // Daftar faktur piutang aktif yang tersedia untuk ditambahkan ke surat tugas ini (maks 10)
        $daftarFakturPiutang = $this->applyAccountingHoldGuard(
                Faktur::with('customer')
                    ->where('kategori', $faktur->kategori)
                    ->where('sisa_piutang', '>', 0),
                $holdContext
            )
            ->orderByDesc('tanggal_faktur')
            ->orderByDesc('id')
            ->take(60)
            ->get();

        return view('pages.keuangan.faktur.cetak-surat-tugas', compact(
            'faktur',
            'fakturs',
            'selectedIds',
            'daftarFakturPiutang',
            'namaPetugas'
        ));
    }

    /**
     * Cetak Laporan Rekap Pemutan Iklan Standar Dot-Matrix (Sesuai Foto Printout).
     */
    public function cetakRekap(Request $request)
    {
        $now = Carbon::now();
        $mode = $request->get('mode', 'tanggal'); // 'tanggal' atau 'bulan'
        $tahun = (int) $request->get('tahun', $now->year);
        $bulan = (int) $request->get('bulan', $now->month);
        $status = $request->get('status', 'keseluruhan');
        $dariTanggal = $request->get('dari_tanggal', $now->toDateString());
        $sampaiTanggal = $request->get('sampai_tanggal', $now->toDateString());

        $query = $this->applyAccountingHoldGuard(Faktur::with('customer')->where('kategori', 'iklan'));

        if ($mode === 'tanggal') {
            $query->whereBetween('tanggal_faktur', [$dariTanggal, $sampaiTanggal]);
            $periodeJudul = Carbon::parse($dariTanggal)->translatedFormat('l / d-m-Y');
            if ($dariTanggal !== $sampaiTanggal) {
                $periodeJudul = Carbon::parse($dariTanggal)->format('d/m/Y') . ' s/d ' . Carbon::parse($sampaiTanggal)->format('d/m/Y');
            }
        } else {
            $query->whereYear('tanggal_faktur', $tahun)->whereMonth('tanggal_faktur', $bulan);
            $namaBulan = Carbon::create()->month($bulan)->translatedFormat('F');
            $periodeJudul = "BULAN {$namaBulan} {$tahun}";
        }

        if ($status === 'lunas') {
            $query->where('status', 'lunas');
            $statusJudul = 'LUNAS';
        } elseif ($status === 'belum_lunas') {
            $query->where('status', '!=', 'lunas');
            $statusJudul = 'BELUM LUNAS (PIUTANG)';
        } else {
            $statusJudul = 'KESELURUHAN';
        }

        $fakturs = $query->with(['customer', 'pembayaran'])->orderBy('tanggal_faktur')->get();

        $totalBrutto   = 0;
        $totalReduksi  = 0;
        $totalNetto    = 0;
        $totalPpn      = 0;
        $totalMaterai  = 0;
        $totalBayar    = (float) $fakturs->sum('total_terbayar');
        $totalKoreksi  = 0;
        $totalSisa     = (float) $fakturs->sum('sisa_piutang');
        $totalTagihan  = (float) $fakturs->sum('total_tagihan');

        foreach ($fakturs as $f) {
            $txK = $f->transaksiKoran;
            $brutto = (float) ($f->brutto > 0 ? $f->brutto : ($txK?->brutto_transaksikoran ?? $f->total_tagihan));
            $reduksi = (float) ($f->diskon_nominal > 0 ? $f->diskon_nominal : ($txK?->diskon_transaksikoran ?? 0));
            $netto = (float) ($f->netto > 0 ? $f->netto : ($txK?->netto_transaksikoran ?? max(0, $brutto - $reduksi)));
            $ppn = (float) ($f->ppn_nominal > 0 ? $f->ppn_nominal : ($txK?->ppn_transaksikoran ?? 0));
            $materai = (float) ($f->materai > 0 ? $f->materai : ($txK?->materai_transaksikoran ?? 0));

            $tglMuat = $txK?->tanggal_muatkoran;
            $f->calc_tgl_muat = $tglMuat ? Carbon::parse($tglMuat)->format('d-m-Y') : ($f->tanggal_faktur ? $f->tanggal_faktur->format('d-m-Y') : date('d-m-Y'));
            $f->calc_kwitansi = $f->pembayaran?->first()?->no_kwitansi ?? ('KW' . str_pad($f->id, 5, '0', STR_PAD_LEFT));
            $f->calc_no_perkiraan = $txK?->identitas ?? ($f->customer?->identitas ?? ('1.00.04.01.01.01.' . str_pad($f->customer_id ?? 1, 5, '0', STR_PAD_LEFT)));
            $f->calc_brutto = $brutto;
            $f->calc_reduksi = $reduksi;
            $f->calc_netto = $netto;
            $f->calc_ppn = $ppn;
            $f->calc_materai = $materai;

            $totalBrutto += $brutto;
            $totalReduksi += $reduksi;
            $totalNetto += $netto;
            $totalPpn += $ppn;
            $totalMaterai += $materai;
        }

        return view('pages.keuangan.faktur.cetak-rekap', compact(
            'fakturs',
            'periodeJudul',
            'statusJudul',
            'totalBrutto',
            'totalReduksi',
            'totalNetto',
            'totalPpn',
            'totalMaterai',
            'totalBayar',
            'totalKoreksi',
            'totalSisa',
            'totalTagihan'
        ));
    }

    /**
     * API Pencarian Data Transaksi Divisi Iklan (Kompatibilitas).
     */
    public function cariFakturIklan(Request $request)
    {
        $noFaktur = trim((string) $request->get('no_faktur', ''));
        if ($noFaktur === '') {
            return response()->json([
                'success' => false,
                'message' => 'Masukkan nomor faktur iklan yang ingin dicari.',
            ], 200);
        }

        $existingFaktur = $this->applyAccountingHoldGuard(
            Faktur::with('customer')->where('no_faktur', $noFaktur)
        )->first();

        $txKoran = TransaksiKoran::with('iklankoran')->where('nofakturkoran', $noFaktur)->first();
        $txOnline = $txKoran ? null : TransaksiOnline::with('iklanonline')->where('nofakturonline', $noFaktur)->first();
        $txPriangan = ($txKoran || $txOnline) ? null : TransaksiPriangan::with('iklanpriangan')->where('nofakturpriangan', $noFaktur)->first();

        $buildPayload = function (
            string $media,
            string $nomor,
            string $namaPemasang,
            ?string $salesNama,
            $tanggal,
            float $tagihan,
            float $bayar,
            float $piutang,
            string $itemName,
            ?string $catatan
        ) use ($existingFaktur) {
            $cust = Customer::where('nama_customer', $namaPemasang)->first();
            $tglCarbon = $tanggal ? Carbon::parse($tanggal) : Carbon::today();

            return response()->json([
                'success'            => true,
                'media'              => $media,
                'no_faktur'          => $nomor,
                'customer_id'        => $cust?->id ?? $existingFaktur?->customer_id,
                'nama_customer'      => $namaPemasang,
                'sales_nama'         => $salesNama ?? '',
                'tanggal_faktur'     => $tglCarbon->format('Y-m-d'),
                'jatuh_tempo'        => $tglCarbon->copy()->addDays(14)->format('Y-m-d'),
                'items'              => [[
                    'nama'     => $itemName,
                    'qty'      => 1,
                    'harga'    => $tagihan,
                    'subtotal' => $tagihan,
                ]],
                'tipe_pembayaran'    => $piutang <= 0 ? 'lunas_langsung' : 'cicilan_tempo',
                'nominal_dp'         => $bayar,
                'total_tagihan'      => $tagihan,
                'catatan'            => $catatan ?? "Tarik otomatis dari Transaksi {$media} ({$nomor})",
                'already_registered' => (bool) $existingFaktur,
                'registered_no'      => $existingFaktur?->no_faktur,
                'data'               => $existingFaktur,
            ]);
        };

        if ($txKoran) {
            return $buildPayload(
                'Koran',
                $txKoran->nofakturkoran,
                (string) ($txKoran->nama_pemasangkoran ?? 'UMUM'),
                $txKoran->sales_iklankoran,
                $txKoran->tanggal_transaksikoran,
                (float) $txKoran->totaltagihan_transaksikoran,
                (float) $txKoran->jumlahbayar_transaksikoran,
                (float) $txKoran->piutang_transaksikoran,
                $txKoran->iklankoran->nama_jenis ?? 'Iklan Koran Cetak',
                $txKoran->materi_iklan ?? null
            );
        }

        if ($txOnline) {
            return $buildPayload(
                'Online',
                $txOnline->nofakturonline,
                (string) ($txOnline->nama_pemasangonline ?? 'UMUM'),
                $txOnline->sales_iklanonline,
                $txOnline->tanggal_transaksionline,
                (float) $txOnline->totaltagihan_transaksionline,
                (float) $txOnline->jumlahbayar_transaksionline,
                (float) $txOnline->piutang_transaksionline,
                $txOnline->iklanonline->nama_jenis ?? 'Iklan Media Online',
                null
            );
        }

        if ($txPriangan) {
            return $buildPayload(
                'Priangan TV',
                $txPriangan->nofakturpriangan,
                (string) ($txPriangan->nama_pemasangpriangan ?? 'UMUM'),
                $txPriangan->sales_iklanpriangan,
                $txPriangan->tanggal_transaksipriangan,
                (float) $txPriangan->totaltagihan_transaksipriangan,
                (float) $txPriangan->jumlahbayar_transaksipriangan,
                (float) $txPriangan->piutang_transaksipriangan,
                $txPriangan->iklanpriangan->nama_jenis ?? 'Iklan Priangan TV',
                null
            );
        }

        if ($existingFaktur) {
            return response()->json([
                'success'            => true,
                'media'              => ucfirst((string) $existingFaktur->kategori),
                'no_faktur'          => $existingFaktur->no_faktur,
                'customer_id'        => $existingFaktur->customer_id,
                'nama_customer'      => $existingFaktur->customer?->nama_customer ?? 'UMUM',
                'tanggal_faktur'     => optional($existingFaktur->tanggal_faktur)->format('Y-m-d') ?? Carbon::today()->format('Y-m-d'),
                'jatuh_tempo'        => optional($existingFaktur->jatuh_tempo)->format('Y-m-d') ?? Carbon::today()->addDays(14)->format('Y-m-d'),
                'items'              => is_array($existingFaktur->rincian_biaya) ? $existingFaktur->rincian_biaya : [],
                'tipe_pembayaran'    => $existingFaktur->sisa_piutang <= 0 ? 'lunas_langsung' : 'cicilan_tempo',
                'nominal_dp'         => (float) $existingFaktur->total_terbayar,
                'total_tagihan'      => (float) $existingFaktur->total_tagihan,
                'already_registered' => true,
                'registered_no'      => $existingFaktur->no_faktur,
                'data'               => $existingFaktur,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Faktur tidak ditemukan atau sedang dibuka oleh Accounting.',
        ], 404);
    }

    // =========================================================================
    // SUBMODUL FAKTUR SIRKULASI (SESUAI MENU DOS faktur1.exe > SIRKULASI)
    // 1. FAKTUR SIRKULASI KESELURUHAN
    // 2. FAKTUR SIRKULASI SUSULAN
    // 3. REKAP FAKTUR SIRKULASI
    // 4. FAKTUR INSIDENTIL
    // =========================================================================

    /**
     * 1. FAKTUR SIRKULASI KESELURUHAN (Sesuai Menu DOS faktur1.exe)
     */
    public function sirkulasiIndex(Request $request)
    {
        $holdContext = $this->getAccountingHoldContext();
        $query = \App\Models\JurnalUmum::applyPostedGlFilter(
            $this->applyAccountingHoldGuard(
                Faktur::with(['customer', 'creator', 'penugasanAktif.petugas'])
                    ->where('kategori', 'sirkulasi')
                    ->where('is_pulled_akuntansi', true),
                $holdContext
            ),
            'faktur.no_faktur',
            'JP_S'
        );

        // Filter Status Pembayaran
        if ($request->filled('status') && in_array($request->status, ['belum_bayar', 'cicilan', 'lunas'])) {
            $query->where('status', $request->status);
        }

        // Filter Tipe Faktur
        if ($request->filled('tipe_faktur') && in_array($request->tipe_faktur, ['reguler', 'susulan', 'insidentil'])) {
            $query->where('tipe_faktur', $request->tipe_faktur);
        }

        // Filter Rentang Tanggal
        if ($request->filled('dari_tanggal')) {
            $query->whereDate('tanggal_faktur', '>=', $request->dari_tanggal);
        }
        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('tanggal_faktur', '<=', $request->sampai_tanggal);
        }

        // Pencarian No. Faktur atau Nama Agen/Loper
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('no_faktur', 'like', "%{$q}%")
                    ->orWhereHas('customer', function ($c) use ($q) {
                        $c->where('nama_customer', 'like', "%{$q}%");
                    });
            });
        }

        $fakturs = $query->latest('tanggal_faktur')->latest('id')->paginate(12)->withQueryString();
        $installmentMap = app(AccountingService::class)->buildFakturInstallmentMap(
            $fakturs->pluck('no_faktur')->all()
        );

        $baseSirkulasi = \App\Models\JurnalUmum::applyPostedGlFilter(
            $this->applyAccountingHoldGuard(
                Faktur::where('kategori', 'sirkulasi')->where('is_pulled_akuntansi', true),
                $holdContext
            ),
            'faktur.no_faktur',
            'JP_S'
        );
        $totalSirkulasiCount    = (clone $baseSirkulasi)->count();
        $totalSirkulasiTagihan  = (float) (clone $baseSirkulasi)->sum('total_tagihan');
        $totalSirkulasiTerbayar = (float) (clone $baseSirkulasi)->sum('total_terbayar');
        $totalSirkulasiPiutang  = (float) (clone $baseSirkulasi)->sum('sisa_piutang');
        $lunasCount             = (clone $baseSirkulasi)->where('status', 'lunas')->count();
        $piutangCount           = (clone $baseSirkulasi)->where('status', '!=', 'lunas')->count();
        $susulanCount           = (clone $baseSirkulasi)->where('tipe_faktur', 'susulan')->count();
        $insidentilCount        = (clone $baseSirkulasi)->where('tipe_faktur', 'insidentil')->count();

        $heldOpenDates = $holdContext['held_dates'];

        return view('pages.keuangan.faktur.sirkulasi.index', compact(
            'fakturs',
            'totalSirkulasiCount',
            'totalSirkulasiTagihan',
            'totalSirkulasiTerbayar',
            'totalSirkulasiPiutang',
            'lunasCount',
            'piutangCount',
            'susulanCount',
            'insidentilCount',
            'heldOpenDates',
            'installmentMap'
        ));
    }

    /**
     * 2. FAKTUR SIRKULASI SUSULAN (Oplah Tambahan / Kiriman Susulan di Luar Jatah Rutin)
     */
    public function sirkulasiSusulan(Request $request)
    {
        $holdContext = $this->getAccountingHoldContext();
        $query = $this->applyAccountingHoldGuard(
            Faktur::with(['customer', 'creator', 'penugasanAktif.petugas'])
                ->where('kategori', 'sirkulasi')
                ->where('tipe_faktur', 'susulan'),
            $holdContext
        );

        if ($request->filled('status') && in_array($request->status, ['belum_bayar', 'cicilan', 'lunas'])) {
            $query->where('status', $request->status);
        }

        if ($request->filled('dari_tanggal')) {
            $query->whereDate('tanggal_faktur', '>=', $request->dari_tanggal);
        }
        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('tanggal_faktur', '<=', $request->sampai_tanggal);
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('no_faktur', 'like', "%{$q}%")
                    ->orWhereHas('customer', function ($c) use ($q) {
                        $c->where('nama_customer', 'like', "%{$q}%");
                    });
            });
        }

        $fakturs = $query->latest('tanggal_faktur')->latest('id')->paginate(12)->withQueryString();
        $installmentMap = app(AccountingService::class)->buildFakturInstallmentMap(
            $fakturs->pluck('no_faktur')->all()
        );

        $baseSusulan = $this->applyAccountingHoldGuard(
            Faktur::where('kategori', 'sirkulasi')->where('tipe_faktur', 'susulan'),
            $holdContext
        );
        $totalSusulanCount    = (clone $baseSusulan)->count();
        $totalSusulanTagihan  = (float) (clone $baseSusulan)->sum('total_tagihan');
        $totalSusulanTerbayar = (float) (clone $baseSusulan)->sum('total_terbayar');
        $totalSusulanPiutang  = (float) (clone $baseSusulan)->sum('sisa_piutang');
        $heldOpenDates        = $holdContext['held_dates'];

        return view('pages.keuangan.faktur.sirkulasi.susulan', compact(
            'fakturs',
            'installmentMap',
            'totalSusulanCount',
            'totalSusulanTagihan',
            'totalSusulanTerbayar',
            'totalSusulanPiutang',
            'heldOpenDates'
        ));
    }

    /**
     * 3. REKAP FAKTUR SIRKULASI (per Tanggal & per Bulan)
     */
    public function sirkulasiRekap(Request $request)
    {
        $holdContext = $this->getAccountingHoldContext();
        $heldOpenDates = $holdContext['held_dates'];
        $mode = $request->get('mode', 'agen'); // 'agen' (default), 'bulan', 'tanggal'
        $now = Carbon::now();
        $tahun = (int) $request->get('tahun', $now->year);
        $bulan = (int) $request->get('bulan', $now->month);
        $wilayahFilter = $request->get('wilayah');
        $q = trim($request->get('q', ''));

        // =========================================================================
        // MODE 1: REKAP BULANAN PER AGEN & OPLAH SIRKULASI (FORMULA BU ULFA)
        // Rumus Keuangan: Saldo Akhir = Saldo Awal + Penjualan - Pembayaran - Retur
        // =========================================================================
        if ($mode === 'agen') {
            $startDate = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth()->toDateString();
            $endDate = Carbon::createFromDate($tahun, $bulan, 1)->endOfMonth()->toDateString();

            $customersQuery = Customer::where(function ($sub) {
                $sub->where('tipe', 'sirkulasi')
                    ->orWhereHas('fakturs', function ($f) {
                        $f->where('kategori', 'sirkulasi');
                    });
            });

            if ($q !== '') {
                $customersQuery->where('nama_customer', 'like', "%{$q}%");
            }

            if ($wilayahFilter) {
                $customersQuery->where(function ($w) use ($wilayahFilter) {
                    $w->where('kota', $wilayahFilter)
                      ->orWhere('alamat', 'like', "%{$wilayahFilter}%");
                });
            }

            $customers = $customersQuery->orderBy('nama_customer')->get();

            $rekapAgen = [];
            foreach ($customers as $c) {
                $faktursBulanIni = $this->applyAccountingHoldGuard(
                    Faktur::where('customer_id', $c->id)
                        ->where('kategori', 'sirkulasi')
                        ->whereBetween('tanggal_faktur', [$startDate, $endDate]),
                    $holdContext
                )->get();

                // Saldo Awal (semua faktur sebelum bulan ini yang belum lunas)
                $faktursSebelumnya = $this->applyAccountingHoldGuard(
                    Faktur::where('customer_id', $c->id)
                        ->where('kategori', 'sirkulasi')
                        ->where('tanggal_faktur', '<', $startDate),
                    $holdContext
                )->get();
                $saldoAwal = (float) $faktursSebelumnya->sum('sisa_piutang');

                // Komponen Oplah
                $langgananEks = (int) $faktursBulanIni->sum('langganan_eks');
                $eceranEks = (int) $faktursBulanIni->sum('eceran_eks');
                $gratisEks = (int) $faktursBulanIni->sum('gratis_eks');

                if ($langgananEks === 0 && $eceranEks === 0 && $faktursBulanIni->isNotEmpty()) {
                    foreach ($faktursBulanIni as $fb) {
                        $qty = 0;
                        if (!empty($fb->rincian_biaya) && is_array($fb->rincian_biaya)) {
                            foreach ($fb->rincian_biaya as $rb) {
                                $qty += (int) ($rb['qty'] ?? 0);
                            }
                        }
                        if ($qty > 0) {
                            $langgananEks += (int) round($qty * 0.75);
                            $eceranEks += (int) round($qty * 0.22);
                            $gratisEks += (int) round($qty * 0.03);
                        }
                    }
                }
                $totalOplahEks = $langgananEks + $eceranEks + $gratisEks;

                $penjualanBulanIni = (float) $faktursBulanIni->sum('total_tagihan');

                // Pembayaran di bulan ini (bisa dari faktur bulan ini maupun pembayaran cicilan kasir/inkaso di periode ini)
                $fakturIdsAll = $this->applyAccountingHoldGuard(
                Faktur::where('customer_id', $c->id)->where('kategori', 'sirkulasi'),
                $holdContext
            )->pluck('id');
                $pembayaranPeriodik = PembayaranFaktur::whereIn('faktur_id', $fakturIdsAll)
                    ->whereBetween('tanggal_bayar', [$startDate, $endDate])
                    ->sum('nominal_bayar');
                $kasMasukPeriodik = KasMasuk::where(function($km) use ($c) {
                        $km->where(function($sub) use ($c) {
                            $sub->where('ref_id', $c->id)->where('ref_type', 'agen_sirkulasi');
                        })->orWhere('terima_dari', 'like', "%{$c->nama_customer}%");
                    })
                    ->whereBetween('tanggal_terima', [$startDate, $endDate])
                    ->sum('jumlah_dibayar');
                $pembayaranBulanIni = max((float)$pembayaranPeriodik, (float)$kasMasukPeriodik, (float)$faktursBulanIni->sum('total_terbayar'));

                $returNominal = (float) $faktursBulanIni->sum('retur_nominal');
                $returEks = (int) $faktursBulanIni->sum('retur_eks');

                // Formula Bu Ulfa: Saldo Akhir = Saldo Awal + Penjualan - Pembayaran - Retur
                $saldoAkhir = max(0, $saldoAwal + $penjualanBulanIni - $pembayaranBulanIni - $returNominal);

                if ($faktursBulanIni->isNotEmpty() || $saldoAwal > 0) {
                    $rekapAgen[] = (object) [
                        'customer'        => $c,
                        'wilayah'         => $c->kota ?: ($c->alamat ? (str_contains(strtolower($c->alamat), 'tasik') ? 'Kota Tasikmalaya' : (str_contains(strtolower($c->alamat), 'ciamis') ? 'Kab. Ciamis' : (str_contains(strtolower($c->alamat), 'garut') ? 'Kab. Garut' : 'Wilayah Priangan'))) : 'Kota Tasikmalaya'),
                        'langganan_eks'   => $langgananEks,
                        'eceran_eks'      => $eceranEks,
                        'gratis_eks'      => $gratisEks,
                        'total_oplah_eks' => $totalOplahEks,
                        'retur_eks'       => $returEks,
                        'saldo_awal'      => $saldoAwal,
                        'penjualan'       => $penjualanBulanIni,
                        'pembayaran'      => $pembayaranBulanIni,
                        'retur_nominal'   => $returNominal,
                        'saldo_akhir'     => $saldoAkhir,
                        'status'          => $saldoAkhir <= 0 ? 'lunas' : 'piutang',
                    ];
                }
            }

            $rekapData = collect($rekapAgen);
            $grandTagihan  = (float) $rekapData->sum('penjualan');
            $grandTerbayar = (float) $rekapData->sum('pembayaran');
            $grandPiutang  = (float) $rekapData->sum('saldo_akhir');
            $grandFaktur   = (int) $rekapData->count();
            $daftarWilayah = ['Kota Tasikmalaya', 'Kab. Tasikmalaya', 'Kab. Ciamis', 'Kota Banjar', 'Kab. Garut', 'Kab. Pangandaran', 'Kab. Sumedang'];

            return view('pages.keuangan.faktur.sirkulasi.rekap', compact(
                'mode',
                'tahun',
                'bulan',
                'wilayahFilter',
                'daftarWilayah',
                'rekapData',
                'grandTagihan',
                'grandTerbayar',
                'grandPiutang',
                'grandFaktur',
                'q',
                'heldOpenDates'
            ));
        }

        // =========================================================================
        // MODE 2: REKAP BULANAN (12 BULAN)
        // =========================================================================
        if ($mode === 'bulan') {
            $rekapData = $this->applyAccountingHoldGuard(Faktur::selectRaw("
                MONTH(tanggal_faktur) as bulan,
                COUNT(*) as total_faktur,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang,
                SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END) as jumlah_lunas,
                SUM(CASE WHEN status != 'lunas' THEN 1 ELSE 0 END) as jumlah_piutang,
                SUM(CASE WHEN tipe_faktur = 'susulan' THEN 1 ELSE 0 END) as total_susulan,
                SUM(CASE WHEN tipe_faktur = 'insidentil' THEN 1 ELSE 0 END) as total_insidentil
            ")
            ->where('kategori', 'sirkulasi')
            ->whereYear('tanggal_faktur', $tahun), $holdContext)
            ->groupBy(DB::raw("MONTH(tanggal_faktur)"))
            ->orderBy('bulan')
            ->get();

            $grandTagihan  = (float) $rekapData->sum('total_tagihan');
            $grandTerbayar = (float) $rekapData->sum('total_terbayar');
            $grandPiutang  = (float) $rekapData->sum('total_piutang');
            $grandFaktur   = (int) $rekapData->sum('total_faktur');

            return view('pages.keuangan.faktur.sirkulasi.rekap', compact(
                'mode',
                'tahun',
                'bulan',
                'rekapData',
                'grandTagihan',
                'grandTerbayar',
                'grandPiutang',
                'grandFaktur',
                'heldOpenDates'
            ));
        }

        // =========================================================================
        // MODE 3: REKAP HARIAN (PER TANGGAL)
        // =========================================================================
        $dariTanggal   = $request->get('dari_tanggal', $now->copy()->startOfMonth()->toDateString());
        $sampaiTanggal = $request->get('sampai_tanggal', $now->copy()->endOfMonth()->toDateString());

        $rekapData = $this->applyAccountingHoldGuard(Faktur::selectRaw("
            tanggal_faktur,
            COUNT(*) as total_faktur,
            SUM(total_tagihan) as total_tagihan,
            SUM(total_terbayar) as total_terbayar,
            SUM(sisa_piutang) as total_piutang,
            SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END) as jumlah_lunas,
            SUM(CASE WHEN status != 'lunas' THEN 1 ELSE 0 END) as jumlah_piutang,
            SUM(CASE WHEN tipe_faktur = 'susulan' THEN 1 ELSE 0 END) as total_susulan,
            SUM(CASE WHEN tipe_faktur = 'insidentil' THEN 1 ELSE 0 END) as total_insidentil
        ")
        ->where('kategori', 'sirkulasi')
        ->whereBetween('tanggal_faktur', [$dariTanggal, $sampaiTanggal]), $holdContext)
        ->groupBy('tanggal_faktur')
        ->orderByDesc('tanggal_faktur')
        ->get();

        $grandTagihan  = (float) $rekapData->sum('total_tagihan');
        $grandTerbayar = (float) $rekapData->sum('total_terbayar');
        $grandPiutang  = (float) $rekapData->sum('total_piutang');
        $grandFaktur   = (int) $rekapData->sum('total_faktur');

        return view('pages.keuangan.faktur.sirkulasi.rekap', compact(
            'mode',
            'tahun',
            'bulan',
            'dariTanggal',
            'sampaiTanggal',
            'rekapData',
            'grandTagihan',
            'grandTerbayar',
            'grandPiutang',
            'grandFaktur',
            'heldOpenDates'
        ));
    }

    /**
     * Cetak Lembar Rekapitulasi Faktur Sirkulasi.
     */
    public function cetakRekapSirkulasi(Request $request)
    {
        $holdContext = $this->getAccountingHoldContext();
        $mode = $request->get('mode', 'agen');
        $now = Carbon::now();
        $tahun = (int) $request->get('tahun', $now->year);
        $bulan = (int) $request->get('bulan', $now->month);
        $wilayahFilter = $request->get('wilayah');

        if ($mode === 'agen') {
            $startDate = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth()->toDateString();
            $endDate = Carbon::createFromDate($tahun, $bulan, 1)->endOfMonth()->toDateString();

            $customers = Customer::where('tipe', 'sirkulasi')
                ->orWhereHas('fakturs', fn($f) => $f->where('kategori', 'sirkulasi'))
                ->orderBy('nama_customer')
                ->get();

            $rekapAgen = [];
            foreach ($customers as $c) {
                $faktursBulanIni = $this->applyAccountingHoldGuard(
                    Faktur::where('customer_id', $c->id)
                        ->where('kategori', 'sirkulasi')
                        ->whereBetween('tanggal_faktur', [$startDate, $endDate]),
                    $holdContext
                )->get();

                $faktursSebelumnya = $this->applyAccountingHoldGuard(
                    Faktur::where('customer_id', $c->id)
                        ->where('kategori', 'sirkulasi')
                        ->where('tanggal_faktur', '<', $startDate),
                    $holdContext
                )->get();
                $saldoAwal = (float) $faktursSebelumnya->sum('sisa_piutang');

                $langgananEks = (int) $faktursBulanIni->sum('langganan_eks');
                $eceranEks = (int) $faktursBulanIni->sum('eceran_eks');
                $gratisEks = (int) $faktursBulanIni->sum('gratis_eks');

                if ($langgananEks === 0 && $eceranEks === 0 && $faktursBulanIni->isNotEmpty()) {
                    foreach ($faktursBulanIni as $fb) {
                        $qty = 0;
                        if (!empty($fb->rincian_biaya) && is_array($fb->rincian_biaya)) {
                            foreach ($fb->rincian_biaya as $rb) {
                                $qty += (int) ($rb['qty'] ?? 0);
                            }
                        }
                        if ($qty > 0) {
                            $langgananEks += (int) round($qty * 0.75);
                            $eceranEks += (int) round($qty * 0.22);
                            $gratisEks += (int) round($qty * 0.03);
                        }
                    }
                }

                $penjualan = (float) $faktursBulanIni->sum('total_tagihan');
                $pembayaran = (float) $faktursBulanIni->sum('total_terbayar');
                $retur = (float) $faktursBulanIni->sum('retur_nominal');
                $saldoAkhir = max(0, $saldoAwal + $penjualan - $pembayaran - $retur);

                if ($faktursBulanIni->isNotEmpty() || $saldoAwal > 0) {
                    $rekapAgen[] = (object) [
                        'customer'        => $c,
                        'wilayah'         => $c->kota ?: 'Kota Tasikmalaya',
                        'langganan_eks'   => $langgananEks,
                        'eceran_eks'      => $eceranEks,
                        'gratis_eks'      => $gratisEks,
                        'total_oplah_eks' => $langgananEks + $eceranEks + $gratisEks,
                        'saldo_awal'      => $saldoAwal,
                        'penjualan'       => $penjualan,
                        'pembayaran'      => $pembayaran,
                        'retur_nominal'   => $retur,
                        'saldo_akhir'     => $saldoAkhir,
                    ];
                }
            }

            $rekapData = collect($rekapAgen);
            if ($wilayahFilter) {
                $rekapData = $rekapData->filter(fn($item) => stripos($item->wilayah, $wilayahFilter) !== false || stripos($item->customer->kota ?? '', $wilayahFilter) !== false);
            }
            $namaBulan = Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('F');
            $periodeJudul = "Bulan {$namaBulan} {$tahun}" . ($wilayahFilter ? " - Wilayah: {$wilayahFilter}" : "");

            $grandSaldoAwal = (float) $rekapData->sum('saldo_awal');
            $grandPenjualan = (float) $rekapData->sum('penjualan');
            $grandPembayaran = (float) $rekapData->sum('pembayaran');
            $grandRetur = (float) $rekapData->sum('retur_nominal');
            $grandSaldoAkhir = (float) $rekapData->sum('saldo_akhir');
            $grandTotalOplah = (int) $rekapData->sum('total_oplah_eks');

            return view('pages.keuangan.faktur.sirkulasi.cetak-rekap', compact(
                'mode',
                'periodeJudul',
                'rekapData',
                'tahun',
                'bulan',
                'wilayahFilter',
                'grandSaldoAwal',
                'grandPenjualan',
                'grandPembayaran',
                'grandRetur',
                'grandSaldoAkhir',
                'grandTotalOplah'
            ));
        }

        if ($mode === 'bulan') {
            $rekapData = Faktur::selectRaw("
                MONTH(tanggal_faktur) as bulan,
                COUNT(*) as total_faktur,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang,
                SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END) as jumlah_lunas,
                SUM(CASE WHEN status != 'lunas' THEN 1 ELSE 0 END) as jumlah_piutang,
                SUM(CASE WHEN tipe_faktur = 'susulan' THEN 1 ELSE 0 END) as total_susulan,
                SUM(CASE WHEN tipe_faktur = 'insidentil' THEN 1 ELSE 0 END) as total_insidentil
            ")
            ->where('kategori', 'sirkulasi')
            ->whereYear('tanggal_faktur', $tahun)
            ->groupBy(DB::raw("MONTH(tanggal_faktur)"))
            ->orderBy('bulan')
            ->get();

            $periodeJudul = "Tahun {$tahun}";
        } else {
            $dariTanggal   = $request->get('dari_tanggal', $now->copy()->startOfMonth()->toDateString());
            $sampaiTanggal = $request->get('sampai_tanggal', $now->copy()->endOfMonth()->toDateString());

            $rekapData = Faktur::selectRaw("
                tanggal_faktur,
                COUNT(*) as total_faktur,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang,
                SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END) as jumlah_lunas,
                SUM(CASE WHEN status != 'lunas' THEN 1 ELSE 0 END) as jumlah_piutang,
                SUM(CASE WHEN tipe_faktur = 'susulan' THEN 1 ELSE 0 END) as total_susulan,
                SUM(CASE WHEN tipe_faktur = 'insidentil' THEN 1 ELSE 0 END) as total_insidentil
            ")
            ->where('kategori', 'sirkulasi')
            ->whereBetween('tanggal_faktur', [$dariTanggal, $sampaiTanggal])
            ->groupBy('tanggal_faktur')
            ->orderBy('tanggal_faktur')
            ->get();

            $periodeJudul = Carbon::parse($dariTanggal)->translatedFormat('d F Y') . ' s/d ' . Carbon::parse($sampaiTanggal)->translatedFormat('d F Y');
        }

        $grandTagihan  = (float) $rekapData->sum('total_tagihan');
        $grandTerbayar = (float) $rekapData->sum('total_terbayar');
        $grandPiutang  = (float) $rekapData->sum('total_piutang');
        $grandFaktur   = (int) $rekapData->sum('total_faktur');

        return view('pages.keuangan.faktur.sirkulasi.cetak-rekap', compact(
            'mode',
            'periodeJudul',
            'rekapData',
            'grandTagihan',
            'grandTerbayar',
            'grandPiutang',
            'grandFaktur'
        ));
    }

    /**
     * 4. FAKTUR SIRKULASI INSIDENTIL (Eceran Langsung / Pembelian Borongan Acara / Event / Dinas)
     */
    public function sirkulasiInsidentil(Request $request)
    {
        $holdContext = $this->getAccountingHoldContext();
        $query = $this->applyAccountingHoldGuard(
            Faktur::with(['customer', 'creator', 'penugasanAktif.petugas'])
                ->where('kategori', 'sirkulasi')
                ->where('tipe_faktur', 'insidentil'),
            $holdContext
        );

        if ($request->filled('status') && in_array($request->status, ['belum_bayar', 'cicilan', 'lunas'])) {
            $query->where('status', $request->status);
        }

        if ($request->filled('dari_tanggal')) {
            $query->whereDate('tanggal_faktur', '>=', $request->dari_tanggal);
        }
        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('tanggal_faktur', '<=', $request->sampai_tanggal);
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('no_faktur', 'like', "%{$q}%")
                    ->orWhereHas('customer', function ($c) use ($q) {
                        $c->where('nama_customer', 'like', "%{$q}%");
                    });
            });
        }

        $fakturs = $query->latest('tanggal_faktur')->latest('id')->paginate(12)->withQueryString();
        $installmentMap = app(AccountingService::class)->buildFakturInstallmentMap(
            $fakturs->pluck('no_faktur')->all()
        );

        $baseInsidentil = $this->applyAccountingHoldGuard(
            Faktur::where('kategori', 'sirkulasi')->where('tipe_faktur', 'insidentil'),
            $holdContext
        );
        $totalInsidentilCount    = (clone $baseInsidentil)->count();
        $totalInsidentilTagihan  = (float) (clone $baseInsidentil)->sum('total_tagihan');
        $totalInsidentilTerbayar = (float) (clone $baseInsidentil)->sum('total_terbayar');
        $totalInsidentilPiutang  = (float) (clone $baseInsidentil)->sum('sisa_piutang');
        $heldOpenDates           = $holdContext['held_dates'];

        return view('pages.keuangan.faktur.sirkulasi.insidentil', compact(
            'fakturs',
            'totalInsidentilCount',
            'totalInsidentilTagihan',
            'totalInsidentilTerbayar',
            'totalInsidentilPiutang',
            'heldOpenDates'
        ));
    }

    /**
     * Submodul Stock Opname Faktur Iklan (DOS faktur1.exe > STOCK OPNAME)
     * Menyediakan 7 Laporan Resmi Sesuai Permintaan:
     * 1. Per AE / Bulan (per_ae_bulan)
     * 2. Per AE / Tahun (per_ae_tahun)
     * 3. Rekap AE / Bulan (rekap_ae_bulan)
     * 4. Rekap AE / Tahun (rekap_ae_tahun)
     * 5. Per Bulan (per_bulan)
     * 6. Per Tahun (per_tahun)
     * 7. Per Pemasang (per_pemasang)
     */
    public function stokOpname(Request $request)
    {
        $now = Carbon::now();
        $allowedTabs = [
            'per_ae_bulan',
            'per_ae_tahun',
            'rekap_ae_bulan',
            'rekap_ae_tahun',
            'per_bulan',
            'per_tahun',
            'per_pemasang',
        ];

        $tab = $request->get('tab', 'per_ae_bulan');
        if (!in_array($tab, $allowedTabs)) {
            $tab = 'per_ae_bulan';
        }

        $tahun = (int) $request->get('tahun', $now->year);
        $bulan = $request->filled('bulan') && $request->bulan !== '' ? (int) $request->bulan : $now->month;

        // Ambil daftar Account Executive (AE) / Sales Iklan unik dari database
        $listAE = Faktur::where('kategori', 'iklan')
            ->whereNotNull('sales_nama')
            ->where('sales_nama', '!=', '')
            ->distinct()
            ->pluck('sales_nama')
            ->toArray();

        try {
            $salesKoran = DB::table('transaksikoran')->whereNotNull('sales_iklankoran')->where('sales_iklankoran', '!=', '')->distinct()->pluck('sales_iklankoran')->toArray();
        } catch (\Exception $e) {
            $salesKoran = [];
        }

        try {
            $salesPriangan = DB::table('transaksipriangan')->whereNotNull('sales_iklanpriangan')->where('sales_iklanpriangan', '!=', '')->distinct()->pluck('sales_iklanpriangan')->toArray();
        } catch (\Exception $e) {
            $salesPriangan = [];
        }

        $listAE = array_values(array_unique(array_filter(array_merge($listAE, $salesKoran, $salesPriangan, ['Ahmad Fauzi', 'Dedi Gunawan', 'Rina Marlina', 'Iwan Ridwan']))));
        sort($listAE);

        $selectedAE = $request->get('ae', $listAE[0] ?? 'Ahmad Fauzi');

        // Data variabel untuk setiap tab
        $fakturs = null;
        $kpiAE = [];
        $rekapBulananAE = collect();
        $rekapAEBulan = collect();
        $rekapAETahun = collect();
        $rekapPerBulan = collect();
        $rekapPerTahun = collect();
        $rekapPemasang = collect();

        // 1. Tab: Per AE / Bulan
        if ($tab === 'per_ae_bulan') {
            $queryFaktur = Faktur::with(['customer', 'creator'])
                ->where('kategori', 'iklan')
                ->whereYear('tanggal_faktur', $tahun)
                ->whereMonth('tanggal_faktur', $bulan);

            if ($selectedAE !== 'semua') {
                $queryFaktur->where('sales_nama', $selectedAE);
            }

            if ($request->filled('q')) {
                $q = trim($request->q);
                $queryFaktur->where(function ($s) use ($q) {
                    $s->where('no_faktur', 'like', "%{$q}%")
                      ->orWhereHas('customer', function ($c) use ($q) {
                          $c->where('nama_customer', 'like', "%{$q}%");
                      });
                });
            }

            $kpiAE = [
                'total_faktur'   => (clone $queryFaktur)->count(),
                'seri_awal'      => (clone $queryFaktur)->orderBy('no_faktur')->value('no_faktur') ?? '-',
                'seri_akhir'     => (clone $queryFaktur)->orderByDesc('no_faktur')->value('no_faktur') ?? '-',
                'total_tagihan'  => (float) (clone $queryFaktur)->sum('total_tagihan'),
                'total_terbayar' => (float) (clone $queryFaktur)->sum('total_terbayar'),
                'total_piutang'  => (float) (clone $queryFaktur)->sum('sisa_piutang'),
                'total_reguler'  => (clone $queryFaktur)->where('tipe_faktur', 'reguler')->count(),
                'total_stopper'  => (clone $queryFaktur)->where('tipe_faktur', 'stopper')->count(),
                'total_bonus'    => (clone $queryFaktur)->where('tipe_faktur', 'bonus')->count(),
            ];

            $fakturs = $queryFaktur->orderBy('no_faktur')->paginate(15)->withQueryString();
        }

        // 2. Tab: Per AE / Tahun
        elseif ($tab === 'per_ae_tahun') {
            $rekapBulananAE = Faktur::selectRaw("
                MONTH(tanggal_faktur) as bulan,
                COUNT(*) as total_faktur,
                MIN(no_faktur) as seri_awal,
                MAX(no_faktur) as seri_akhir,
                SUM(CASE WHEN tipe_faktur = 'reguler' THEN 1 ELSE 0 END) as total_reguler,
                SUM(CASE WHEN tipe_faktur = 'stopper' THEN 1 ELSE 0 END) as total_stopper,
                SUM(CASE WHEN tipe_faktur = 'bonus' THEN 1 ELSE 0 END) as total_bonus,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang
            ")
            ->where('kategori', 'iklan')
            ->whereYear('tanggal_faktur', $tahun)
            ->when($selectedAE !== 'semua', function($q) use ($selectedAE) {
                $q->where('sales_nama', $selectedAE);
            })
            ->groupBy(DB::raw("MONTH(tanggal_faktur)"))
            ->orderBy('bulan')
            ->get();

            $queryFakturTahun = Faktur::with(['customer'])
                ->where('kategori', 'iklan')
                ->whereYear('tanggal_faktur', $tahun)
                ->when($selectedAE !== 'semua', function($q) use ($selectedAE) {
                    $q->where('sales_nama', $selectedAE);
                });

            $kpiAE = [
                'total_faktur'   => (clone $queryFakturTahun)->count(),
                'seri_awal'      => (clone $queryFakturTahun)->orderBy('no_faktur')->value('no_faktur') ?? '-',
                'seri_akhir'     => (clone $queryFakturTahun)->orderByDesc('no_faktur')->value('no_faktur') ?? '-',
                'total_tagihan'  => (float) (clone $queryFakturTahun)->sum('total_tagihan'),
                'total_terbayar' => (float) (clone $queryFakturTahun)->sum('total_terbayar'),
                'total_piutang'  => (float) (clone $queryFakturTahun)->sum('sisa_piutang'),
                'total_reguler'  => (clone $queryFakturTahun)->where('tipe_faktur', 'reguler')->count(),
                'total_stopper'  => (clone $queryFakturTahun)->where('tipe_faktur', 'stopper')->count(),
                'total_bonus'    => (clone $queryFakturTahun)->where('tipe_faktur', 'bonus')->count(),
            ];

            $fakturs = $queryFakturTahun->latest('tanggal_faktur')->paginate(15)->withQueryString();
        }

        // 3. Tab: Rekap AE / Bulan
        elseif ($tab === 'rekap_ae_bulan') {
            $rekapAEBulan = Faktur::selectRaw("
                COALESCE(sales_nama, 'Tanpa AE') as sales_nama,
                COUNT(*) as total_faktur,
                MIN(no_faktur) as seri_awal,
                MAX(no_faktur) as seri_akhir,
                SUM(CASE WHEN tipe_faktur = 'reguler' THEN 1 ELSE 0 END) as total_reguler,
                SUM(CASE WHEN tipe_faktur = 'stopper' THEN 1 ELSE 0 END) as total_stopper,
                SUM(CASE WHEN tipe_faktur = 'bonus' THEN 1 ELSE 0 END) as total_bonus,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang
            ")
            ->where('kategori', 'iklan')
            ->whereYear('tanggal_faktur', $tahun)
            ->whereMonth('tanggal_faktur', $bulan)
            ->groupBy('sales_nama')
            ->orderByDesc('total_tagihan')
            ->get();
        }

        // 4. Tab: Rekap AE / Tahun
        elseif ($tab === 'rekap_ae_tahun') {
            $rekapAETahun = Faktur::selectRaw("
                COALESCE(sales_nama, 'Tanpa AE') as sales_nama,
                COUNT(*) as total_faktur,
                MIN(no_faktur) as seri_awal,
                MAX(no_faktur) as seri_akhir,
                SUM(CASE WHEN tipe_faktur = 'reguler' THEN 1 ELSE 0 END) as total_reguler,
                SUM(CASE WHEN tipe_faktur = 'stopper' THEN 1 ELSE 0 END) as total_stopper,
                SUM(CASE WHEN tipe_faktur = 'bonus' THEN 1 ELSE 0 END) as total_bonus,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang
            ")
            ->where('kategori', 'iklan')
            ->whereYear('tanggal_faktur', $tahun)
            ->groupBy('sales_nama')
            ->orderByDesc('total_tagihan')
            ->get();
        }

        // 5. Tab: Per Bulan (Rekap Stok Opname Bulanan)
        elseif ($tab === 'per_bulan') {
            $rekapPerBulan = Faktur::selectRaw("
                MONTH(tanggal_faktur) as bulan,
                COUNT(*) as total_faktur,
                MIN(no_faktur) as seri_awal,
                MAX(no_faktur) as seri_akhir,
                SUM(CASE WHEN tipe_faktur = 'reguler' THEN 1 ELSE 0 END) as total_reguler,
                SUM(CASE WHEN tipe_faktur = 'stopper' THEN 1 ELSE 0 END) as total_stopper,
                SUM(CASE WHEN tipe_faktur = 'bonus' THEN 1 ELSE 0 END) as total_bonus,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang
            ")
            ->where('kategori', 'iklan')
            ->whereYear('tanggal_faktur', $tahun)
            ->groupBy(DB::raw("MONTH(tanggal_faktur)"))
            ->orderBy('bulan')
            ->get();
        }

        // 6. Tab: Per Tahun (Rekap Multi-Tahun)
        elseif ($tab === 'per_tahun') {
            $rekapPerTahun = Faktur::selectRaw("
                YEAR(tanggal_faktur) as tahun,
                COUNT(*) as total_faktur,
                MIN(no_faktur) as seri_awal,
                MAX(no_faktur) as seri_akhir,
                COUNT(DISTINCT sales_nama) as total_ae,
                COUNT(DISTINCT customer_id) as total_pemasang,
                SUM(CASE WHEN tipe_faktur = 'reguler' THEN 1 ELSE 0 END) as total_reguler,
                SUM(CASE WHEN tipe_faktur = 'stopper' THEN 1 ELSE 0 END) as total_stopper,
                SUM(CASE WHEN tipe_faktur = 'bonus' THEN 1 ELSE 0 END) as total_bonus,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang
            ")
            ->where('kategori', 'iklan')
            ->groupBy(DB::raw("YEAR(tanggal_faktur)"))
            ->orderByDesc('tahun')
            ->get();
        }

        // 7. Tab: Per Pemasang
        elseif ($tab === 'per_pemasang') {
            $queryPemasang = Faktur::selectRaw("
                customer_id,
                COUNT(*) as total_faktur,
                MIN(no_faktur) as seri_awal,
                MAX(no_faktur) as seri_akhir,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang,
                GROUP_CONCAT(DISTINCT sales_nama SEPARATOR ', ') as daftar_ae
            ")
            ->with('customer')
            ->where('kategori', 'iklan')
            ->whereYear('tanggal_faktur', $tahun);

            if ($request->filled('bulan') && $request->bulan !== '') {
                $queryPemasang->whereMonth('tanggal_faktur', (int) $request->bulan);
            }

            if ($request->filled('q')) {
                $q = trim($request->q);
                $queryPemasang->whereHas('customer', function($c) use ($q) {
                    $c->where('nama_customer', 'like', "%{$q}%")
                      ->orWhere('alamat', 'like', "%{$q}%");
                });
            }

            $rekapPemasang = $queryPemasang->groupBy('customer_id')
                ->orderByDesc('total_tagihan')
                ->paginate(15)
                ->withQueryString();
        }

        return view('pages.keuangan.faktur.stok-opname', compact(
            'tab',
            'tahun',
            'bulan',
            'listAE',
            'selectedAE',
            'fakturs',
            'kpiAE',
            'rekapBulananAE',
            'rekapAEBulan',
            'rekapAETahun',
            'rekapPerBulan',
            'rekapPerTahun',
            'rekapPemasang'
        ));
    }

    /**
     * Cetak Lembar Laporan Stok Opname Faktur Iklan (Berdasarkan Dimensi Pilihan).
     */
    public function cetakStokOpname(Request $request)
    {
        $now = Carbon::now();
        $tab = $request->get('tab', 'per_ae_bulan');
        $tahun = (int) $request->get('tahun', $now->year);
        $bulan = $request->filled('bulan') && $request->bulan !== '' ? (int) $request->bulan : $now->month;
        $selectedAE = $request->get('ae', 'Ahmad Fauzi');

        $namaBulan = Carbon::create()->month($bulan)->translatedFormat('F');
        $periodeJudul = "Periode: Bulan {$namaBulan} Tahun {$tahun}";

        $fakturs = collect();
        $rekapData = collect();

        if ($tab === 'per_ae_bulan') {
            $queryFaktur = Faktur::with(['customer'])
                ->where('kategori', 'iklan')
                ->whereYear('tanggal_faktur', $tahun)
                ->whereMonth('tanggal_faktur', $bulan);

            if ($selectedAE !== 'semua') {
                $queryFaktur->where('sales_nama', $selectedAE);
            }
            $fakturs = $queryFaktur->orderBy('no_faktur')->get();
            $periodeJudul = "Laporan Faktur AE: {$selectedAE} - Bulan {$namaBulan} {$tahun}";
        } elseif ($tab === 'per_ae_tahun') {
            $rekapData = Faktur::selectRaw("
                MONTH(tanggal_faktur) as bulan,
                COUNT(*) as total_faktur,
                MIN(no_faktur) as seri_awal,
                MAX(no_faktur) as seri_akhir,
                SUM(CASE WHEN tipe_faktur = 'reguler' THEN 1 ELSE 0 END) as total_reguler,
                SUM(CASE WHEN tipe_faktur = 'stopper' THEN 1 ELSE 0 END) as total_stopper,
                SUM(CASE WHEN tipe_faktur = 'bonus' THEN 1 ELSE 0 END) as total_bonus,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang
            ")
            ->where('kategori', 'iklan')
            ->whereYear('tanggal_faktur', $tahun)
            ->when($selectedAE !== 'semua', function($q) use ($selectedAE) {
                $q->where('sales_nama', $selectedAE);
            })
            ->groupBy(DB::raw("MONTH(tanggal_faktur)"))
            ->orderBy('bulan')
            ->get();
            $periodeJudul = "Rekapitulasi Tahunan AE: {$selectedAE} - Tahun {$tahun}";
        } elseif ($tab === 'rekap_ae_bulan') {
            $rekapData = Faktur::selectRaw("
                COALESCE(sales_nama, 'Tanpa AE') as sales_nama,
                COUNT(*) as total_faktur,
                MIN(no_faktur) as seri_awal,
                MAX(no_faktur) as seri_akhir,
                SUM(CASE WHEN tipe_faktur = 'reguler' THEN 1 ELSE 0 END) as total_reguler,
                SUM(CASE WHEN tipe_faktur = 'stopper' THEN 1 ELSE 0 END) as total_stopper,
                SUM(CASE WHEN tipe_faktur = 'bonus' THEN 1 ELSE 0 END) as total_bonus,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang
            ")
            ->where('kategori', 'iklan')
            ->whereYear('tanggal_faktur', $tahun)
            ->whereMonth('tanggal_faktur', $bulan)
            ->groupBy('sales_nama')
            ->orderByDesc('total_tagihan')
            ->get();
            $periodeJudul = "Rekapitulasi AE Bulan: {$namaBulan} {$tahun}";
        } elseif ($tab === 'rekap_ae_tahun') {
            $rekapData = Faktur::selectRaw("
                COALESCE(sales_nama, 'Tanpa AE') as sales_nama,
                COUNT(*) as total_faktur,
                MIN(no_faktur) as seri_awal,
                MAX(no_faktur) as seri_akhir,
                SUM(CASE WHEN tipe_faktur = 'reguler' THEN 1 ELSE 0 END) as total_reguler,
                SUM(CASE WHEN tipe_faktur = 'stopper' THEN 1 ELSE 0 END) as total_stopper,
                SUM(CASE WHEN tipe_faktur = 'bonus' THEN 1 ELSE 0 END) as total_bonus,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang
            ")
            ->where('kategori', 'iklan')
            ->whereYear('tanggal_faktur', $tahun)
            ->groupBy('sales_nama')
            ->orderByDesc('total_tagihan')
            ->get();
            $periodeJudul = "Rekapitulasi Tahunan Seluruh AE - Tahun {$tahun}";
        } elseif ($tab === 'per_bulan') {
            $rekapData = Faktur::selectRaw("
                MONTH(tanggal_faktur) as bulan,
                COUNT(*) as total_faktur,
                MIN(no_faktur) as seri_awal,
                MAX(no_faktur) as seri_akhir,
                SUM(CASE WHEN tipe_faktur = 'reguler' THEN 1 ELSE 0 END) as total_reguler,
                SUM(CASE WHEN tipe_faktur = 'stopper' THEN 1 ELSE 0 END) as total_stopper,
                SUM(CASE WHEN tipe_faktur = 'bonus' THEN 1 ELSE 0 END) as total_bonus,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang
            ")
            ->where('kategori', 'iklan')
            ->whereYear('tanggal_faktur', $tahun)
            ->groupBy(DB::raw("MONTH(tanggal_faktur)"))
            ->orderBy('bulan')
            ->get();
            $periodeJudul = "Stok Opname Seri Faktur Bulanan - Tahun {$tahun}";
        } elseif ($tab === 'per_tahun') {
            $rekapData = Faktur::selectRaw("
                YEAR(tanggal_faktur) as tahun,
                COUNT(*) as total_faktur,
                MIN(no_faktur) as seri_awal,
                MAX(no_faktur) as seri_akhir,
                COUNT(DISTINCT sales_nama) as total_ae,
                COUNT(DISTINCT customer_id) as total_pemasang,
                SUM(CASE WHEN tipe_faktur = 'reguler' THEN 1 ELSE 0 END) as total_reguler,
                SUM(CASE WHEN tipe_faktur = 'stopper' THEN 1 ELSE 0 END) as total_stopper,
                SUM(CASE WHEN tipe_faktur = 'bonus' THEN 1 ELSE 0 END) as total_bonus,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang
            ")
            ->where('kategori', 'iklan')
            ->groupBy(DB::raw("YEAR(tanggal_faktur)"))
            ->orderByDesc('tahun')
            ->get();
            $periodeJudul = "Laporan Stok Opname Kumulatif Multi-Tahun";
        } elseif ($tab === 'per_pemasang') {
            $queryPemasang = Faktur::selectRaw("
                customer_id,
                COUNT(*) as total_faktur,
                MIN(no_faktur) as seri_awal,
                MAX(no_faktur) as seri_akhir,
                SUM(total_tagihan) as total_tagihan,
                SUM(total_terbayar) as total_terbayar,
                SUM(sisa_piutang) as total_piutang,
                GROUP_CONCAT(DISTINCT sales_nama SEPARATOR ', ') as daftar_ae
            ")
            ->with('customer')
            ->where('kategori', 'iklan')
            ->whereYear('tanggal_faktur', $tahun);

            if ($request->filled('bulan') && $request->bulan !== '') {
                $queryPemasang->whereMonth('tanggal_faktur', (int) $request->bulan);
            }

            $rekapData = $queryPemasang->groupBy('customer_id')
                ->orderByDesc('total_tagihan')
                ->get();
            $periodeJudul = "Rekapitulasi Faktur Per Pemasang / Customer - Tahun {$tahun}";
        }

        return view('pages.keuangan.faktur.cetak-stok-opname', compact(
            'tab',
            'tahun',
            'bulan',
            'selectedAE',
            'periodeJudul',
            'fakturs',
            'rekapData'
        ));
    }
}

