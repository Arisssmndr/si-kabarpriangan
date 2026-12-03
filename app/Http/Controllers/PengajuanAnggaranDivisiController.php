<?php

namespace App\Http\Controllers;

use App\Models\BuktiPengeluaran;
use App\Models\PengajuanAnggaran;
use App\Services\AnggaranPengajuanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PengajuanAnggaranDivisiController extends Controller
{
    public function __construct(private readonly AnggaranPengajuanService $anggaranService)
    {
    }

    /**
     * Daftar & status pengajuan anggaran khusus untuk divisi/unit pengguna yang sedang login.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $allowedCodes = $user ? $user->allowedAnggaranBidangCodes() : [];
        if (empty($allowedCodes)) {
            abort(403, 'Divisi Anda tidak memiliki akses pengajuan anggaran mandiri.');
        }

        $master21 = BuktiPengeluaran::getMaster21Bidang();
        $allowedBidangs = array_intersect_key($master21, array_flip($allowedCodes));
        $allowedSlugs = $this->anggaranService->getAllowedDivisiSlugs($allowedCodes);

        $tab = (string) $request->get('tab', 'semua');
        $filterBidang = (string) $request->get('kode_bagian', '');
        if ($filterBidang !== '' && !in_array($filterBidang, $allowedCodes, true)) {
            $filterBidang = '';
        }

        $search = trim((string) $request->get('search', ''));
        $bulan = (string) $request->get('bulan', '');
        $tahun = (string) $request->get('tahun', date('Y'));
        $periodeIni = ($tahun && $bulan)
            ? sprintf('%04d-%02d', (int) $tahun, (int) $bulan)
            : date('Y-m');

        // Base scope strictly locked to the user's own division bidangs
        $scopedQuery = PengajuanAnggaran::with(['creator', 'approver', 'disburser', 'buktiPengeluaran.kasKeluar'])
            ->where(function ($q) use ($allowedCodes, $allowedSlugs) {
                $q->whereHas('buktiPengeluaran', function ($bp) use ($allowedCodes) {
                    $bp->whereIn('kode_bagian', $allowedCodes);
                });
                if (!empty($allowedSlugs)) {
                    $q->orWhereIn('divisi', $allowedSlugs);
                }
            });

        // Summary counts across scoped requests
        $allScoped = (clone $scopedQuery)->get();
        $summaryStats = [
            'total'    => $allScoped->count(),
            'pending'  => $allScoped->where('status', 'pending')->count(),
            'approved' => $allScoped->where('status', 'approved')->count(),
            'cair'     => $allScoped->where('status', 'cair')->count(),
            'rejected' => $allScoped->where('status', 'rejected')->count(),
            'nominal_usulan' => (float) $allScoped->sum('nominal_diajukan'),
            'nominal_cair'   => (float) $allScoped->where('status', 'cair')->sum(fn ($r) => (float) ($r->nominal_disetujui ?: $r->nominal_diajukan)),
        ];

        // Hitung Plafon, Realisasi, dan Sisa RAB khusus bidang milik divisi user
        $bidangCards = [];
        $totalPlafon = 0.0;
        $totalRealisasi = 0.0;
        foreach ($allowedBidangs as $kode => $info) {
            $summary = $this->anggaranService->computeBidangBudgetSummary($kode, $periodeIni);
            $bidangCards[$kode] = [
                'kode'         => $kode,
                'nama'         => $info['nama'],
                'nama_lengkap' => $info['nama_lengkap'],
                'slug'         => $info['slug'],
                'plafon'       => $summary['plafon'],
                'realisasi'    => $summary['realisasi'],
                'sisa'         => $summary['sisa'],
            ];
            $totalPlafon += $summary['plafon'];
            $totalRealisasi += $summary['realisasi'];
        }
        $totalSisa = $totalPlafon - $totalRealisasi;

        // Filter query tampilan tabel
        $query = clone $scopedQuery;

        if ($filterBidang !== '') {
            $selectedSlug = $master21[$filterBidang]['slug'] ?? '';
            $query->where(function ($q) use ($filterBidang, $selectedSlug) {
                $q->whereHas('buktiPengeluaran', fn ($bp) => $bp->where('kode_bagian', $filterBidang));
                if ($selectedSlug !== '') {
                    $q->orWhere('divisi', $selectedSlug);
                }
            });
        }

        if (in_array($tab, ['pending', 'approved', 'cair', 'rejected'], true)) {
            $query->where('status', $tab);
        }

        if ($bulan !== '' && $tahun !== '') {
            $query->whereYear('tanggal_pengajuan', (int) $tahun)
                ->whereMonth('tanggal_pengajuan', (int) $bulan);
        } elseif ($tahun !== '') {
            $query->whereYear('tanggal_pengajuan', (int) $tahun);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('no_pengajuan', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%")
                    ->orWhereHas('buktiPengeluaran', function ($bp) use ($search) {
                        $bp->where('no_bp', 'like', "%{$search}%")
                            ->orWhere('no_register_anggaran', 'like', "%{$search}%")
                            ->orWhere('nama_perkiraan', 'like', "%{$search}%")
                            ->orWhere('pemohon', 'like', "%{$search}%");
                    });
            });
        }

        $pengajuanList = $query->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('pages.pengajuan-anggaran.index', compact(
            'user',
            'allowedCodes',
            'allowedBidangs',
            'bidangCards',
            'summaryStats',
            'totalPlafon',
            'totalRealisasi',
            'totalSisa',
            'periodeIni',
            'tab',
            'filterBidang',
            'search',
            'bulan',
            'tahun',
            'pengajuanList'
        ));
    }

    /**
     * Formulir pembuatan pengajuan anggaran divisi yang terkunci pada bidang milik user.
     */
    public function create(Request $request)
    {
        $user = Auth::user();
        $allowedCodes = $user ? $user->allowedAnggaranBidangCodes() : [];
        if (empty($allowedCodes)) {
            abort(403, 'Divisi Anda tidak memiliki akses pengajuan anggaran mandiri.');
        }

        $formData = $this->anggaranService->buildCreateFormData($allowedCodes);
        $requestedDivisi = (string) $request->get('divisi', '');
        $resolved = $requestedDivisi !== '' ? $this->anggaranService->resolveBidang($requestedDivisi) : null;

        if ($resolved && in_array($resolved['kode'], $allowedCodes, true)) {
            $selectedDivisi = $resolved['kode'];
        } else {
            $selectedDivisi = $allowedCodes[0];
        }

        $isSingleBidang = count($allowedCodes) === 1;

        return view('pages.pengajuan-anggaran.create', array_merge($formData, compact(
            'user',
            'allowedCodes',
            'selectedDivisi',
            'isSingleBidang'
        )));
    }

    /**
     * Simpan pengajuan anggaran dari divisi pengusul (status awal wajib Pending untuk ACC Anggaran/Keuangan).
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $allowedCodes = $user ? $user->allowedAnggaranBidangCodes() : [];
        if (empty($allowedCodes)) {
            abort(403, 'Divisi Anda tidak memiliki akses pengajuan anggaran mandiri.');
        }

        $result = $this->anggaranService->storePengajuan($request, $allowedCodes, false);

        if ($result['multi']) {
            return redirect()->route('pengajuan-anggaran.index')
                ->with('success', count($result['created_nos']) . ' rincian pengajuan anggaran [' . implode(', ', $result['created_nos']) . '] berhasil dikirim dan menunggu verifikasi Divisi Anggaran / Keuangan.');
        }

        $pengajuan = $result['pengajuan'];

        return redirect()->route('pengajuan-anggaran.index')
            ->with('success', "Pengajuan Anggaran {$pengajuan->no_pengajuan} (BP: {$result['no_bp']} | {$result['kode_perkiraan']}) berhasil diajukan dan menunggu verifikasi Divisi Anggaran / Keuangan.");
    }

    /**
     * Cetak lembar dokumen pengajuan / voucher untuk pengajuan milik divisi pengguna sendiri.
     */
    public function voucher($id)
    {
        $user = Auth::user();
        $allowedCodes = $user ? $user->allowedAnggaranBidangCodes() : [];
        if (empty($allowedCodes)) {
            abort(403, 'Divisi Anda tidak memiliki akses pengajuan anggaran mandiri.');
        }

        $pengajuan = PengajuanAnggaran::with([
            'creator',
            'approver',
            'disburser',
            'buktiPengeluaran.kasKeluar',
        ])->findOrFail($id);

        if (!$user->isAdmin() && !$user->hasRole('anggaran')) {
            $kodeBagian = $pengajuan->buktiPengeluaran?->kode_bagian;
            if (!$kodeBagian) {
                $resolved = $this->anggaranService->resolveBidang((string) $pengajuan->divisi);
                $kodeBagian = $resolved['kode'] ?? null;
            }

            if (!$kodeBagian || !in_array($kodeBagian, $allowedCodes, true)) {
                abort(403, 'Anda tidak berwenang melihat dokumen anggaran milik divisi lain.');
            }
        }

        return view('pages.keuangan.anggaran.voucher', [
            'pengajuan' => $pengajuan,
            'backRoute' => route('pengajuan-anggaran.index'),
            'backLabel' => '← Kembali ke Pengajuan Anggaran',
        ]);
    }
}
