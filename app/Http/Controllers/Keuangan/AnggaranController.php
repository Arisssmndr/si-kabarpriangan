<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\AkunPerkiraan;
use App\Models\BuktiPengeluaran;
use App\Models\JurnalUmum;
use App\Models\JurnalUmumDetail;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\KasTransaksi;
use App\Models\PengajuanAnggaran;
use App\Models\PeriodeAkuntansi;
use App\Models\AnggaranRab;
use App\Models\TutupAnggaran;
use App\Models\DpKasbon;
use App\Models\MasterPerkiraan;
use App\Services\AccountingService;
use App\Services\AnggaranPengajuanService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AnggaranController extends Controller
{
    public function __construct(private readonly AnggaranPengajuanService $anggaranService)
    {
    }
    /**
     * Resolve fallback user ID safely from database if Auth::id() is not set.
     */
    protected function getFallbackUserId(): int
    {
        return (int) (Auth::id()
            ?? \App\Models\User::where('role', 'anggaran')->value('id')
            ?? \App\Models\User::where('role', 'administrator')->value('id')
            ?? \App\Models\User::value('id')
            ?? 1);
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

        // Filter Divisi
        if ($request->filled('divisi')) {
            $query->where('divisi', $request->divisi);
        }

        $pengajuans = $query->latest('tanggal_pengajuan')->paginate(12)->withQueryString();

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
        $formData = $this->anggaranService->buildCreateFormData(null);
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

        $result = $this->anggaranService->storePengajuan($request, null, true);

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
                return back()->with('error', 'Hanya pengajuan dengan status Pending yang dapat disetujui.');
            }

            $bp = BuktiPengeluaran::where('pengajuan_anggaran_id', $pengajuan->id)->first();
            $resolvedBidang = $this->anggaranService->resolveBidang((string) ($bp?->kode_bagian ?: $pengajuan->divisi));
            $kodeBagian = $bp?->kode_bagian ?: ($resolvedBidang['kode'] ?? '03');
            $periodeApprove = $pengajuan->tanggal_pengajuan ? $pengajuan->tanggal_pengajuan->format('Y-m') : date('Y-m');

            if (Schema::hasTable('periode_akuntansi') && PeriodeAkuntansi::isPeriodeLocked($periodeApprove)) {
                $errMsg = "Periode akuntansi {$periodeApprove} sudah ditutup (Tutup Buku). Persetujuan anggaran di periode terkunci ditolak.";
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $errMsg], 422);
                }
                return back()->with('error', $errMsg);
            }

            $budget = $this->anggaranService->computeBidangBudgetSummary($kodeBagian, $periodeApprove);
            if ((float) $request->nominal_disetujui > (float) $budget['sisa']) {
                $errMsg = 'Nominal persetujuan (Rp ' . number_format((float) $request->nominal_disetujui, 0, ',', '.') . ') melebihi sisa plafon RAB Bidang ' . ($resolvedBidang['nama'] ?? $kodeBagian) . ' (Sisa Plafon: Rp ' . number_format(max(0, (float) $budget['sisa']), 0, ',', '.') . ').';
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $errMsg], 422);
                }
                return back()->with('error', $errMsg);
            }

            $userId = Auth::id();
            $pengajuan->update([
                'status'            => 'approved',
                'nominal_disetujui' => $request->nominal_disetujui,
                'approved_by'       => $userId,
            ]);

            // Cari atau buatkan Dokumen BP Priangan
            if (!$bp) {
                $noBp = BuktiPengeluaran::generateNoBp();
                $bp = new BuktiPengeluaran();
                $bp->no_bp = $noBp;
                $bp->pengajuan_anggaran_id = $pengajuan->id;
                $bp->divisi = $resolvedBidang['nama'] ?? $pengajuan->nama_divisi;
                $bp->kode_bagian = $kodeBagian;
                $bp->kode_perkiraan = $resolvedBidang['pos_beban'] ?? '6.00.01.01.01.04';
                $bp->nama_perkiraan = $resolvedBidang['nama_pos'] ?? ('Beban Operasional ' . $pengajuan->nama_divisi);
                $bp->tanggal_pengajuan = $pengajuan->tanggal_pengajuan;
                $bp->pemohon = $pengajuan->creator->name ?? 'Staf ' . $pengajuan->nama_divisi;
                $bp->keperluan = $pengajuan->keterangan;
                $bp->nominal_pengajuan = $pengajuan->nominal_diajukan;
            } else {
                if (empty($bp->kode_bagian)) {
                    $bp->kode_bagian = $kodeBagian;
                }
                if (empty($bp->kode_perkiraan)) {
                    $bp->kode_perkiraan = $resolvedBidang['pos_beban'] ?? '6.00.01.01.01.04';
                }
                if (empty($bp->nama_perkiraan)) {
                    $bp->nama_perkiraan = $resolvedBidang['nama_pos'] ?? ('Beban Operasional ' . $pengajuan->nama_divisi);
                }
            }

            // Terbitkan Nomor Register Anggaran resmi (PR-YYYYMMDD-XXXX)
            $noRegister = $bp->no_register_anggaran ?: BuktiPengeluaran::generateNoRegister();

            $bp->no_register_anggaran = $noRegister;
            $bp->nominal_acc = $request->nominal_disetujui;
            $bp->status = 'approved';
            $bp->approved_by = $userId;
            $bp->save();

            $successMsg = "Pengajuan Anggaran {$pengajuan->no_pengajuan} [BP: {$bp->no_bp}] disetujui (ACC) dengan Register PR: {$noRegister} senilai Rp " . number_format($request->nominal_disetujui, 0, ',', '.') . ". Siap dicairkan ke Kas!";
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

            $userId = Auth::id() ?? $this->getFallbackUserId();
            $tanggalCair = $request->input('tanggal_cair', Carbon::now()->toDateString());
            $periodeCair = Carbon::parse($tanggalCair)->format('Y-m');
            if (Schema::hasTable('periode_akuntansi') && PeriodeAkuntansi::isPeriodeLocked($periodeCair)) {
                $errMsg = "Periode akuntansi {$periodeCair} sudah ditutup (Tutup Buku). Pencairan anggaran pada periode terkunci ditolak.";
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $errMsg], 422);
                }
                return back()->with('error', $errMsg);
            }
            $metodeBayar = $request->input('metode_bayar', 'kas_fisik');

            // 1. Update Pengajuan Anggaran
            $pengajuan->update([
                'status'       => 'cair',
                'cair_by'      => $userId,
                'tanggal_cair' => $tanggalCair,
            ]);

            // 2. Ambil atau Buatkan Bukti Pengeluaran (BP)
            $bp = BuktiPengeluaran::where('pengajuan_anggaran_id', $pengajuan->id)->first();
            if (!$bp) {
                $bp = BuktiPengeluaran::create([
                    'no_bp'                 => BuktiPengeluaran::generateNoBp(),
                    'no_register_anggaran'  => BuktiPengeluaran::generateNoRegister(),
                    'pengajuan_anggaran_id' => $pengajuan->id,
                    'divisi'                => $pengajuan->nama_divisi,
                    'kode_bagian'           => '03',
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
            $resolvedBidang = $this->anggaranService->resolveBidang((string) ($bp->kode_bagian ?: $pengajuan->divisi));
            $kodeBagian = $bp->kode_bagian ?: ($resolvedBidang['kode'] ?? '03');
            $kodePerkiraan = $bp->kode_perkiraan ?: ($resolvedBidang['pos_beban'] ?? '6.00.01.01.01.04');
            $namaPerkiraan = $bp->nama_perkiraan ?: ($resolvedBidang['nama_pos'] ?? ('Beban Operasional ' . $pengajuan->nama_divisi));

            $kasKeluar = KasKeluar::create([
                'no_bkk'               => $noBkk,
                'tanggal_keluar'       => $tanggalCair,
                'tgl_transaksi'        => $tanggalCair,
                'no_bp_ref'            => $bp->no_bp,
                'no_register_anggaran' => $bp->no_register_anggaran,
                'kode_bagian'          => $kodeBagian,
                'kode_perkiraan'       => $kodePerkiraan,
                'nama_perkiraan'       => $namaPerkiraan,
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
     * Tabel Master: PERKIRAAN PRIANGAN (Bagan Akun COA Pengeluaran Standar ANGGARAN.EXE)
     */
    public function tabelPerkiraan(Request $request)
    {
        $search = $request->get('q');
        $bidangFilter = $request->get('bidang');

        $useMasterCoa = Schema::hasTable('akun_perkiraan') && AkunPerkiraan::exists();

        if ($useMasterCoa) {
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

            $akunModels = $query->orderBy('kode_perkiraan', 'asc')->get();
            $glByCoa = app(AccountingService::class)->getGlExpenseActualByBidangAndCoa(date('Y-m'))['by_coa'];
            $bpStats = BuktiPengeluaran::selectRaw('kode_perkiraan, COUNT(*) as cnt, COALESCE(SUM(nominal_acc), 0) as total_acc')
                ->groupBy('kode_perkiraan')
                ->get()
                ->keyBy('kode_perkiraan');

            $perkiraanList = $akunModels->map(function (AkunPerkiraan $item) use ($glByCoa, $bpStats) {
                $bpStat = $bpStats[$item->kode_perkiraan] ?? null;

                return [
                    'id'           => $item->id,
                    'kode'         => $item->kode_perkiraan,
                    'nama'         => $item->nama_perkiraan,
                    'kode_bagian'  => $item->kode_bidang,
                    'bidang'       => $item->nama_bidang ?: 'Umum',
                    'kategori'     => $item->kategori ?: 'Operasional',
                    'tipe'         => strtoupper((string) $item->saldo_normal) === 'KREDIT' ? 'KREDIT' : 'DEBIT',
                    'keterangan'   => $item->deskripsi ?: '-',
                    'total_bp'     => (int) ($bpStat->cnt ?? 0),
                    'total_rupiah' => (float) ($bpStat->total_acc ?? 0),
                    'total_gl'     => (float) ($glByCoa[$item->kode_perkiraan] ?? 0),
                ];
            })->toArray();
        } else {
            MasterPerkiraan::seedDefaultData();
            $query = MasterPerkiraan::where('is_active', true);

            if ($bidangFilter) {
                $query->where(function ($q) use ($bidangFilter) {
                    $q->where('kode_bagian', $bidangFilter)
                      ->orWhere('bidang', 'like', "%{$bidangFilter}%");
                });
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                      ->orWhere('kode', 'like', "%{$search}%")
                      ->orWhere('bidang', 'like', "%{$search}%")
                      ->orWhere('kategori', 'like', "%{$search}%");
                });
            }

            $perkiraanModels = $query->orderBy('kode', 'asc')->get();
            $perkiraanList = $perkiraanModels->map(function ($item) {
                $totalBp = BuktiPengeluaran::where('kode_perkiraan', $item->kode)->count();
                $totalRupiah = (float) BuktiPengeluaran::where('kode_perkiraan', $item->kode)->sum('nominal_acc');

                return [
                    'id'           => $item->id,
                    'kode'         => $item->kode,
                    'nama'         => $item->nama,
                    'kode_bagian'  => $item->kode_bagian,
                    'bidang'       => $item->bidang ?: 'Umum',
                    'kategori'     => $item->kategori ?: 'Operasional',
                    'tipe'         => $item->tipe ?: 'DEBIT',
                    'keterangan'   => $item->keterangan ?: '-',
                    'total_bp'     => $totalBp,
                    'total_rupiah' => $totalRupiah,
                    'total_gl'     => 0.0,
                ];
            })->toArray();
        }

        $daftarBidang = BuktiPengeluaran::getMaster21Bidang();
        $activeTab = 'perkiraan';

        return view('pages.keuangan.anggaran.tabel', compact('perkiraanList', 'activeTab', 'search', 'bidangFilter', 'daftarBidang'));
    }

    /**
     * Tambah Akun Perkiraan (COA) Baru langsung ke Master COA Akuntansi (akun_perkiraan) & mirror ke master_perkiraans.
     */
    public function storePerkiraan(Request $request)
    {
        $validated = $request->validate([
            'kode'        => 'required|string|max:60',
            'nama'        => 'required|string|max:255',
            'kode_bagian' => 'nullable|string|max:10',
            'kategori'    => 'nullable|string|max:100',
            'tipe'        => 'required|in:DEBIT,KREDIT',
            'keterangan'  => 'nullable|string',
        ]);

        $kodeClean = trim($validated['kode']);
        $kodeBidang = trim((string) ($validated['kode_bagian'] ?? '')) ?: '05';

        if (Schema::hasTable('akun_perkiraan')
            && AkunPerkiraan::where('kode_bidang', $kodeBidang)->where('kode_perkiraan', $kodeClean)->exists()) {
            return redirect()->route('keuangan.anggaran.tabel.perkiraan')
                ->with('error', "Kode Perkiraan {$kodeClean} pada Bidang {$kodeBidang} sudah terdaftar di Master COA Akuntansi.");
        }

        $bidang = 'Umum';
        if (!empty($validated['kode_bagian'])) {
            $m21 = BuktiPengeluaran::getMaster21Bidang();
            $bidang = $m21[$validated['kode_bagian']]['nama_lengkap'] ?? $validated['kode_bagian'];
        }

        if (Schema::hasTable('akun_perkiraan')) {
            AkunPerkiraan::create([
                'kode_bidang'    => $kodeBidang,
                'nama_bidang'    => $bidang,
                'kode_perkiraan' => $kodeClean,
                'nama_perkiraan' => trim($validated['nama']),
                'kepala'         => AkunPerkiraan::deriveKepalaFromKode($kodeClean),
                'kategori'       => $validated['kategori'] ?? 'Operasional',
                'saldo_normal'   => $validated['tipe'] === 'KREDIT' ? 'kredit' : 'debet',
                'saldo_awal'     => 0,
                'entitas'        => 'Kabar Priangan',
                'status_aktif'   => true,
                'deskripsi'      => $validated['keterangan'] ?? null,
            ]);
        }

        if (Schema::hasTable('master_perkiraans')) {
            MasterPerkiraan::updateOrCreate(
                ['kode' => $kodeClean],
                [
                    'nama'            => trim($validated['nama']),
                    'kode_bagian'     => $validated['kode_bagian'] ?? $kodeBidang,
                    'bidang'          => $bidang,
                    'kategori'        => $validated['kategori'] ?? 'Operasional',
                    'tipe'            => $validated['tipe'],
                    'keterangan'      => $validated['keterangan'] ?? null,
                    'default_alokasi' => 0,
                    'is_active'       => true,
                ]
            );
        }

        return redirect()->route('keuangan.anggaran.tabel.perkiraan')
            ->with('success', "Akun Perkiraan {$kodeClean} - {$validated['nama']} berhasil ditambahkan dan tersinkron ke Master COA Akuntansi.");
    }

    /**
     * Update / Edit Akun Perkiraan (COA) pada Master COA Akuntansi & sinkron ke histori BP / Kas Keluar / GL.
     */
    public function updatePerkiraan(Request $request, $id)
    {
        $akun = Schema::hasTable('akun_perkiraan') ? AkunPerkiraan::find($id) : null;
        $legacy = MasterPerkiraan::find($id);
        if (!$akun && !$legacy) {
            abort(404);
        }

        $validated = $request->validate([
            'kode'        => 'required|string|max:60',
            'nama'        => 'required|string|max:255',
            'kode_bagian' => 'nullable|string|max:10',
            'kategori'    => 'nullable|string|max:100',
            'tipe'        => 'required|in:DEBIT,KREDIT',
            'keterangan'  => 'nullable|string',
        ]);

        $oldKode = $akun ? $akun->kode_perkiraan : $legacy->kode;
        $newKode = trim($validated['kode']);
        $kodeBidang = trim((string) ($validated['kode_bagian'] ?? ($akun?->kode_bidang ?? $legacy?->kode_bagian ?? '05'))) ?: '05';

        $bidang = $akun?->nama_bidang ?? $legacy?->bidang ?? 'Umum';
        if (!empty($validated['kode_bagian'])) {
            $m21 = BuktiPengeluaran::getMaster21Bidang();
            $bidang = $m21[$validated['kode_bagian']]['nama_lengkap'] ?? $validated['kode_bagian'];
        }

        if ($akun) {
            $akun->update([
                'kode_perkiraan' => $newKode,
                'nama_perkiraan' => trim($validated['nama']),
                'kode_bidang'    => $kodeBidang,
                'nama_bidang'    => $bidang,
                'kepala'         => AkunPerkiraan::deriveKepalaFromKode($newKode),
                'kategori'       => $validated['kategori'] ?? $akun->kategori,
                'saldo_normal'   => $validated['tipe'] === 'KREDIT' ? 'kredit' : 'debet',
                'deskripsi'      => $validated['keterangan'] ?? null,
            ]);
        }

        if (Schema::hasTable('master_perkiraans')) {
            $masterRow = $legacy ?: MasterPerkiraan::where('kode', $oldKode)->first();
            if ($masterRow) {
                $masterRow->update([
                    'kode'        => $newKode,
                    'nama'        => trim($validated['nama']),
                    'kode_bagian' => $kodeBidang,
                    'bidang'      => $bidang,
                    'kategori'    => $validated['kategori'] ?? $masterRow->kategori,
                    'tipe'        => $validated['tipe'],
                    'keterangan'  => $validated['keterangan'] ?? null,
                ]);
            }
        }

        if ($oldKode !== $newKode) {
            BuktiPengeluaran::where('kode_perkiraan', $oldKode)->update(['kode_perkiraan' => $newKode]);
            KasKeluar::where('kode_perkiraan', $oldKode)->update(['kode_perkiraan' => $newKode]);
            if (Schema::hasTable('jurnal_umum_detail')) {
                JurnalUmumDetail::where('kode_perkiraan', $oldKode)->update([
                    'kode_perkiraan' => $newKode,
                    'nama_perkiraan' => trim($validated['nama']),
                ]);
            }
        }

        return redirect()->route('keuangan.anggaran.tabel.perkiraan')
            ->with('success', "Akun Perkiraan {$newKode} ({$validated['nama']}) berhasil diperbarui pada Master COA & Anggaran.");
    }

    /**
     * Hapus / Nonaktifkan Akun Perkiraan (COA)
     */
    public function destroyPerkiraan($id)
    {
        $akun = Schema::hasTable('akun_perkiraan') ? AkunPerkiraan::find($id) : null;
        $legacy = $akun ? MasterPerkiraan::where('kode', $akun->kode_perkiraan)->first() : MasterPerkiraan::find($id);
        if (!$akun && !$legacy) {
            abort(404);
        }

        $kode = $akun ? $akun->kode_perkiraan : $legacy->kode;
        $totalUsed = BuktiPengeluaran::where('kode_perkiraan', $kode)->count()
            + (Schema::hasTable('jurnal_umum_detail') ? JurnalUmumDetail::where('kode_perkiraan', $kode)->count() : 0);

        if ($totalUsed > 0) {
            if ($akun) {
                $akun->update(['status_aktif' => false]);
            }
            if ($legacy) {
                $legacy->update(['is_active' => false]);
            }
            return redirect()->route('keuangan.anggaran.tabel.perkiraan')
                ->with('success', "Akun Perkiraan {$kode} telah dinonaktifkan (karena telah memiliki {$totalUsed} riwayat transaksi BP / Jurnal GL).");
        }

        if ($akun) {
            $akun->delete();
        }
        if ($legacy) {
            $legacy->delete();
        }
        return redirect()->route('keuangan.anggaran.tabel.perkiraan')
            ->with('success', "Akun Perkiraan {$kode} berhasil dihapus.");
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

        // Master 17 Bidang Priangan
        $bidangMaster = BuktiPengeluaran::getMaster21Bidang();

        $selectedBidang = $request->get('kode_bagian');
        if (!$selectedBidang && $request->has('divisi')) {
            $resolved = $this->anggaranService->resolveBidang((string) $request->get('divisi'));
            if ($resolved) {
                $selectedBidang = $resolved['kode'];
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
            Auth::id() ?? $this->getFallbackUserId()
        );

        $namaPerkiraan = (Schema::hasTable('akun_perkiraan')
            ? AkunPerkiraan::where('kode_perkiraan', $request->kode_perkiraan)->value('nama_perkiraan')
            : null)
            ?? MasterPerkiraan::where('kode', $request->kode_perkiraan)->value('nama')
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
            Auth::id() ?? $this->getFallbackUserId()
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
        
        $totalPlafonRAB = (float) AnggaranRab::where('periode', $periode)->sum('plafon_anggaran');
        if ($totalPlafonRAB <= 0) {
            $totalPlafonRAB = (float) array_sum(array_column(BuktiPengeluaran::getMaster21Bidang(), 'default_plafon'));
        }

        $totalGlAktual = (float) app(AccountingService::class)->getGlExpenseActualByBidangAndCoa($periode)['total'];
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
            'totalGlAktual',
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

        if (Schema::hasTable('periode_akuntansi') && PeriodeAkuntansi::isPeriodeLocked($periode)) {
            return redirect()->back()->with('error', "Periode akuntansi {$periode} sudah dikunci (Tutup Buku GL). Buka periode GL terlebih dahulu bila ingin memperbarui Tutup Anggaran.");
        }

        $totalPlafon = (float) AnggaranRab::where('periode', $periode)->sum('plafon_anggaran');
        if ($totalPlafon <= 0) {
            $totalPlafon = (float) array_sum(array_column(BuktiPengeluaran::getMaster21Bidang(), 'default_plafon'));
        }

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
                'ditutup_oleh'     => Auth::id() ?? $this->getFallbackUserId(),
            ]
        );

        return redirect()->route('keuangan.anggaran.entry.tutup-anggaran', ['periode' => $periode])
            ->with('success', "Proses Tutup Anggaran Periode {$periode} berhasil dikunci dan ditutup resmi!");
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
        $daftarAkunBeban = Schema::hasTable('akun_perkiraan')
            ? AkunPerkiraan::aktif()->whereIn('kepala', [5, 6, 8])->orderBy('kode_perkiraan')->get()
            : collect();

        return view('pages.keuangan.anggaran.dp-kasbon', compact(
            'kasbonList',
            'filterStatus',
            'search',
            'totalKasbonAktif',
            'totalKasbonSelesai',
            'jumlahAktif',
            'suggestedNoKb',
            'daftarAkunBeban'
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
            'post_gl'         => 'nullable|boolean',
        ]);

        $periodeKasbon = Carbon::parse($request->tanggal_kasbon)->format('Y-m');
        if (Schema::hasTable('periode_akuntansi') && PeriodeAkuntansi::isPeriodeLocked($periodeKasbon)) {
            return redirect()->back()->withInput()->with('error', "Periode akuntansi {$periodeKasbon} sudah ditutup (terkunci). Registrasi DP Kasbon ditolak.");
        }

        $resolvedKasbon = $this->anggaranService->resolveBidang((string) $request->divisi);
        $kodeBagian = $resolvedKasbon['kode'] ?? '03';
        $userId = Auth::id() ?? $this->getFallbackUserId();
        $nominal = (float) $request->nominal;
        $tglKasbon = Carbon::parse($request->tanggal_kasbon)->toDateString();

        $kasbon = DB::transaction(function () use ($request, $kodeBagian, $userId, $nominal, $tglKasbon) {
            $kasKeluarId = null;
            $jurnalId = null;
            $acctService = app(AccountingService::class);
            $acctService->ensureAccountMappingsSeeded();
            $akunUm = $acctService->getMappedAccount('uang_muka_kasbon');
            $akunKas = $acctService->getMappedAccount('kas_operasional');

            if ($request->boolean('post_gl', true)) {
                $noBkk = KasKeluar::generateNoBkk();
                $kk = KasKeluar::create([
                    'no_bkk'                => $noBkk,
                    'jenis_dokumen'         => 'BKK',
                    'tanggal_keluar'        => $tglKasbon,
                    'tgl_transaksi'         => $tglKasbon,
                    'no_bp_ref'             => $request->no_kasbon,
                    'kode_bagian'           => $kodeBagian,
                    'kode_perkiraan'        => $akunUm['kode'],
                    'nama_perkiraan'        => $akunUm['nama'],
                    'diberikan_kepada'      => $request->penerima,
                    'nama_penerima'         => $request->penerima,
                    'kategori_beban'        => 'kasbon',
                    'kategori'              => 'kasbon',
                    'jumlah_keluar'         => $nominal,
                    'nominal_keluar'        => $nominal,
                    'metode_bayar'          => 'kas_fisik',
                    'is_kasbon'             => true,
                    'keterangan'            => "Panjar DP Kasbon {$request->no_kasbon} ({$request->penerima}): {$request->keperluan}",
                    'kasir_id'              => $userId,
                    'user_id'               => $userId,
                    'is_closed'             => true,
                    'is_pulled_accounting'  => true,
                    'status_tarik_akunting' => true,
                ]);
                $kasKeluarId = $kk->id;

                KasTransaksi::catatMutasi(
                    'keluar',
                    'Pencairan DP Kasbon',
                    $nominal,
                    "KO {$noBkk} - DP Kasbon {$request->no_kasbon} ({$request->penerima})",
                    $kk,
                    $userId,
                    $tglKasbon
                );

                $jurnal = $acctService->postJurnalUmum([
                    'tanggal'    => $tglKasbon,
                    'tipe'       => 'auto',
                    'sumber'     => 'kasir',
                    'referensi'  => $request->no_kasbon,
                    'keterangan' => "Pencairan Uang Muka Kasbon {$request->no_kasbon} ({$request->penerima})",
                    'status'     => 'posted',
                    'user_id'    => $userId,
                ], [
                    ['kode_perkiraan' => $akunUm['kode'], 'kode_bidang' => $kodeBagian, 'nama_perkiraan' => $akunUm['nama'], 'debet' => $nominal, 'kredit' => 0],
                    ['kode_perkiraan' => $akunKas['kode'], 'kode_bidang' => '05', 'nama_perkiraan' => $akunKas['nama'], 'debet' => 0, 'kredit' => $nominal],
                ]);
                $jurnalId = $jurnal->id;
            }

            return DpKasbon::create([
                'no_kasbon'       => $request->no_kasbon,
                'tanggal_kasbon'  => $tglKasbon,
                'kode_bagian'     => $kodeBagian,
                'divisi'          => $request->divisi,
                'penerima'        => $request->penerima,
                'nominal'         => $nominal,
                'keperluan'       => $request->keperluan,
                'tgl_jatuh_tempo' => $request->tgl_jatuh_tempo,
                'status'          => 'aktif',
                'kas_keluar_id'   => $kasKeluarId,
                'jurnal_umum_id'  => $jurnalId,
                'created_by'      => $userId,
            ]);
        });

        return redirect()->route('keuangan.anggaran.entry.dp-kasbon')
            ->with('success', "DP Kasbon {$kasbon->no_kasbon} berhasil didaftarkan & dijurnal sebagai Uang Muka ke GL!");
    }

    public function selesaikanKasbon(Request $request, $id)
    {
        $kasbon = DpKasbon::findOrFail($id);
        if ($kasbon->status === 'selesai') {
            return redirect()->route('keuangan.anggaran.entry.dp-kasbon')
                ->with('error', "Kasbon {$kasbon->no_kasbon} sudah diselesaikan sebelumnya.");
        }

        $nominalAwal = (float) $kasbon->nominal;
        $nominalLpj = $request->filled('nominal_lpj') ? (float) $request->input('nominal_lpj') : $nominalAwal;
        $tanggalLpj = $request->input('tanggal_lpj', Carbon::today()->toDateString());
        $periodeLpj = Carbon::parse($tanggalLpj)->format('Y-m');

        if (Schema::hasTable('periode_akuntansi') && PeriodeAkuntansi::isPeriodeLocked($periodeLpj)) {
            return redirect()->back()->with('error', "Periode akuntansi {$periodeLpj} sudah ditutup (terkunci). Penyelesaian LPJ kasbon ditolak.");
        }

        $resolvedBidang = $this->anggaranService->resolveBidang((string) ($kasbon->kode_bagian ?: $kasbon->divisi));
        $kodeBagian = $kasbon->kode_bagian ?: ($resolvedBidang['kode'] ?? '03');
        $kodeBeban = trim((string) $request->input('kode_perkiraan_beban', ''))
            ?: ($resolvedBidang['pos_beban'] ?? '6.00.01.01.01.04');
        $userId = Auth::id() ?? $this->getFallbackUserId();

        DB::transaction(function () use ($kasbon, $nominalAwal, $nominalLpj, $tanggalLpj, $kodeBagian, $kodeBeban, $userId) {
            $acctService = app(AccountingService::class);
            $acctService->ensureAccountMappingsSeeded();
            $akunUm = $acctService->getMappedAccount('uang_muka_kasbon');
            $akunKas = $acctService->getMappedAccount('kas_operasional');
            $akunBebanModel = AkunPerkiraan::where('kode_perkiraan', $kodeBeban)->first();
            $namaBeban = $akunBebanModel?->nama_perkiraan ?: "Beban LPJ Kasbon ({$kodeBeban})";

            $lines = [];
            if ($nominalLpj > 0) {
                $lines[] = [
                    'kode_perkiraan' => $kodeBeban,
                    'kode_bidang'    => $kodeBagian,
                    'nama_perkiraan' => $namaBeban,
                    'debet'          => $nominalLpj,
                    'kredit'         => 0,
                ];
            }

            $selisih = $nominalAwal - $nominalLpj;
            if ($selisih > 0.001) {
                // Sisa panjar dikembalikan ke Kas Tunai
                $lines[] = [
                    'kode_perkiraan' => $akunKas['kode'],
                    'kode_bidang'    => '05',
                    'nama_perkiraan' => $akunKas['nama'],
                    'debet'          => $selisih,
                    'kredit'         => 0,
                ];
                $noKi = KasMasuk::generateNoKuitansi('05');
                $km = KasMasuk::create([
                    'no_kuitansi'           => $noKi,
                    'no_bkm'                => $noKi,
                    'jenis_dokumen'         => 'BKM',
                    'tanggal_terima'        => $tanggalLpj,
                    'tgl_transaksi'         => $tanggalLpj,
                    'kode_bagian'           => $kodeBagian,
                    'kode_perkiraan'        => $akunUm['kode'],
                    'nama_perkiraan'        => $akunUm['nama'],
                    'terima_dari'           => $kasbon->penerima,
                    'nama_pembayar'         => $kasbon->penerima,
                    'no_faktur_ref'         => $kasbon->no_kasbon,
                    'tipe_transaksi'        => 'tunai',
                    'metode_bayar'          => 'tunai',
                    'jumlah_tagihan'        => $selisih,
                    'jumlah_diterima'       => $selisih,
                    'jumlah_dibayar'        => $selisih,
                    'status_bayar'          => 'lunas',
                    'keterangan'            => "Pengembalian Sisa Kasbon {$kasbon->no_kasbon} ({$kasbon->penerima})",
                    'kasir_id'              => $userId,
                    'user_id'               => $userId,
                    'is_closed'             => true,
                    'is_pulled_accounting'  => true,
                    'status_tarik_akunting' => true,
                ]);
                KasTransaksi::catatMutasi('masuk', 'Pengembalian Sisa Kasbon', $selisih, "KI {$noKi} - Sisa Kasbon {$kasbon->no_kasbon}", $km, $userId, $tanggalLpj);
            } elseif ($selisih < -0.001) {
                // Kekurangan biaya (reimburse) dibayar tambahan dari Kas Tunai
                $tambahan = abs($selisih);
                $lines[] = [
                    'kode_perkiraan' => $akunKas['kode'],
                    'kode_bidang'    => '05',
                    'nama_perkiraan' => $akunKas['nama'],
                    'debet'          => 0,
                    'kredit'         => $tambahan,
                ];
                $noBkk = KasKeluar::generateNoBkk();
                $kk = KasKeluar::create([
                    'no_bkk'                => $noBkk,
                    'jenis_dokumen'         => 'BKK',
                    'tanggal_keluar'        => $tanggalLpj,
                    'tgl_transaksi'         => $tanggalLpj,
                    'no_bp_ref'             => $kasbon->no_kasbon,
                    'kode_bagian'           => $kodeBagian,
                    'kode_perkiraan'        => $kodeBeban,
                    'nama_perkiraan'        => $namaBeban,
                    'diberikan_kepada'      => $kasbon->penerima,
                    'nama_penerima'         => $kasbon->penerima,
                    'kategori_beban'        => 'umum',
                    'kategori'              => 'umum',
                    'jumlah_keluar'         => $tambahan,
                    'nominal_keluar'        => $tambahan,
                    'metode_bayar'          => 'kas_fisik',
                    'keterangan'            => "Reimburse Kekurangan LPJ Kasbon {$kasbon->no_kasbon}",
                    'kasir_id'              => $userId,
                    'user_id'               => $userId,
                    'is_closed'             => true,
                    'is_pulled_accounting'  => true,
                    'status_tarik_akunting' => true,
                ]);
                KasTransaksi::catatMutasi('keluar', 'Reimburse LPJ Kasbon', $tambahan, "KO {$noBkk} - Selisih LPJ {$kasbon->no_kasbon}", $kk, $userId, $tanggalLpj);
            }

            $lines[] = [
                'kode_perkiraan' => $akunUm['kode'],
                'kode_bidang'    => '05',
                'nama_perkiraan' => $akunUm['nama'],
                'debet'          => 0,
                'kredit'         => $nominalAwal,
            ];

            $jurnalLpj = $acctService->postJurnalUmum([
                'tanggal'    => $tanggalLpj,
                'tipe'       => 'auto',
                'sumber'     => 'kasir',
                'referensi'  => "LPJ-{$kasbon->no_kasbon}",
                'keterangan' => "LPJ Penyelesaian Kasbon {$kasbon->no_kasbon} ({$kasbon->penerima}) -> {$namaBeban}",
                'status'     => 'posted',
                'user_id'    => $userId,
            ], $lines);

            $kasbon->update([
                'status'               => 'selesai',
                'nominal_lpj'          => $nominalLpj,
                'kode_perkiraan_beban' => $kodeBeban,
                'jurnal_lpj_id'        => $jurnalLpj->id,
            ]);
        });

        return redirect()->route('keuangan.anggaran.entry.dp-kasbon')
            ->with('success', "Kasbon {$kasbon->no_kasbon} ({$kasbon->penerima}) telah di-LPJ-kan (Rp " . number_format($nominalLpj, 0, ',', '.') . ") & direklasifikasi ke Beban GL!");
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

        $perkiraanMaster = [
            ['kode' => '6.00.01.01.01.02', 'nama' => 'Beban Operasional Iklan',              'bidang' => '01 - Iklan'],
            ['kode' => '6.00.01.00.01.04', 'nama' => 'Beban Sirkulasi & Ekspedisi',          'bidang' => '02 - Sirkulasi'],
            ['kode' => '6.00.01.00.01.04', 'nama' => 'Beban Umum & SDM / Perlengkapan RT',   'bidang' => '03 - Sekum & SDM'],
            ['kode' => '6.00.01.01.01.03', 'nama' => 'Beban Administrasi Akuntansi',         'bidang' => '04 - Akuntansi'],
            ['kode' => '6.00.01.01.01.02', 'nama' => 'Beban Keuangan & Pajak',               'bidang' => '05 - Keuangan'],
            ['kode' => '5.00.01.01.02',    'nama' => 'Beban Redaksi & Honor Wartawan',        'bidang' => '06 - Redaksi'],
            ['kode' => '6.00.01.01.00.00', 'nama' => 'Beban Operasional Pimpinan',           'bidang' => '07 - Pimpinan'],
        ];

        $rekapCoa = [];
        $grandTotal = 0;

        foreach ($perkiraanMaster as $pm) {
            $bpQ = BuktiPengeluaran::where('kode_perkiraan', $pm['kode'])
                ->where('tanggal_pengajuan', 'like', "{$periode}%")
                ->whereIn('status', ['approved', 'dicairkan_kasir']);

            $totalNominal = (float) $bpQ->sum('nominal_acc');
            $countBp      = $bpQ->count();

            $rekapCoa[] = [
                'kode'     => $pm['kode'],
                'nama'     => $pm['nama'],
                'bidang'   => $pm['bidang'],
                'total'    => $totalNominal,
                'count_bp' => $countBp,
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


