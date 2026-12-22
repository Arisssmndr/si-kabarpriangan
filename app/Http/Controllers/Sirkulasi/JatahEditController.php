<?php

namespace App\Http\Controllers\Sirkulasi;

use App\Http\Controllers\Controller;
use App\Models\MemoUnlock;
use App\Models\SirkulasiJatahHarian;
use App\Models\SistemConfig;
use App\Services\SirkulasiDataService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class JatahEditController extends Controller
{
    public function __construct(protected SirkulasiDataService $sirkulasi)
    {
    }

    /**
     * Edit Data Penjualan (Input matriks jatah H+1).
     */
    public function index(Request $request)
    {
        $today = Carbon::today();
        $targetTanggal = $request->input('tanggal', Carbon::tomorrow()->toDateString());
        $jurusanPilihan = $request->input('jurusan', 'all');
        $carbonTarget = Carbon::parse($targetTanggal);
        $isFutureDate = $carbonTarget->gt($today);
        $prevTanggal = $carbonTarget->copy()->subDay()->toDateString();

        $daftarAgenAll = $this->sirkulasi->getDaftarAgen()->where('status', 'aktif');
        $savedJatahMap = SirkulasiDataService::getJatahHarianMap($targetTanggal);
        $availableAgenToAdd = $daftarAgenAll
            ->filter(fn ($a) => !isset($savedJatahMap[$a->id]))
            ->sortBy('nama_agen')
            ->values();

        $daftarAgen = $daftarAgenAll;
        if (!empty($savedJatahMap)) {
            $daftarAgen = $daftarAgen->filter(fn ($a) => isset($savedJatahMap[$a->id]));
        }
        if ($jurusanPilihan !== 'all') {
            $daftarAgen = $daftarAgen->where('jurusan_kode', $jurusanPilihan);
        }

        $jatahMeta = Cache::get('jatah_meta_' . $targetTanggal);

        $cfg = $this->sirkulasi->getConfig();
        $hargaEceran = (int) ($cfg['harga_eceran'] ?? 3000);
        $hargaLangganan = (int) ($cfg['harga_langganan'] ?? 3000);

        $matrixJatah = collect([]);
        if (!empty($savedJatahMap)) {
            $matrixJatah = $daftarAgen->map(function ($agen) use ($savedJatahMap, $hargaEceran, $hargaLangganan) {
                $custom = $savedJatahMap[$agen->id] ?? null;
                if (!$custom) {
                    return null;
                }

                $langganan = isset($custom['langganan']) ? (int) $custom['langganan'] : 0;
                $konsinyasi = isset($custom['konsinyasi']) ? (int) $custom['konsinyasi'] : 0;
                $gratis = isset($custom['gratis']) ? (int) $custom['gratis'] : 0;
                $pengenalan = isset($custom['pengenalan']) ? (int) $custom['pengenalan'] : 0;
                $totalJatah = $langganan + $konsinyasi + $gratis + $pengenalan;
                $tarifEceranAgen = $hargaEceran;
                $estimasiOmset = ($langganan * $hargaLangganan) + ($konsinyasi * $tarifEceranAgen);

                return (object)[
                    'agen_id'         => $agen->id,
                    'kode_agen'       => $agen->kode_agen,
                    'nama_agen'       => $agen->nama_agen,
                    'alamat'          => $agen->alamat,
                    'kategori'        => $agen->kategori,
                    'jurusan_kode'    => $agen->jurusan_kode,
                    'jurusan_nama'    => $agen->jurusan_nama,
                    'langganan'       => $langganan,
                    'konsinyasi'      => $konsinyasi,
                    'gratis'          => $gratis,
                    'pengenalan'      => $pengenalan,
                    'total_jatah'     => $totalJatah,
                    'tarif_langganan' => $hargaLangganan,
                    'tarif_eceran'    => $tarifEceranAgen,
                    'estimasi_omset'  => $estimasiOmset,
                ];
            })->filter()->values();
        }

        $hasJatahData = $matrixJatah->isNotEmpty();

        $totalLangganan = $matrixJatah->sum('langganan');
        $totalKonsinyasi = $matrixJatah->sum('konsinyasi');
        $totalGratis = $matrixJatah->sum('gratis');
        $totalPengenalan = $matrixJatah->sum('pengenalan');
        $grandTotalJatah = $matrixJatah->sum('total_jatah');
        $grandTotalOmset = $matrixJatah->sum('estimasi_omset');

        $jurusanList = $this->sirkulasi->getDaftarJurusan();
        $lockReason = $this->sirkulasi->getLockReasonTanggalJatah($targetTanggal);
        $isCutoffLocked = $lockReason !== null;
        $activeMemo = Schema::hasTable('memo_unlocks')
            ? MemoUnlock::whereDate('tanggal_target', $targetTanggal)
                ->where('tujuan_divisi', 'sirkulasi')
                ->latest('id')
                ->first()
            : null;

        $jamCutoffSirkulasi = class_exists(SistemConfig::class) ? SistemConfig::getJamCutoffSirkulasi() : '17:00';
        $user = auth()->user();
        $canManageCutoff = $user && ($user->isAdmin() || $user->hasRole('admin', 'administrator', 'manager', 'sirkulasi', 'akuntansi', 'accounting', 'keuangan'));
        $isPastCutoffToday = Carbon::now()->format('H:i') >= $jamCutoffSirkulasi;

        return view('pages.sirkulasi.jatah.edit', compact(
            'matrixJatah',
            'targetTanggal',
            'prevTanggal',
            'isFutureDate',
            'hasJatahData',
            'availableAgenToAdd',
            'jatahMeta',
            'jurusanPilihan',
            'jurusanList',
            'totalLangganan',
            'totalKonsinyasi',
            'totalGratis',
            'totalPengenalan',
            'grandTotalJatah',
            'grandTotalOmset',
            'today',
            'isCutoffLocked',
            'lockReason',
            'activeMemo',
            'hargaEceran',
            'jamCutoffSirkulasi',
            'canManageCutoff',
            'isPastCutoffToday'
        ));
    }

    /**
     * Simpan perubahan jatah oplah harian.
     */
    public function store(Request $request)
    {
        $targetTanggal = $request->input('tanggal_target', $request->input('tanggal', Carbon::tomorrow()->toDateString()));
        $lockReason = $this->sirkulasi->getLockReasonTanggalJatah($targetTanggal);

        if ($lockReason !== null) {
            return redirect()->route('sirkulasi.jatah.edit', ['tanggal' => $targetTanggal])
                ->with('error', "Perubahan ditolak: {$lockReason} Data oplah yang sudah di-cutoff tidak dapat diubah kembali.");
        }

        if ($request->has('jatah') && is_array($request->input('jatah'))) {
            $existing = SirkulasiDataService::getJatahHarianMap($targetTanggal);
            foreach ($request->input('jatah') as $agenId => $row) {
                $existing[$agenId] = [
                    'langganan'  => max(0, (int) ($row['langganan'] ?? 0)),
                    'konsinyasi' => max(0, (int) ($row['konsinyasi'] ?? 0)),
                    'gratis'     => max(0, (int) ($row['gratis'] ?? 0)),
                    'pengenalan' => max(0, (int) ($row['pengenalan'] ?? 0)),
                ];
            }
            SirkulasiDataService::saveJatahHarianMap($targetTanggal, $existing, auth()->id());
        }

        return redirect()->route('sirkulasi.jatah.edit', ['tanggal' => $targetTanggal])
            ->with('success', "Data jatah tanggal {$targetTanggal} berhasil disimpan.");
    }

    /**
     * Tambahkan satu agen ke daftar pengiriman tanggal tertentu (tanpa mengubah master agen).
     */
    public function addAgen(Request $request)
    {
        $targetTanggal = $request->input('tanggal_target', Carbon::tomorrow()->toDateString());
        $lockReason = $this->sirkulasi->getLockReasonTanggalJatah($targetTanggal);

        if ($lockReason !== null) {
            return redirect()->route('sirkulasi.jatah.edit', ['tanggal' => $targetTanggal])
                ->with('error', "Penambahan ditolak: {$lockReason}");
        }

        $request->validate([
            'agen_id'    => 'required|exists:agens,id',
            'langganan'  => 'nullable|integer|min:0',
            'konsinyasi' => 'nullable|integer|min:0',
            'gratis'     => 'nullable|integer|min:0',
            'pengenalan' => 'nullable|integer|min:0',
        ]);

        $agenId = (int) $request->agen_id;
        $existing = SirkulasiDataService::getJatahHarianMap($targetTanggal);
        $existing[$agenId] = [
            'langganan'  => max(0, (int) $request->input('langganan', 0)),
            'konsinyasi' => max(0, (int) $request->input('konsinyasi', 0)),
            'gratis'     => max(0, (int) $request->input('gratis', 0)),
            'pengenalan' => max(0, (int) $request->input('pengenalan', 0)),
        ];
        SirkulasiDataService::saveJatahHarianMap($targetTanggal, $existing, auth()->id());

        return redirect()->route('sirkulasi.jatah.edit', ['tanggal' => $targetTanggal])
            ->with('success', "Agen berhasil ditambahkan ke jadwal pengiriman tanggal {$targetTanggal}.");
    }

    /**
     * Hapus agen dari daftar pengiriman tanggal tertentu saja (tidak menghapus master agen / saldo piutang).
     */
    public function removeAgen(Request $request)
    {
        $targetTanggal = $request->input('tanggal_target', Carbon::tomorrow()->toDateString());
        $lockReason = $this->sirkulasi->getLockReasonTanggalJatah($targetTanggal);

        if ($lockReason !== null) {
            return redirect()->route('sirkulasi.jatah.edit', ['tanggal' => $targetTanggal])
                ->with('error', "Penghapusan ditolak: {$lockReason}");
        }

        $request->validate([
            'agen_id' => 'required|integer',
        ]);

        $agenId = (int) $request->agen_id;
        $cleanDate = Carbon::parse($targetTanggal)->toDateString();

        if (Schema::hasTable('sirkulasi_jatah_harians')) {
            SirkulasiJatahHarian::whereDate('tanggal', $cleanDate)
                ->where('agen_id', $agenId)
                ->delete();
        }

        $map = Cache::get('jatah_harian_' . $cleanDate, []);
        if (is_array($map) && isset($map[$agenId])) {
            unset($map[$agenId]);
            Cache::put('jatah_harian_' . $cleanDate, $map, now()->addDays(30));
        }

        return redirect()->route('sirkulasi.jatah.edit', ['tanggal' => $targetTanggal])
            ->with('success', "Agen dihapus dari jadwal pengiriman tanggal {$cleanDate} (tidak tercetak di nota).");
    }
}
