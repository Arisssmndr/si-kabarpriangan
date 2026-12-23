<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\AkunPerkiraan;
use App\Models\BuktiPengeluaran;
use App\Models\User;
use App\Models\KasKeluar;
use App\Models\KasTransaksi;
use App\Models\PengajuanAnggaran;
use App\Models\AnggaranRab;
use App\Models\TutupAnggaran;
use App\Models\DpKasbon;
use App\Models\MasterPerkiraan;
use App\Services\AnggaranPengajuanService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AnggaranController extends Controller
{
    public function __construct(private readonly AnggaranPengajuanService $anggaranService)
    {
    }

    /**
     * Dashboard & Pemantauan Anggaran Multi-Divisi (Sesuai Sistem DOS ANGGARAN.EXE)
     * Terintegrasi langsung dengan BP Priangan, Register PR, dan Pencairan Kasir BKK.
     */
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'semua'); // 'semua', 'pending', 'approved', 'cair', 'cek_pencairan'

        $query = PengajuanAnggaran::with([
            'creator', 
            'approver', 
            'disburser', 
            'buktiPengeluaran.kasKeluar'
        ]);

        // Filter Pencarian Teks (No. Pengajuan, No. BP, No. Register PR, Keterangan)
        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('no_pengajuan', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%")
                    ->orWhereHas('buktiPengeluaran', function ($bp) use ($q) {
                        $bp->where('no_bp', 'like', "%{$q}%")
                           ->orWhere('no_register_anggaran', 'like', "%{$q}%")
                           ->orWhere('pemohon', 'like', "%{$q}%");
                    })
                    ->orWhereHas('buktiPengeluaran.kasKeluar', function ($kk) use ($q) {
                        $kk->where('no_bkk', 'like', "%{$q}%");
                    });
            });
        }

        // Filter Tab Workflow / Cek Pencairan
        if ($tab === 'pending') {
            $query->where('status', 'pending');
        } elseif ($tab === 'approved' || $tab === 'siap_cair') {
            $query->where('status', 'approved');
        } elseif ($tab === 'cair') {
            $query->where('status', 'cair');
        }

        // Filter Status spesifik jika dikirim manual
        if ($request->filled('status') && in_array($request->status, ['pending', 'approved', 'rejected', 'cair'])) {
            $query->where('status', $request->status);
        }

        // Filter Divisi / Bidang (mendukung kode 01..21 maupun slug divisi)
        if ($request->filled('divisi')) {
            $selectedDiv = trim((string) $request->divisi);
            $master21 = BuktiPengeluaran::getMaster21Bidang();
            $matchedSlug = $master21[$selectedDiv]['slug'] ?? null;

            $query->where(function ($qDiv) use ($selectedDiv, $matchedSlug) {
                $qDiv->where('divisi', $selectedDiv);
                if ($matchedSlug) {
                    $qDiv->orWhere('divisi', $matchedSlug);
                }
                $qDiv->orWhereHas('buktiPengeluaran', function ($bp) use ($selectedDiv, $matchedSlug) {
                    $bp->where('kode_bagian', $selectedDiv)
                       ->orWhere('divisi', $selectedDiv);
                    if ($matchedSlug) {
                        $bp->orWhere('divisi', $matchedSlug);
                    }
                });
            });
        }

        $pengajuans = $query->latest('tanggal_pengajuan')->latest('id')->paginate(12)->withQueryString();

        // Antrean khusus Approval Manajer Keuangan (seluruh item Pending agar selalu tampak di atas tabel)
        $pendingQueue = PengajuanAnggaran::with(['creator', 'buktiPengeluaran'])
            ->where('status', 'pending')
            ->latest('tanggal_pengajuan')
            ->latest('id')
            ->limit(20)
            ->get();

        // Ringkasan Anggaran Kumulatif
        $totalDiajukan  = (float) PengajuanAnggaran::sum('nominal_diajukan');
        $totalDicairkan = (float) PengajuanAnggaran::where('status', 'cair')->sum('nominal_disetujui');
        $pendingCount   = PengajuanAnggaran::where('status', 'pending')->count();
        $approvedCount  = PengajuanAnggaran::where('status', 'approved')->count();
        $cairCount      = PengajuanAnggaran::where('status', 'cair')->count();

        // Saldo Kas Saat Ini di Buku Kas (Treasury)
        $currentKasSaldo = (float) (KasTransaksi::latest('id')->value('saldo_akhir') ?? 0);

        // Daftar 21 Bidang Resmi Kabar Priangan (Sesuai Menu DOS TABEL > BIDANG 01 s/d 21)
        $daftarDivisi = BuktiPengeluaran::getDaftarBidang();

        return view('pages.keuangan.anggaran.index', compact(
            'pengajuans',
            'pendingQueue',
            'totalDiajukan',
            'totalDicairkan',
            'pendingCount',
            'approvedCount',
            'cairCount',
            'currentKasSaldo',
            'daftarDivisi',
            'tab'
        ));
    }

    /**
     * Form Pengajuan Anggaran Baru (Entry BP Priangan).
     */
    public function create()
    {
        $formData = $this->anggaranService->buildCreateFormData(User::REQUESTING_ANGGARAN_BIDANG_CODES);
        $selectedDivisi = request('divisi', '');

        return view('pages.keuangan.anggaran.create', array_merge($formData, compact('selectedDivisi')));
    }

    /**
     * Simpan Pengajuan Anggaran Baru & Terbitkan BP Priangan.
     */
    public function store(Request $request)
    {
        // Fail-safe: Jika modal pencairan atau persetujuan ter-submit ke endpoint store
        if ($request->filled('anggaran_id')) {
            $anggaranId = $request->input('anggaran_id');
            if ($request->has('tanggal_cair') || $request->has('metode_bayar')) {
                return $this->cairkan($request, $anggaranId);
            }
            if ($request->has('nominal_disetujui')) {
                return $this->approve($request, $anggaranId);
            }
        }

        $allowDirectApprove = Auth::user()?->isManajerKeuangan() ?? false;
        $result = $this->anggaranService->storePengajuan($request, null, $allowDirectApprove);

        if ($result['multi']) {
            $statusMsg = $result['is_approved']
                ? 'langsung disetujui (terbit Register PR) dan siap dicairkan ke Kas'
                : 'berhasil didaftarkan';

            return redirect()->route('keuangan.anggaran.index')
                ->with('success', count($result['created_nos']) . ' Rincian Perkiraan BP Priangan [' . implode(', ', $result['created_nos']) . '] ' . $statusMsg . '.');
        }

        $pengajuan = $result['pengajuan'];
        $statusMsg = $result['is_approved']
            ? "langsung disetujui (Register PR: {$result['no_register']}) dan siap dicairkan ke Kas"
            : 'berhasil didaftarkan';

        return redirect()->route('keuangan.anggaran.index')
            ->with('success', "Pengajuan Anggaran {$pengajuan->no_pengajuan} & Dokumen BP {$result['no_bp']} ({$result['kode_perkiraan']} - {$result['nama_perkiraan']}) {$statusMsg}.");
    }

    /**
     * Setujui (Approve) Pengajuan Anggaran & Terbitkan Nomor Register Anggaran (PR).
     */
    public function approve(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silakan login terlebih dahulu.'
                ], 401);
            }
            return redirect()->route('login');
        }

        $nominalDisetujui = $request->input('nominal_disetujui');
        if (empty($nominalDisetujui)) {
            $pengajuanFallback = PengajuanAnggaran::find($id);
            $nominalDisetujui = $pengajuanFallback ? (float) $pengajuanFallback->nominal_diajukan : 0;
            $request->merge(['nominal_disetujui' => $nominalDisetujui]);
        }

        $request->validate([
            'nominal_disetujui' => 'required|numeric|min:1000',
        ]);

        return DB::transaction(function () use ($id, $request) {
            $pengajuan = PengajuanAnggaran::lockForUpdate()->findOrFail($id);
            if ($pengajuan->status !== 'pending') {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Hanya pengajuan dengan status Pending yang dapat disetujui.',
                    ], 422);
                }

                return back()->with('error', 'Hanya pengajuan dengan status Pending yang dapat disetujui.');
            }

            $userId = Auth::id();
            $pengajuan->update([
                'status'            => 'approved',
                'nominal_disetujui' => $request->nominal_disetujui,
                'approved_by'       => $userId,
            ]);

            // Cari atau buatkan Dokumen BP Priangan
            $bp = BuktiPengeluaran::where('pengajuan_anggaran_id', $pengajuan->id)->first();
            if (!$bp) {
                $noBp = BuktiPengeluaran::generateNoBp();
                $bp = new BuktiPengeluaran();
                $bp->no_bp = $noBp;
                $bp->pengajuan_anggaran_id = $pengajuan->id;
                $bp->divisi = $pengajuan->nama_divisi;
                $bp->tanggal_pengajuan = $pengajuan->tanggal_pengajuan;
                $bp->pemohon = $pengajuan->creator->name ?? 'Staf ' . $pengajuan->nama_divisi;
                $bp->keperluan = $pengajuan->keterangan;
                $bp->nominal_pengajuan = $pengajuan->nominal_diajukan;
            }

            // Terbitkan Nomor Register Anggaran resmi (PR-YYYYMMDD-XXXX)
            $noRegister = $bp->no_register_anggaran ?: BuktiPengeluaran::generateNoRegister();

            $bp->no_register_anggaran = $noRegister;
            $bp->nominal_acc = $request->nominal_disetujui;
            $bp->status = 'approved';
            $bp->approved_by = $userId;
            $bp->save();

            $successMsg = "Pengajuan Anggaran {$pengajuan->no_pengajuan} [BP: {$bp->no_bp}] disetujui (ACC) dengan Register PR: {$noRegister} senilai Rp " . number_format($request->nominal_disetujui, 0, ',', '.') . " dan otomatis masuk ke antrean pencairan di Kas!";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success'           => true,
                    'message'           => $successMsg,
                    'no_register'       => $noRegister,
                    'nominal_disetujui' => $request->nominal_disetujui,
                    'nominal_fmt'       => number_format($request->nominal_disetujui, 0, ',', '.'),
                ]);
            }

            return back()->with('success', $successMsg);
        });
    }

    /**
     * Tolak (Reject) Pengajuan Anggaran.
     */
    public function reject(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silakan login terlebih dahulu.'
                ], 401);
            }
            return redirect()->route('login');
        }

        $pengajuan = PengajuanAnggaran::findOrFail($id);
        if ($pengajuan->status !== 'pending') {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya pengajuan berstatus Pending yang dapat ditolak.'
                ], 422);
            }
            return back()->with('error', 'Hanya pengajuan berstatus Pending yang dapat ditolak.');
        }

        $userId = Auth::id();
        $pengajuan->update([
            'status'      => 'rejected',
            'approved_by' => $userId,
        ]);

        BuktiPengeluaran::where('pengajuan_anggaran_id', $pengajuan->id)
            ->update(['status' => 'rejected', 'approved_by' => $userId]);

        $successMsg = "Pengajuan Anggaran {$pengajuan->no_pengajuan} telah ditolak.";
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
            ]);
        }

        return back()->with('success', $successMsg);
    }

    /**
     * Pencairan Anggaran ke Kas (Cash Out): Otomatisasi BKK (KO-...) & Mutasi Kas Keluar.
     */
    public function cairkan(Request $request, $id)
    {
        return DB::transaction(function () use ($id, $request) {
            $pengajuan = PengajuanAnggaran::lockForUpdate()->findOrFail($id);

            if ($pengajuan->status !== 'approved') {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Hanya pengajuan berstatus Disetujui (Approved / ACC) yang dapat dicairkan.'
                    ], 422);
                }
                return back()->with('error', 'Hanya pengajuan berstatus Disetujui (Approved / ACC) yang dapat dicairkan.');
            }

            $nominal = (float) $pengajuan->nominal_disetujui;
            $saldoKas = (float) (KasTransaksi::lockForUpdate()->latest('id')->value('saldo_akhir') ?? 0);

            if ($saldoKas < $nominal) {
                $errMsg = 'Saldo Kas tidak mencukupi! Saldo saat ini Rp ' . number_format($saldoKas, 0, ',', '.') . ', dibutuhkan Rp ' . number_format($nominal, 0, ',', '.') . '.';
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $errMsg
                    ], 422);
                }
                return back()->with('error', $errMsg);
            }

            $userId = Auth::id() ?? 1;
            $tanggalCair = $request->input('tanggal_cair', Carbon::now()->toDateString());
            $metodeBayar = $request->input('metode_bayar', 'kas_fisik');

            // 1. Update Pengajuan Anggaran
            $pengajuan->update([
                'status'       => 'cair',
                'cair_by'      => $userId,
                'tanggal_cair' => $tanggalCair,
            ]);

            // 2. Resolusi Kode Bidang & COA sebelum membuat / memperbarui Bukti Pengeluaran (BP)
            $bidangResolved = $this->anggaranService->resolveBidang((string) $pengajuan->divisi);
            $kodeBagianFallback = $bidangResolved['kode'] ?? '03';
            $coaFallback = BuktiPengeluaran::getCoaPerBidang($kodeBagianFallback)[0]['kode'] ?? '6.00.01.00.01.04';

            $bp = BuktiPengeluaran::where('pengajuan_anggaran_id', $pengajuan->id)->first();
            if (!$bp) {
                $bp = BuktiPengeluaran::create([
                    'no_bp'                 => BuktiPengeluaran::generateNoBp(),
                    'no_register_anggaran'  => BuktiPengeluaran::generateNoRegister(),
                    'pengajuan_anggaran_id' => $pengajuan->id,
                    'divisi'                => $pengajuan->nama_divisi,
                    'kode_bagian'           => $kodeBagianFallback,
                    'kode_perkiraan'        => $coaFallback,
                    'nama_perkiraan'        => $bidangResolved['nama_pos'] ?? ('Beban Operasional ' . $pengajuan->nama_divisi),
                    'tanggal_pengajuan'     => $pengajuan->tanggal_pengajuan,
                    'pemohon'               => $pengajuan->creator->name ?? 'Pemohon',
                    'keperluan'             => $pengajuan->keterangan,
                    'nominal_pengajuan'     => $pengajuan->nominal_diajukan,
                    'nominal_acc'           => $nominal,
                    'status'                => 'dicairkan_kasir',
                    'approved_by'           => $pengajuan->approved_by ?? $userId,
                    'dicairkan_oleh'        => $userId,
                    'dicairkan_at'          => Carbon::now(),
                ]);
            } else {
                $bp->update([
                    'status'         => 'dicairkan_kasir',
                    'dicairkan_oleh' => $userId,
                    'dicairkan_at'   => Carbon::now(),
                ]);
            }

            // 3. Terbitkan Nomor Bukti Kas Keluar DOS KAS.EXE (KO-YYYYMMXXXX)
            $noBkk = KasKeluar::generateNoBkk();

            // 4. Catat ke Tabel Kas Keluar (BKK)
            $kodeBagian = $bp->kode_bagian ?: $kodeBagianFallback;
            $kodePerkiraan = $bp->kode_perkiraan ?: $coaFallback;

            $kasKeluar = KasKeluar::create([
                'no_bkk'               => $noBkk,
                'tanggal_keluar'       => $tanggalCair,
                'tgl_transaksi'        => $tanggalCair,
                'no_bp_ref'            => $bp->no_bp,
                'no_register_anggaran' => $bp->no_register_anggaran,
                'kode_bagian'          => $kodeBagian,
                'kode_perkiraan'       => $kodePerkiraan,
                'nama_perkiraan'       => $bp->nama_perkiraan ?: ('Beban Operasional ' . $pengajuan->nama_divisi),
                'diberikan_kepada'     => $bp->pemohon,
                'nama_penerima'        => $bp->pemohon,
                'kategori'             => 'umum',
                'kategori_beban'       => 'umum',
                'jumlah_keluar'        => $nominal,
                'nominal_keluar'       => $nominal,
                'metode_bayar'         => $metodeBayar,
                'bp_id'                => $bp->id,
                'keterangan'           => "Pencairan BP {$bp->no_bp} [Reg: {$bp->no_register_anggaran}] ({$pengajuan->nama_divisi}): {$pengajuan->keterangan}",
                'kasir_id'             => $userId,
                'user_id'              => $userId,
                'is_closed'            => false,
                'is_pulled_accounting' => false,
                'status_tarik_akunting'=> false,
            ]);

            // 5. Catat Mutasi Kas Keluar Treasury Real-Time
            KasTransaksi::catatMutasi(
                'keluar',
                'Pencairan Anggaran ' . $pengajuan->nama_divisi,
                $nominal,
                "KO {$noBkk} - Pencairan BP {$bp->no_bp} [Reg: {$bp->no_register_anggaran}] ({$pengajuan->nama_divisi}): {$pengajuan->keterangan}",
                $kasKeluar,
                $userId,
                $tanggalCair
            );

            $successMsg = "Dana Anggaran Rp " . number_format($nominal, 0, ',', '.') . " berhasil dicairkan! BKK: {$noBkk} telah diterbitkan dan Mutasi Kas Keluar telah dipotong dari saldo kas.";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success'      => true,
                    'message'      => $successMsg,
                    'no_bkk'       => $noBkk,
                    'no_bp'        => $bp->no_bp,
                    'voucher_url'  => route('keuangan.anggaran.voucher', $pengajuan->id),
                    'nominal'      => $nominal,
                    'nominal_fmt'  => number_format($nominal, 0, ',', '.'),
                    'no_pengajuan' => $pengajuan->no_pengajuan,
                ]);
            }

            return back()->with('success', $successMsg);
        });
    }

    /**
     * Cetak Bukti Voucher Kas Keluar / BKK Resmi.
     */
    public function cetakVoucher($id)
    {
        $pengajuan = PengajuanAnggaran::with([
            'creator', 
            'approver', 
            'disburser',
            'buktiPengeluaran.kasKeluar'
        ])->findOrFail($id);

        return view('pages.keuangan.anggaran.voucher', compact('pengajuan'));
    }

    /**
     * Cetak Rekap BP Priangan (Sesuai Menu DOS CETAK > REKAP BP PRIANGAN PER TANGGAL / BULAN)
     */
    public function rekapBp(Request $request)
    {
        $mode = $request->get('mode', 'bulan'); // 'tanggal', 'bulan'
        $bulan = (int) $request->get('bulan', date('m'));
        $tahun = (int) $request->get('tahun', date('Y'));
        $dariTanggal = $request->get('dari_tanggal', Carbon::today()->startOfMonth()->toDateString());
        $sampaiTanggal = $request->get('sampai_tanggal', Carbon::today()->endOfMonth()->toDateString());

        $query = BuktiPengeluaran::with(['pengajuanAnggaran', 'kasKeluar', 'approver', 'disburser']);

        if ($mode === 'tanggal') {
            $query->whereBetween('tanggal_pengajuan', [$dariTanggal, $sampaiTanggal]);
            $periodeJudul = Carbon::parse($dariTanggal)->translatedFormat('d F Y') . ' s/d ' . Carbon::parse($sampaiTanggal)->translatedFormat('d F Y');
        } else {
            $query->whereYear('tanggal_pengajuan', $tahun)
                  ->whereMonth('tanggal_pengajuan', $bulan);
            $namaBulan = Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('F Y');
            $periodeJudul = "BULAN " . strtoupper($namaBulan);
        }

        $bpList = $query->orderBy('tanggal_pengajuan', 'asc')->get();

        $totalPengajuan = (float) $bpList->sum('nominal_pengajuan');
        $totalAcc       = (float) $bpList->sum('nominal_acc');
        $totalCair      = (float) $bpList->where('status', 'dicairkan_kasir')->sum('nominal_acc');
        $totalPending   = (float) $bpList->where('status', '!=', 'dicairkan_kasir')->sum('nominal_acc');

        $viewData = compact(
            'bpList',
            'periodeJudul',
            'mode',
            'bulan',
            'tahun',
            'dariTanggal',
            'sampaiTanggal',
            'totalPengajuan',
            'totalAcc',
            'totalCair',
            'totalPending'
        );

        // Jika request cetak langsung (misal dari tombol Cetak / PDF) -> render halaman cetak standalone
        if ($request->get('cetak') == '1' || $request->get('print') == '1') {
            return view('pages.keuangan.anggaran.cetak-rekap-bp', $viewData);
        }

        // Tampilan standar di dalam aplikasi (dengan sidebar lengkap & fitur filter interaktif)
        return view('pages.keuangan.anggaran.rekap-bp', $viewData);
    }

    /**
     * Tabel Master: BIDANG (Kode Bagian 01 - 21 Sesuai Standar DOS ANGGARAN.EXE)
     */
    public function tabelBidang(Request $request)
    {
        $search = $request->get('q');
        
        $bidangList = array_values(BuktiPengeluaran::getMaster21Bidang());

        // Hitung real-time jumlah BP yang terhubung ke masing-masing bidang
        foreach ($bidangList as &$b) {
            $b['total_bp'] = BuktiPengeluaran::where('kode_bagian', $b['kode'])->count();
            $b['total_nominal'] = BuktiPengeluaran::where('kode_bagian', $b['kode'])->sum('nominal_acc');
        }
        unset($b);

        if ($search) {
            $bidangList = array_filter($bidangList, function ($item) use ($search) {
                return stripos($item['nama'], $search) !== false 
                    || stripos($item['kode'], $search) !== false
                    || stripos($item['deskripsi'], $search) !== false;
            });
        }

        $activeTab = 'bidang';
        return view('pages.keuangan.anggaran.tabel', compact('bidangList', 'activeTab', 'search'));
    }

    /**
     * Tabel Master: PERKIRAAN PRIANGAN (Langsung mengambil dari Master COA Accounting: akun_perkiraan)
     */
    public function tabelPerkiraan(Request $request)
    {
        $search = $request->get('q');
        $bidangFilter = $request->get('bidang');

        // Pastikan tabel akun_perkiraan (Accounting) terisi jika masih kosong
        if (AkunPerkiraan::count() === 0) {
            (new \Database\Seeders\AkunPerkiraanSeeder())->run();
        }

        $query = AkunPerkiraan::where('status_aktif', true);

        if ($bidangFilter) {
            $query->where(function ($q) use ($bidangFilter) {
                $q->where('kode_bidang', $bidangFilter)
                  ->orWhere('nama_bidang', 'like', "%{$bidangFilter}%");
            });
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_perkiraan', 'like', "%{$search}%")
                  ->orWhere('kode_perkiraan', 'like', "%{$search}%")
                  ->orWhere('nama_bidang', 'like', "%{$search}%")
                  ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        $perkiraanModels = $query->orderBy('kode_bidang', 'asc')->orderBy('kode_perkiraan', 'asc')->get();
        $daftarBidang = BuktiPengeluaran::getMaster21Bidang();

        // Hitung realisasi pemakaian BP per kode perkiraan Accounting
        $perkiraanList = $perkiraanModels->map(function (AkunPerkiraan $item) use ($daftarBidang) {
            $kb = $item->kode_bidang;
            $bpQuery = BuktiPengeluaran::where('kode_perkiraan', $item->kode_perkiraan)
                ->when($kb, fn ($q, $kodeBagian) => $q->where('kode_bagian', $kodeBagian));
            $totalBp = (clone $bpQuery)->count();
            $totalRupiah = (float) $bpQuery->sum('nominal_acc');

            $namaBidangLabel = ($kb && isset($daftarBidang[$kb]))
                ? $daftarBidang[$kb]['nama_lengkap']
                : ($item->nama_bidang ?: 'Umum');

            return [
                'id'           => $item->id,
                'kode'         => $item->kode_perkiraan,
                'nama'         => $item->nama_perkiraan,
                'kode_bagian'  => $kb,
                'bidang'       => $namaBidangLabel,
                'kategori'     => $item->kategori ?: 'Operasional',
                'tipe'         => strtoupper((string) ($item->saldo_normal ?: 'debit')) === 'KREDIT' ? 'KREDIT' : 'DEBIT',
                'keterangan'   => $item->deskripsi ?: '-',
                'total_bp'     => $totalBp,
                'total_rupiah' => $totalRupiah,
            ];
        })->toArray();

        $activeTab = 'perkiraan';

        return view('pages.keuangan.anggaran.tabel', compact('perkiraanList', 'activeTab', 'search', 'bidangFilter', 'daftarBidang'));
    }

    /**
     * Validasi payload Akun Perkiraan Accounting dengan keunikan kode terikat per bidang.
     */
    private function validatePerkiraan(Request $request, ?int $ignoreId = null, ?string $fallbackKodeBagian = null): array
    {
        $kodeBagian = $request->has('kode_bagian') ? $request->input('kode_bagian') : $fallbackKodeBagian;
        $uniqueRule = Rule::unique('akun_perkiraan', 'kode_perkiraan')->where(function ($query) use ($kodeBagian) {
            if (!empty($kodeBagian)) {
                return $query->where('kode_bidang', $kodeBagian);
            }

            return $query->whereNull('kode_bidang');
        });

        if ($ignoreId !== null) {
            $uniqueRule->ignore($ignoreId);
        }

        return $request->validate([
            'kode'        => ['required', 'string', 'max:60', $uniqueRule],
            'nama'        => 'required|string|max:255',
            'kode_bagian' => 'nullable|string|max:10',
            'kategori'    => 'nullable|string|max:100',
            'tipe'        => 'required|in:DEBIT,KREDIT',
            'keterangan'  => 'nullable|string',
        ]);
    }

    /**
     * Tambah Akun Perkiraan (COA) Baru langsung ke Master COA Accounting (akun_perkiraan)
     */
    public function storePerkiraan(Request $request)
    {
        $validated = $this->validatePerkiraan($request);

        $kode = trim($validated['kode']);
        $nama = trim($validated['nama']);
        $kodeBidang = !empty($validated['kode_bagian']) ? trim((string) $validated['kode_bagian']) : null;
        $namaBidang = 'UMUM';
        if ($kodeBidang) {
            $m21 = BuktiPengeluaran::getMaster21Bidang();
            $namaBidang = isset($m21[$kodeBidang])
                ? ('BIDANG ' . $kodeBidang . ' ' . strtoupper($m21[$kodeBidang]['nama']))
                : ('BIDANG ' . $kodeBidang);
        }

        AkunPerkiraan::create([
            'kode_bidang'    => $kodeBidang,
            'nama_bidang'    => $namaBidang,
            'kode_perkiraan' => $kode,
            'kode_induk'     => AkunPerkiraan::deriveParentKodeFromKode($kode),
            'nama_perkiraan' => $nama,
            'kepala'         => AkunPerkiraan::deriveKepalaFromKode($kode),
            'level'          => AkunPerkiraan::deriveLevelFromKode($kode),
            'kategori'       => ($validated['kategori'] ?? null) ?: $namaBidang,
            'saldo_normal'   => strtolower($validated['tipe']),
            'saldo_awal'     => 0,
            'entitas'        => 'Kabar Priangan',
            'status_aktif'   => true,
            'is_header'      => AkunPerkiraan::deriveIsHeaderFromKode($kode, $nama),
            'deskripsi'      => $validated['keterangan'] ?? null,
        ]);

        return redirect()->route('keuangan.anggaran.tabel.perkiraan')
            ->with('success', "Akun Perkiraan {$kode} - {$nama} berhasil ditambahkan ke Master COA Accounting.");
    }

    /**
     * Update / Edit Akun Perkiraan (COA) langsung di Master COA Accounting (akun_perkiraan)
     */
    public function updatePerkiraan(Request $request, $id)
    {
        $perkiraan = AkunPerkiraan::findOrFail($id);

        $validated = $this->validatePerkiraan($request, (int) $perkiraan->id, $perkiraan->kode_bidang);

        $oldKode = $perkiraan->kode_perkiraan;
        $oldBagian = $perkiraan->kode_bidang;
        $newKode = trim($validated['kode']);
        $newNama = trim($validated['nama']);
        $newKodeBidang = !empty($validated['kode_bagian']) ? trim((string) $validated['kode_bagian']) : $perkiraan->kode_bidang;

        $namaBidang = $perkiraan->nama_bidang;
        if ($newKodeBidang) {
            $m21 = BuktiPengeluaran::getMaster21Bidang();
            $namaBidang = isset($m21[$newKodeBidang])
                ? ('BIDANG ' . $newKodeBidang . ' ' . strtoupper($m21[$newKodeBidang]['nama']))
                : ('BIDANG ' . $newKodeBidang);
        }

        $perkiraan->update([
            'kode_bidang'    => $newKodeBidang,
            'nama_bidang'    => $namaBidang,
            'kode_perkiraan' => $newKode,
            'kode_induk'     => AkunPerkiraan::deriveParentKodeFromKode($newKode),
            'nama_perkiraan' => $newNama,
            'kepala'         => AkunPerkiraan::deriveKepalaFromKode($newKode),
            'level'          => AkunPerkiraan::deriveLevelFromKode($newKode),
            'kategori'       => ($validated['kategori'] ?? null) ?: $perkiraan->kategori,
            'saldo_normal'   => strtolower($validated['tipe']),
            'is_header'      => AkunPerkiraan::deriveIsHeaderFromKode($newKode, $newNama),
            'deskripsi'      => $validated['keterangan'] ?? null,
        ]);

        // Jika nomor kode diubah, sinkronkan juga catatan di BP, RAB, dan Kas Keluar bidang terkait
        if ($oldKode !== $newKode) {
            BuktiPengeluaran::where('kode_perkiraan', $oldKode)
                ->when($oldBagian, fn ($q, $kb) => $q->where('kode_bagian', $kb))
                ->update(['kode_perkiraan' => $newKode]);
            KasKeluar::where('kode_perkiraan', $oldKode)
                ->when($oldBagian, fn ($q, $kb) => $q->where('kode_bagian', $kb))
                ->update(['kode_perkiraan' => $newKode]);
            AnggaranRab::where('kode_perkiraan', $oldKode)
                ->when($oldBagian, fn ($q, $kb) => $q->where('kode_bagian', $kb))
                ->update(['kode_perkiraan' => $newKode]);
        }

        return redirect()->route('keuangan.anggaran.tabel.perkiraan')
            ->with('success', "Akun Perkiraan {$newKode} ({$newNama}) berhasil diperbarui pada Master COA Accounting.");
    }

    /**
     * Hapus / Nonaktifkan Akun Perkiraan (COA) pada Master COA Accounting (akun_perkiraan)
     */
    public function destroyPerkiraan($id)
    {
        $perkiraan = AkunPerkiraan::findOrFail($id);
        $totalUsed = BuktiPengeluaran::where('kode_perkiraan', $perkiraan->kode_perkiraan)
            ->when($perkiraan->kode_bidang, fn ($q, $kb) => $q->where('kode_bagian', $kb))
            ->count();

        if ($totalUsed > 0) {
            // Jika sudah ada riwayat transaksi, nonaktifkan agar catatan histori akuntansi tetap utuh
            $perkiraan->update(['status_aktif' => false]);
            return redirect()->route('keuangan.anggaran.tabel.perkiraan')
                ->with('success', "Akun Perkiraan {$perkiraan->kode_perkiraan} telah dinonaktifkan (karena telah memiliki {$totalUsed} riwayat transaksi BP).");
        }

        $kodeDeleted = $perkiraan->kode_perkiraan;
        $perkiraan->delete();
        return redirect()->route('keuangan.anggaran.tabel.perkiraan')
            ->with('success', "Akun Perkiraan {$kodeDeleted} berhasil dihapus dari Master COA Accounting.");
    }

    /**
     * Tabel Master: REKENING BANK PRIANGAN (Standar DOS ANGGARAN.EXE)
     */
    public function tabelRekeningBank(Request $request)
    {
        $search = $request->get('q');

        $bankList = BuktiPengeluaran::getDaftarRekeningBank();

        if ($search) {
            $bankList = array_filter($bankList, function ($item) use ($search) {
                return stripos($item['bank_nama'], $search) !== false 
                    || stripos($item['no_rekening'], $search) !== false
                    || stripos($item['cabang'], $search) !== false
                    || stripos($item['fungsi_utama'], $search) !== false;
            });
        }

        $activeTab = 'rekening_bank';
        return view('pages.keuangan.anggaran.tabel', compact('bankList', 'activeTab', 'search'));
    }

    /**
     * ========================================================
     * MENU 2: ENTRY DOS ANGGARAN.EXE
     * Submenu: 1. RAB PRIANGAN
     * ========================================================
     */
    public function entryRab(Request $request)
    {
        $periode = (string) $request->get('periode', date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $periode)) {
            $periode = date('Y-m');
        }
        $activeTab = $request->get('tab', 'perkiraan');

        // Master Bidang Priangan
        $bidangMaster = BuktiPengeluaran::getMaster21Bidang();

        $selectedBidang = $request->get('kode_bagian');
        if (!$selectedBidang && $request->has('divisi')) {
            $divisiSlug = $request->get('divisi');
            foreach ($bidangMaster as $kb => $bm) {
                if ($bm['slug'] === $divisiSlug) {
                    $selectedBidang = $bm['kode'];
                    break;
                }
            }
        }
        $selectedBidang = str_pad((string) ($selectedBidang ?: '01'), 2, '0', STR_PAD_LEFT);

        $selectedMaster = $bidangMaster[$selectedBidang] ?? ($bidangMaster[(int) $selectedBidang] ?? ($bidangMaster['01'] ?? [
            'kode'           => '01',
            'nama'           => 'Iklan',
            'nama_lengkap'   => '01 - Iklan',
            'slug'           => 'iklan',
            'default_plafon' => 15000000,
        ]));

        $rabItems = [];
        $totalPengajuanAwal = 0.0;
        $totalPlafon = 0.0;
        $totalRealisasi = 0.0;
        $summariesByBidang = [];

        foreach ($bidangMaster as $kode => $info) {
            $summary = $this->anggaranService->computeBidangBudgetSummary($kode, $periode);
            $summariesByBidang[$kode] = $summary;

            $pengajuanAwal = $summary['pengajuan_awal'];
            $plafon = $summary['plafon'];
            $realisasi = $summary['realisasi'];
            $sisa = $summary['sisa'];
            $persenSerapan = $plafon > 0 ? min(100, round(($realisasi / $plafon) * 100, 1)) : 0;

            $rabItems[] = [
                'kode_bagian'    => $kode,
                'divisi'         => $info['slug'],
                'nama'           => $info['nama_lengkap'],
                'pengajuan_awal' => $pengajuanAwal,
                'plafon'         => $plafon,
                'realisasi'      => $realisasi,
                'sisa'           => $sisa,
                'persen'         => $persenSerapan,
                'keterangan'     => 'Total Alokasi Plafon Perkiraan ' . Carbon::parse($periode)->translatedFormat('F Y'),
                'id'             => null,
            ];

            $totalPengajuanAwal += $pengajuanAwal;
            $totalPlafon += $plafon;
            $totalRealisasi += $realisasi;
        }

        $totalSisa = $totalPlafon - $totalRealisasi;
        $totalPersen = $totalPlafon > 0 ? min(100, round(($totalRealisasi / $totalPlafon) * 100, 1)) : 0;

        // Rincian Akun Perkiraan (COA) untuk Bidang Terpilih: Pengajuan Awal -> RAB -> Realisasi -> Sisa Rab
        $selectedSummary = $summariesByBidang[$selectedBidang]
            ?? $this->anggaranService->computeBidangBudgetSummary($selectedBidang, $periode);

        $coaItems = [];
        $totalPengajuanAwalCoa = 0.0;
        $totalRabCoa = 0.0;
        $totalRealisasiCoa = 0.0;

        foreach ($selectedSummary['coas'] as $c) {
            $pengajuanAwalCoa = (float) ($c['pengajuan_awal'] ?? 0);
            $rabCoa = (float) ($c['alokasi'] ?? 0);
            $realisasiCoa = (float) ($c['realisasi'] ?? 0);
            $sisaRabCoa = $rabCoa - $realisasiCoa;
            $persenCoa = $rabCoa > 0 ? min(100, round(($realisasiCoa / $rabCoa) * 100, 1)) : 0;

            $coaItems[] = [
                'kode_perkiraan'    => $c['kode'],
                'perkiraan'         => $c['nama'],
                'pengajuan_awal'    => $pengajuanAwalCoa,
                'rab'               => $rabCoa,
                'rab_ditetapkan'    => (bool) ($c['rab_ditetapkan'] ?? false),
                'realisasi'         => $realisasiCoa,
                'sisa_rab'          => $sisaRabCoa,
                'persen'            => $persenCoa,
                'usulan_keterangan' => (string) ($c['usulan_keterangan'] ?? ''),
                'keterangan'        => (string) ($c['keterangan'] ?? ''),
            ];

            $totalPengajuanAwalCoa += $pengajuanAwalCoa;
            $totalRabCoa += $rabCoa;
            $totalRealisasiCoa += $realisasiCoa;
        }

        $totalSisaRabCoa = $totalRabCoa - $totalRealisasiCoa;
        $totalPersenCoa = $totalRabCoa > 0 ? min(100, round(($totalRealisasiCoa / $totalRabCoa) * 100, 1)) : 0;

        return view('pages.keuangan.anggaran.rab', compact(
            'rabItems',
            'bidangMaster',
            'selectedBidang',
            'selectedMaster',
            'activeTab',
            'coaItems',
            'totalPengajuanAwalCoa',
            'totalRabCoa',
            'totalRealisasiCoa',
            'totalSisaRabCoa',
            'totalPersenCoa',
            'periode',
            'totalPengajuanAwal',
            'totalPlafon',
            'totalRealisasi',
            'totalSisa',
            'totalPersen'
        ));
    }

    public function storeRab(Request $request)
    {
        $request->validate([
            'periode'         => 'required|date_format:Y-m',
            'kode_bagian'     => 'required|string',
            'kode_perkiraan'  => 'required|string',
            'plafon_anggaran' => 'required|numeric|min:0',
            'keterangan'      => 'nullable|string|max:255',
        ]);

        $this->anggaranService->saveFinalRabBatch(
            $request->kode_bagian,
            $request->periode,
            [[
                'kode_perkiraan'  => $request->kode_perkiraan,
                'plafon_anggaran' => $request->plafon_anggaran,
                'keterangan'      => $request->keterangan,
            ]],
            Auth::id() ?? 1
        );

        // Sinkronkan RAB pada Master COA Accounting (akun_perkiraan) & fallback master_perkiraans jika periode berjalan
        $akunQuery = AkunPerkiraan::where('kode_perkiraan', $request->kode_perkiraan)
            ->when($request->kode_bagian, fn ($q, $kb) => $q->where('kode_bidang', $kb));
        $perkiraanQuery = MasterPerkiraan::where('kode', $request->kode_perkiraan)
            ->when($request->kode_bagian, fn ($q, $kb) => $q->where('kode_bagian', $kb));

        if ($request->periode === date('Y-m')) {
            (clone $akunQuery)->update(['rab' => $request->plafon_anggaran]);
            (clone $perkiraanQuery)->update(['default_alokasi' => $request->plafon_anggaran]);
        }

        $namaPerkiraan = $akunQuery->value('nama_perkiraan')
            ?? $perkiraanQuery->value('nama')
            ?? $request->kode_perkiraan;

        return redirect()->route('keuangan.anggaran.entry.rab', [
            'periode'     => $request->periode,
            'kode_bagian' => $request->kode_bagian,
            'tab'         => 'perkiraan',
        ])->with('success', "Plafon RAB perkiraan {$request->kode_perkiraan} ({$namaPerkiraan}) berhasil disimpan!");
    }

    /**
     * Simpan perubahan massal RAB hasil rapat anggaran untuk seluruh perkiraan COA satu bidang.
     */
    public function storeRabBatch(Request $request)
    {
        $validated = $request->validate([
            'periode'                  => 'required|date_format:Y-m',
            'kode_bagian'              => 'required|string',
            'items'                    => 'required|array|min:1',
            'items.*.kode_perkiraan'   => 'required|string',
            'items.*.plafon_anggaran'  => 'required|numeric|min:0',
            'items.*.keterangan'       => 'nullable|string|max:255',
        ]);

        $savedCount = $this->anggaranService->saveFinalRabBatch(
            $validated['kode_bagian'],
            $validated['periode'],
            $validated['items'],
            Auth::id() ?? 1
        );

        $master21 = BuktiPengeluaran::getMaster21Bidang();
        $namaBidang = $master21[$validated['kode_bagian']]['nama_lengkap'] ?? $validated['kode_bagian'];

        return redirect()->route('keuangan.anggaran.entry.rab', [
            'periode'     => $validated['periode'],
            'kode_bagian' => $validated['kode_bagian'],
            'tab'         => 'perkiraan',
        ])->with('success', "RAB hasil rapat Bidang {$namaBidang} periode {$validated['periode']} ({$savedCount} perkiraan COA) berhasil ditetapkan!");
    }

    /**
     * ========================================================
     * MENU 2: ENTRY DOS ANGGARAN.EXE
     * Submenu: 3. TUTUP ANGGARAN (Closing Anggaran Bulanan)
     * ========================================================
     */
    public function entryTutupAnggaran(Request $request)
    {
        $periode = $request->get('periode', date('Y-m'));

        $isClosed = TutupAnggaran::where('periode', $periode)->first();

        // Hitung akumulasi pada periode tersebut
        $totalDiajukan = (float) PengajuanAnggaran::where('tanggal_pengajuan', 'like', "{$periode}%")->sum('nominal_diajukan');
        $totalAcc      = (float) BuktiPengeluaran::where('tanggal_pengajuan', 'like', "{$periode}%")->sum('nominal_acc');
        $totalCair     = (float) BuktiPengeluaran::where('tanggal_pengajuan', 'like', "{$periode}%")->where('status', 'dicairkan_kasir')->sum('nominal_acc');
        $totalPending  = (float) BuktiPengeluaran::where('tanggal_pengajuan', 'like', "{$periode}%")->where('status', '!=', 'dicairkan_kasir')->sum('nominal_acc');
        
        $totalPlafonRAB = $this->resolveTotalPlafonPeriode($periode);

        $sisaAnggaran = $totalPlafonRAB - $totalAcc;

        $riwayatClosing = TutupAnggaran::with('closedBy')->orderBy('periode', 'desc')->get();

        return view('pages.keuangan.anggaran.tutup-anggaran', compact(
            'periode',
            'isClosed',
            'totalDiajukan',
            'totalAcc',
            'totalCair',
            'totalPending',
            'totalPlafonRAB',
            'sisaAnggaran',
            'riwayatClosing'
        ));
    }

    public function prosesTutupAnggaran(Request $request)
    {
        $request->validate([
            'periode' => 'required|string',
            'catatan' => 'nullable|string|max:500',
        ]);

        $periode = $request->periode;

        $totalPlafon = $this->resolveTotalPlafonPeriode($periode);

        $totalAcc   = (float) BuktiPengeluaran::where('tanggal_pengajuan', 'like', "{$periode}%")->sum('nominal_acc');
        $totalCair  = (float) BuktiPengeluaran::where('tanggal_pengajuan', 'like', "{$periode}%")->where('status', 'dicairkan_kasir')->sum('nominal_acc');
        $sisa       = $totalPlafon - $totalAcc;

        TutupAnggaran::updateOrCreate(
            ['periode' => $periode],
            [
                'tanggal_tutup'    => Carbon::today()->toDateString(),
                'total_plafon'     => $totalPlafon,
                'total_bp_acc'     => $totalAcc,
                'total_cair_kasir' => $totalCair,
                'sisa_anggaran'    => $sisa,
                'status'           => 'closed',
                'catatan'          => $request->catatan ?? "Tutup Anggaran Periode " . Carbon::parse($periode)->translatedFormat('F Y'),
                'ditutup_oleh'     => Auth::id() ?? 1,
            ]
        );

        return redirect()->route('keuangan.anggaran.entry.tutup-anggaran', ['periode' => $periode])
            ->with('success', "Proses Tutup Anggaran Periode {$periode} berhasil dikunci dan ditutup resmi!");
    }

    /**
     * Hitung total plafon efektif seluruh 21 bidang pada suatu periode.
     */
    private function resolveTotalPlafonPeriode(string $periode): float
    {
        $total = 0.0;
        foreach (array_keys(BuktiPengeluaran::getMaster21Bidang()) as $kode) {
            $summary = $this->anggaranService->computeBidangBudgetSummary($kode, $periode);
            $total += (float) ($summary['plafon'] ?? 0);
        }

        return $total;
    }

    /**
     * ========================================================
     * MENU 2: ENTRY DOS ANGGARAN.EXE
     * Submenu: 4. DP KASBON (Uang Muka / Kasbon Operasional)
     * ========================================================
     */
    public function entryDpKasbon(Request $request)
    {
        $filterStatus = $request->get('status', 'semua');
        $search = $request->get('q');

        $query = DpKasbon::with(['buktiPengeluaran', 'creator']);

        if ($filterStatus === 'aktif') {
            $query->where('status', 'aktif');
        } elseif ($filterStatus === 'selesai') {
            $query->where('status', 'selesai');
        }

        if ($search) {
            $query->where(function ($sub) use ($search) {
                $sub->where('no_kasbon', 'like', "%{$search}%")
                    ->orWhere('penerima', 'like', "%{$search}%")
                    ->orWhere('keperluan', 'like', "%{$search}%")
                    ->orWhere('divisi', 'like', "%{$search}%");
            });
        }

        $kasbonList = $query->orderBy('tanggal_kasbon', 'desc')->get();

        $totalKasbonAktif = (float) DpKasbon::where('status', 'aktif')->sum('nominal');
        $totalKasbonSelesai = (float) DpKasbon::where('status', 'selesai')->sum('nominal');
        $jumlahAktif = DpKasbon::where('status', 'aktif')->count();

        $suggestedNoKb = DpKasbon::generateNoKasbon();

        return view('pages.keuangan.anggaran.dp-kasbon', compact(
            'kasbonList',
            'filterStatus',
            'search',
            'totalKasbonAktif',
            'totalKasbonSelesai',
            'jumlahAktif',
            'suggestedNoKb'
        ));
    }

    public function storeDpKasbon(Request $request)
    {
        $request->validate([
            'no_kasbon'       => 'required|string|unique:dp_kasbons,no_kasbon',
            'tanggal_kasbon'  => 'required|date',
            'divisi'          => 'required|string',
            'penerima'        => 'required|string|max:255',
            'nominal'         => 'required|numeric|min:1000',
            'keperluan'       => 'required|string|max:1000',
            'tgl_jatuh_tempo' => 'nullable|date',
        ]);

        $kodeBagian = match ($request->divisi) {
            'iklan'          => '01',
            'sirkulasi'      => '02',
            'sekum'          => '03',
            'akuntansi'      => '04',
            'keuangan'       => '05',
            'redaksi'        => '06',
            'management_fee' => '07',
            default          => '03',
        };

        DpKasbon::create([
            'no_kasbon'       => $request->no_kasbon,
            'tanggal_kasbon'  => $request->tanggal_kasbon,
            'kode_bagian'     => $kodeBagian,
            'divisi'          => $request->divisi,
            'penerima'        => $request->penerima,
            'nominal'         => $request->nominal,
            'keperluan'       => $request->keperluan,
            'tgl_jatuh_tempo' => $request->tgl_jatuh_tempo,
            'status'          => 'aktif',
            'created_by'      => Auth::id() ?? 1,
        ]);

        return redirect()->route('keuangan.anggaran.entry.dp-kasbon')
            ->with('success', "Data DP Kasbon {$request->no_kasbon} berhasil didaftarkan!");
    }

    public function selesaikanKasbon(Request $request, $id)
    {
        $kasbon = DpKasbon::findOrFail($id);
        $kasbon->status = 'selesai';
        $kasbon->save();

        return redirect()->route('keuangan.anggaran.entry.dp-kasbon')
            ->with('success', "Kasbon {$kasbon->no_kasbon} ({$kasbon->penerima}) telah diselesaikan / di-LPJ-kan!");
    }

    /**
     * ========================================================
     * MENU 3: CETAK DOS ANGGARAN.EXE (7 LAPORAN RESMI)
     * ========================================================
     */

    public function cetakHub(Request $request)
    {
        $periode = $request->get('periode', date('Y-m'));
        $tahun = (int) $request->get('tahun', date('Y'));

        // Data statistik cepat
        $totalBpBulanIni = BuktiPengeluaran::where('tanggal_pengajuan', 'like', "{$periode}%")->count();
        $totalNominalCair = (float) BuktiPengeluaran::where('tanggal_pengajuan', 'like', "{$periode}%")->where('status', 'dicairkan_kasir')->sum('nominal_acc');
        $totalBpTahunIni = BuktiPengeluaran::whereYear('tanggal_pengajuan', $tahun)->count();

        return view('pages.keuangan.anggaran.cetak.hub', compact(
            'periode',
            'tahun',
            'totalBpBulanIni',
            'totalNominalCair',
            'totalBpTahunIni'
        ));
    }

    /**
     * 1. REALISASI ANGGARAN SELURUH BIDANG PRIANGAN
     */
    public function cetakSeluruhBidang(Request $request)
    {
        $periode = $request->get('periode', date('Y-m'));
        $isPrint = $request->get('cetak') == '1' || $request->get('print') == '1';

        $bidangMaster = BuktiPengeluaran::getMaster21Bidang();

        $laporanList = [];
        $totalPlafon = 0;
        $totalRealisasi = 0;
        $totalBpCount = 0;

        foreach ($bidangMaster as $kode => $info) {
            $summary = $this->anggaranService->computeBidangBudgetSummary($kode, $periode);
            $plafon = $summary['plafon'];

            $bpQuery = BuktiPengeluaran::where('kode_bagian', $kode)
                ->where('tanggal_pengajuan', 'like', "{$periode}%")
                ->whereIn('status', ['approved', 'dicairkan_kasir']);

            $realisasi = (float) $bpQuery->sum('nominal_acc');
            $countBp   = $bpQuery->count();
            $sisa      = $plafon - $realisasi;
            $persen    = $plafon > 0 ? min(100, round(($realisasi / $plafon) * 100, 1)) : 0;

            $laporanList[] = [
                'kode'       => $kode,
                'nama'       => $info['nama_lengkap'],
                'plafon'     => $plafon,
                'realisasi'  => $realisasi,
                'sisa'       => $sisa,
                'persen'     => $persen,
                'count_bp'   => $countBp,
            ];

            $totalPlafon += $plafon;
            $totalRealisasi += $realisasi;
            $totalBpCount += $countBp;
        }

        $totalSisa = $totalPlafon - $totalRealisasi;
        $totalPersen = $totalPlafon > 0 ? min(100, round(($totalRealisasi / $totalPlafon) * 100, 1)) : 0;

        $viewData = compact(
            'laporanList',
            'periode',
            'totalPlafon',
            'totalRealisasi',
            'totalSisa',
            'totalPersen',
            'totalBpCount',
            'isPrint'
        );

        if ($isPrint) {
            return view('pages.keuangan.anggaran.cetak.print-seluruh-bidang', $viewData);
        }

        return view('pages.keuangan.anggaran.cetak.seluruh-bidang', $viewData);
    }

    /**
     * 2. REALISASI ANGGARAN PER BIDANG PRIANGAN
     */
    public function cetakPerBidang(Request $request)
    {
        $kodeBagian = $request->get('kode_bagian', '01');
        $periode = $request->get('periode', date('Y-m'));
        $isPrint = $request->get('cetak') == '1' || $request->get('print') == '1';

        $daftarBidang = BuktiPengeluaran::getDaftarBidang();
        $masterInfo = BuktiPengeluaran::getMaster21Bidang()[$kodeBagian] ?? null;
        $namaBidang = $masterInfo['nama'] ?? ($daftarBidang[$kodeBagian] ?? 'Iklan');
        $namaBidangLengkap = $masterInfo['nama_lengkap'] ?? "{$kodeBagian} - {$namaBidang}";
        $coaList = BuktiPengeluaran::getCoaPerBidang($kodeBagian);

        $summary = $this->anggaranService->computeBidangBudgetSummary($kodeBagian, $periode);
        $plafon = $summary['plafon'];

        $bpList = BuktiPengeluaran::with(['pengajuanAnggaran', 'kasKeluar'])
            ->where('kode_bagian', $kodeBagian)
            ->where('tanggal_pengajuan', 'like', "{$periode}%")
            ->orderBy('tanggal_pengajuan', 'asc')
            ->get();

        $totalRealisasi = (float) $bpList->whereIn('status', ['approved', 'dicairkan_kasir'])->sum('nominal_acc');
        $totalCair = (float) $bpList->where('status', 'dicairkan_kasir')->sum('nominal_acc');
        $sisaPlafon = $plafon - $totalRealisasi;

        $viewData = compact(
            'kodeBagian',
            'namaBidang',
            'namaBidangLengkap',
            'daftarBidang',
            'coaList',
            'periode',
            'plafon',
            'bpList',
            'totalRealisasi',
            'totalCair',
            'sisaPlafon',
            'isPrint'
        );

        if ($isPrint) {
            return view('pages.keuangan.anggaran.cetak.print-per-bidang', $viewData);
        }

        return view('pages.keuangan.anggaran.cetak.per-bidang', $viewData);
    }

    /**
     * 3. REKAP BP PRIANGAN PER TANGGAL
     */
    public function cetakBpTanggal(Request $request)
    {
        $dariTanggal = $request->get('dari_tanggal', Carbon::today()->startOfMonth()->toDateString());
        $sampaiTanggal = $request->get('sampai_tanggal', Carbon::today()->toDateString());
        $isPrint = $request->get('cetak') == '1' || $request->get('print') == '1';

        $bpList = BuktiPengeluaran::with(['pengajuanAnggaran', 'kasKeluar', 'approver', 'disburser'])
            ->whereBetween('tanggal_pengajuan', [$dariTanggal, $sampaiTanggal])
            ->orderBy('tanggal_pengajuan', 'asc')
            ->get();

        $totalPengajuan = (float) $bpList->sum('nominal_pengajuan');
        $totalAcc       = (float) $bpList->sum('nominal_acc');
        $totalCair      = (float) $bpList->where('status', 'dicairkan_kasir')->sum('nominal_acc');
        $totalPending   = (float) $bpList->where('status', '!=', 'dicairkan_kasir')->sum('nominal_acc');

        $periodeJudul = Carbon::parse($dariTanggal)->translatedFormat('d F Y') . ' s/d ' . Carbon::parse($sampaiTanggal)->translatedFormat('d F Y');

        $viewData = compact(
            'bpList',
            'dariTanggal',
            'sampaiTanggal',
            'periodeJudul',
            'totalPengajuan',
            'totalAcc',
            'totalCair',
            'totalPending',
            'isPrint'
        );

        if ($isPrint) {
            return view('pages.keuangan.anggaran.cetak.print-rekap-bp', array_merge($viewData, ['mode' => 'tanggal']));
        }

        return view('pages.keuangan.anggaran.cetak.bp-tanggal', $viewData);
    }

    /**
     * 4. REKAP BP PRIANGAN PER BULAN
     */
    public function cetakBpBulan(Request $request)
    {
        $bulan = (int) $request->get('bulan', date('m'));
        $tahun = (int) $request->get('tahun', date('Y'));
        $isPrint = $request->get('cetak') == '1' || $request->get('print') == '1';

        $bpList = BuktiPengeluaran::with(['pengajuanAnggaran', 'kasKeluar', 'approver', 'disburser'])
            ->whereYear('tanggal_pengajuan', $tahun)
            ->whereMonth('tanggal_pengajuan', $bulan)
            ->orderBy('tanggal_pengajuan', 'asc')
            ->get();

        $totalPengajuan = (float) $bpList->sum('nominal_pengajuan');
        $totalAcc       = (float) $bpList->sum('nominal_acc');
        $totalCair      = (float) $bpList->where('status', 'dicairkan_kasir')->sum('nominal_acc');
        $totalPending   = (float) $bpList->where('status', '!=', 'dicairkan_kasir')->sum('nominal_acc');

        $namaBulan = Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('F Y');
        $periodeJudul = "BULAN " . strtoupper($namaBulan);

        $viewData = compact(
            'bpList',
            'bulan',
            'tahun',
            'periodeJudul',
            'totalPengajuan',
            'totalAcc',
            'totalCair',
            'totalPending',
            'isPrint'
        );

        if ($isPrint) {
            return view('pages.keuangan.anggaran.cetak.print-rekap-bp', array_merge($viewData, ['mode' => 'bulan']));
        }

        return view('pages.keuangan.anggaran.cetak.bp-bulan', $viewData);
    }

    /**
     * 5. REKAP REALISASI ANGGARAN PER BIDANG (COA)
     */
    public function cetakRekapBidangCoa(Request $request)
    {
        $periode = $request->get('periode', date('Y-m'));
        $isPrint = $request->get('cetak') == '1' || $request->get('print') == '1';

        $masterBidang = BuktiPengeluaran::getMaster21Bidang();
        $approvedBps = BuktiPengeluaran::where('tanggal_pengajuan', 'like', "{$periode}%")
            ->whereIn('status', ['approved', 'dicairkan_kasir'])
            ->orderBy('kode_bagian')
            ->orderBy('kode_perkiraan')
            ->get();

        $grouped = $approvedBps->groupBy(fn (BuktiPengeluaran $bp) => ($bp->kode_bagian ?: '-') . '|' . ($bp->kode_perkiraan ?: '-'));

        $rekapCoa = [];
        $grandTotal = 0;

        foreach ($grouped as $items) {
            /** @var BuktiPengeluaran $first */
            $first = $items->first();
            $kodeBagian = $first->kode_bagian ?: '-';
            $bidangLabel = isset($masterBidang[$kodeBagian])
                ? $masterBidang[$kodeBagian]['nama_lengkap']
                : ($first->divisi ?: $kodeBagian);

            $totalNominal = (float) $items->sum('nominal_acc');
            $rekapCoa[] = [
                'kode'     => $first->kode_perkiraan ?: '-',
                'nama'     => $first->nama_perkiraan ?: 'Perkiraan Operasional',
                'bidang'   => $bidangLabel,
                'total'    => $totalNominal,
                'count_bp' => $items->count(),
            ];
            $grandTotal += $totalNominal;
        }

        $viewData = compact('rekapCoa', 'periode', 'grandTotal', 'isPrint');

        if ($isPrint) {
            return view('pages.keuangan.anggaran.cetak.print-rekap-coa', $viewData);
        }

        return view('pages.keuangan.anggaran.cetak.rekap-coa', $viewData);
    }

    /**
     * 6. CETAK ULANG BP PER TANGGAL
     */
    public function cetakUlangBp(Request $request)
    {
        $tanggal = $request->get('tanggal', date('Y-m-d'));

        $bpList = BuktiPengeluaran::with(['pengajuanAnggaran', 'kasKeluar', 'approver', 'disburser'])
            ->whereDate('tanggal_pengajuan', $tanggal)
            ->orderBy('id', 'desc')
            ->get();

        return view('pages.keuangan.anggaran.cetak.cetak-ulang-bp', compact('bpList', 'tanggal'));
    }

    /**
     * 7. REKAP REALISASI ANGGARAN PER TAHUN (12 Bulan Komparasi)
     */
    public function cetakTahunan(Request $request)
    {
        $tahun = (int) $request->get('tahun', date('Y'));
        $isPrint = $request->get('cetak') == '1' || $request->get('print') == '1';

        // Master 21 Bidang Priangan (01 s/d 21)
        $bidangMaster = BuktiPengeluaran::getDaftarBidang();

        $matriks = [];
        $totalPerBulan = array_fill(1, 12, 0);
        $grandTotalTahun = 0;

        foreach ($bidangMaster as $kode => $nama) {
            $bulanData = [];
            $totalBaris = 0;

            for ($b = 1; $b <= 12; $b++) {
                $nominal = (float) BuktiPengeluaran::where('kode_bagian', $kode)
                    ->whereYear('tanggal_pengajuan', $tahun)
                    ->whereMonth('tanggal_pengajuan', $b)
                    ->whereIn('status', ['approved', 'dicairkan_kasir'])
                    ->sum('nominal_acc');

                $bulanData[$b] = $nominal;
                $totalBaris += $nominal;
                $totalPerBulan[$b] += $nominal;
            }

            $matriks[] = [
                'kode'       => $kode,
                'nama'       => $nama,
                'bulan'      => $bulanData,
                'total'      => $totalBaris,
            ];

            $grandTotalTahun += $totalBaris;
        }

        $viewData = compact('matriks', 'tahun', 'totalPerBulan', 'grandTotalTahun', 'isPrint');

        if ($isPrint) {
            return view('pages.keuangan.anggaran.cetak.print-tahunan', $viewData);
        }

        return view('pages.keuangan.anggaran.cetak.tahunan', $viewData);
    }
}


