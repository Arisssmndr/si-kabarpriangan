<?php

namespace App\Http\Controllers\Sirkulasi;

use App\Http\Controllers\Controller;
use App\Models\SirkulasiJatahHarian;
use App\Services\SirkulasiDataService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class JatahCopyController extends Controller
{
    public function __construct(protected SirkulasiDataService $sirkulasi)
    {
    }

    /**
     * Copy Data Penjualan (Salin pola alokasi antar-tanggal kerja & cetak bukti).
     */
    public function index(Request $request)
    {
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();
        $lastWeekSameDay = Carbon::tomorrow()->subDays(7);

        $sumberTanggal = $request->input('sumber_tanggal', $today->toDateString());
        $targetTanggal = $request->input('target_tanggal', $tomorrow->toDateString());
        $jurusanPilihan = $request->input('jurusan', 'all');

        $jurusanList = $this->sirkulasi->getDaftarJurusan();
        $targetLockReason = $this->sirkulasi->getLockReasonTanggalJatah($targetTanggal);
        $isTargetLocked = $targetLockReason !== null;

        $daftarAgen = $this->sirkulasi->getDaftarAgen()->where('status', 'aktif');
        if ($jurusanPilihan !== 'all') {
            $daftarAgen = $daftarAgen->where('jurusan_kode', $jurusanPilihan);
        }

        $copiedMap = SirkulasiDataService::getJatahHarianMap($targetTanggal);
        $copiedMeta = Cache::get('jatah_meta_' . $targetTanggal, []);

        $cfg = $this->sirkulasi->getConfig();
        $hargaEceran = (int) ($cfg['harga_eceran'] ?? 3000);
        $hargaLangganan = (int) ($cfg['harga_langganan'] ?? 3000);

        $matrixJatah = $daftarAgen->map(function ($agen) use ($copiedMap, $hargaEceran, $hargaLangganan) {
            $row = $copiedMap[$agen->id] ?? null;
            if (!$row) {
                return null;
            }

            $langganan = (int) ($row['langganan'] ?? 0);
            $konsinyasi = (int) ($row['konsinyasi'] ?? 0);
            $gratis = (int) ($row['gratis'] ?? 0);
            $pengenalan = (int) ($row['pengenalan'] ?? 0);
            $totalJatah = $langganan + $konsinyasi + $gratis + $pengenalan;

            return (object)[
                'agen_id'        => $agen->id,
                'kode_agen'      => $agen->kode_agen,
                'nama_agen'      => $agen->nama_agen,
                'alamat'         => $agen->alamat,
                'kategori'       => $agen->kategori,
                'jurusan_kode'   => $agen->jurusan_kode,
                'jurusan_nama'   => $agen->jurusan_nama,
                'langganan'      => $langganan,
                'konsinyasi'     => $konsinyasi,
                'gratis'         => $gratis,
                'pengenalan'     => $pengenalan,
                'total_jatah'    => $totalJatah,
                'estimasi_omset' => ($langganan * $hargaLangganan) + ($konsinyasi * $hargaEceran),
                'status_pola'    => 'Tersalin',
            ];
        })->filter()->values();

        $hasCopied = $matrixJatah->isNotEmpty();
        $uncopiedCount = $daftarAgen->filter(fn($agen) => !isset($copiedMap[$agen->id]))->count();

        $totalLangganan = $matrixJatah->sum('langganan');
        $totalKonsinyasi = $matrixJatah->sum('konsinyasi');
        $totalGratis = $matrixJatah->sum('gratis');
        $totalPengenalan = $matrixJatah->sum('pengenalan');
        $grandTotalJatah = $matrixJatah->sum('total_jatah');
        $grandTotalOmset = $matrixJatah->sum('estimasi_omset');

        $isFullyCopied = $daftarAgen->isNotEmpty() && $uncopiedCount === 0 && $grandTotalJatah > 0;
        $sumberHasData = $this->hasNonZeroJatahMap(SirkulasiDataService::getJatahHarianMap($sumberTanggal));
        $latestSourceDate = $this->findLatestSourceDate($targetTanggal);

        return view('pages.sirkulasi.jatah.copy', compact(
            'today',
            'tomorrow',
            'lastWeekSameDay',
            'sumberTanggal',
            'targetTanggal',
            'jurusanPilihan',
            'jurusanList',
            'hasCopied',
            'isFullyCopied',
            'uncopiedCount',
            'sumberHasData',
            'latestSourceDate',
            'copiedMeta',
            'isTargetLocked',
            'targetLockReason',
            'matrixJatah',
            'totalLangganan',
            'totalKonsinyasi',
            'totalGratis',
            'totalPengenalan',
            'grandTotalJatah',
            'grandTotalOmset'
        ));
    }

    /**
     * Eksekusi salin pola jatah antar tanggal.
     */
    public function process(Request $request)
    {
        $sumberTanggal = $request->input('sumber_tanggal', Carbon::today()->toDateString());
        $targetTanggal = $request->input('target_tanggal', Carbon::tomorrow()->toDateString());
        $jurusan = $request->input('jurusan', 'all');
        $action = $request->input('action_type', 'stay_and_print');
        $autoLatest = $request->boolean('auto_latest');

        $targetLockReason = $this->sirkulasi->getLockReasonTanggalJatah($targetTanggal);
        if ($targetLockReason !== null) {
            return redirect()->route('sirkulasi.jatah.copy', [
                'sumber_tanggal' => $sumberTanggal,
                'target_tanggal' => $targetTanggal,
                'jurusan'        => $jurusan,
            ])->with('error', "Salin ditolak: {$targetLockReason} Data oplah tanggal tujuan sudah di-cutoff dan tidak dapat diubah.");
        }

        $latestSourceDate = $this->findLatestSourceDate($targetTanggal);
        if ($autoLatest) {
            if (!$latestSourceDate) {
                return redirect()->route('sirkulasi.jatah.copy', [
                    'sumber_tanggal' => $sumberTanggal,
                    'target_tanggal' => $targetTanggal,
                    'jurusan'        => $jurusan,
                ])->with('error', "Tidak ditemukan data oplah pada tanggal-tanggal sebelum {$targetTanggal}. Silakan isi terlebih dahulu melalui menu Input Oplah Harian.");
            }
            $sumberTanggal = $latestSourceDate;
        }

        if ($sumberTanggal === $targetTanggal) {
            return redirect()->route('sirkulasi.jatah.copy', [
                'sumber_tanggal' => $sumberTanggal,
                'target_tanggal' => $targetTanggal,
                'jurusan'        => $jurusan,
            ])->with('error', 'Tanggal asal dan tanggal tujuan tidak boleh sama.');
        }

        $sumberSavedMap = SirkulasiDataService::getJatahHarianMap($sumberTanggal);
        if (empty($sumberSavedMap) || !$this->hasNonZeroJatahMap($sumberSavedMap)) {
            $sumberFmt = Carbon::parse($sumberTanggal)->format('d/m/Y');
            $hint = $latestSourceDate
                ? ' Data terbaru tersedia pada ' . Carbon::parse($latestSourceDate)->format('d/m/Y') . ' — gunakan tombol "Salin Terbaru" di atas.'
                : ' Silakan pilih tanggal lain yang sudah memiliki data oplah.';

            return redirect()->route('sirkulasi.jatah.copy', [
                'sumber_tanggal' => $sumberTanggal,
                'target_tanggal' => $targetTanggal,
                'jurusan'        => $jurusan,
            ])->with('error', "Data oplah tanggal {$sumberFmt} tidak ditemukan atau masih kosong.{$hint}");
        }

        $daftarAgen = $this->sirkulasi->getDaftarAgen()->where('status', 'aktif');
        if ($jurusan !== 'all') {
            $daftarAgen = $daftarAgen->where('jurusan_kode', $jurusan);
        }

        $targetSavedMap = SirkulasiDataService::getJatahHarianMap($targetTanggal);
        $targetHasRealData = $this->hasNonZeroJatahMap($targetSavedMap);

        $agenToCopy = $targetHasRealData
            ? $daftarAgen->filter(fn($agen) => !isset($targetSavedMap[$agen->id]))
            : $daftarAgen;

        if ($agenToCopy->isEmpty()) {
            return redirect()->route('sirkulasi.jatah.copy', [
                'sumber_tanggal' => $sumberTanggal,
                'target_tanggal' => $targetTanggal,
                'jurusan'        => $jurusan,
            ])->with('error', "Data jatah untuk tanggal {$targetTanggal} sudah tersedia. Gunakan menu Input Oplah Harian untuk mengubah alokasi agen.");
        }

        $copiedCount = 0;

        foreach ($agenToCopy as $agen) {
            $src = $sumberSavedMap[$agen->id] ?? null;
            if (!is_array($src)) {
                continue;
            }

            $targetSavedMap[$agen->id] = [
                'langganan'  => (int) ($src['langganan'] ?? 0),
                'konsinyasi' => (int) ($src['konsinyasi'] ?? 0),
                'gratis'     => (int) ($src['gratis'] ?? 0),
                'pengenalan' => (int) ($src['pengenalan'] ?? 0),
            ];
            $copiedCount++;
        }

        if ($copiedCount === 0) {
            return redirect()->route('sirkulasi.jatah.copy', [
                'sumber_tanggal' => $sumberTanggal,
                'target_tanggal' => $targetTanggal,
                'jurusan'        => $jurusan,
            ])->with('error', "Data jatah tanggal {$sumberTanggal} tidak memiliki alokasi agen untuk rute yang dipilih.");
        }

        SirkulasiDataService::saveJatahHarianMap($targetTanggal, $targetSavedMap, auth()->id());
        Cache::put('jatah_meta_' . $targetTanggal, [
            'copied_from' => $sumberTanggal,
            'copied_at'   => now()->format('d/m/Y H:i'),
            'copied_by'   => auth()->user()?->name ?? 'Operator',
        ], now()->addDays(30));

        if ($action === 'go_to_edit') {
            return redirect()->route('sirkulasi.jatah.edit', ['tanggal' => $targetTanggal, 'jurusan' => $jurusan])
                ->with('success', "Data jatah berhasil disalin dari {$sumberTanggal} ke {$targetTanggal}.");
        }

        return redirect()->route('sirkulasi.jatah.copy', [
            'sumber_tanggal' => $sumberTanggal,
            'target_tanggal' => $targetTanggal,
            'jurusan'        => $jurusan,
        ])->with('success', "Data jatah berhasil disalin dari {$sumberTanggal} ke {$targetTanggal} ({$copiedCount} agen).");
    }

    protected function hasNonZeroJatahMap(array $map): bool
    {
        foreach ($map as $row) {
            if (!is_array($row)) {
                continue;
            }
            $sum = (int) ($row['langganan'] ?? 0)
                + (int) ($row['konsinyasi'] ?? 0)
                + (int) ($row['pengenalan'] ?? 0)
                + (int) ($row['gratis'] ?? 0);
            if ($sum > 0) {
                return true;
            }
        }

        return false;
    }

    protected function findLatestSourceDate(string $beforeDate): ?string
    {
        if (!Schema::hasTable('sirkulasi_jatah_harians')) {
            return null;
        }

        $latest = SirkulasiJatahHarian::whereDate('tanggal', '<', $beforeDate)
            ->whereRaw('(langganan + konsinyasi + pengenalan + gratis) > 0')
            ->max('tanggal');

        return $latest ? Carbon::parse($latest)->toDateString() : null;
    }
}
