<?php

namespace App\Http\Controllers\Sirkulasi;

use App\Http\Controllers\Controller;
use App\Models\AuditLogAkuntansi;
use App\Models\DailyCutoff;
use App\Models\MemoUnlock;
use App\Models\PeriodeAkuntansi;
use App\Models\SistemConfig;
use App\Services\SirkulasiDataService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class JatahTutupController extends Controller
{
    public function __construct(protected SirkulasiDataService $sirkulasi)
    {
    }

    /**
     * Tutup Data Penjualan (Locking Harian & Bulanan sebelum ditarik Akuntansi/Kasir).
     */
    public function index(Request $request)
    {
        $mode = $request->input('mode');
        if (!$mode) {
            if ($request->has('bulan') && !$request->has('tanggal')) {
                $mode = 'bulanan';
            } elseif ($request->has('tanggal') && !$request->has('bulan')) {
                $mode = 'harian';
            } else {
                $mode = 'semua';
            }
        }

        $tanggalPilihan = $request->input('tanggal', Carbon::today()->toDateString());
        $carbonTanggal = Carbon::parse($tanggalPilihan);
        $cutoffRow = Schema::hasTable('daily_cutoffs')
            ? DailyCutoff::with('closedBy')->whereDate('tanggal_edisi', $tanggalPilihan)->first()
            : null;
        $isLockedHarian = (bool) ($cutoffRow && $cutoffRow->is_closed);
        $permintaanBukaHarian = session('request_unlock_harian_' . $tanggalPilihan, Cache::get('request_unlock_harian_' . $tanggalPilihan, null));

        $hasApprovedMemo = false;
        if (Schema::hasTable('memo_unlocks')) {
            $dbMemoHarian = MemoUnlock::forDivision('sirkulasi')
                ->whereDate('tanggal_target', $tanggalPilihan)
                ->latest('id')
                ->first();

            if ($dbMemoHarian) {
                if ($dbMemoHarian->isOpenActive()) {
                    $isLockedHarian = false;
                    $permintaanBukaHarian = null;
                    $hasApprovedMemo = true;
                } elseif ($dbMemoHarian->isRejected() || $dbMemoHarian->isClosedCompleted()) {
                    $permintaanBukaHarian = null;
                } elseif ($dbMemoHarian->isPending() && !$permintaanBukaHarian) {
                    $permintaanBukaHarian = (object)[
                        'id'                 => $dbMemoHarian->nomor_memo,
                        'mode'               => 'harian',
                        'target'             => $tanggalPilihan,
                        'target_label'       => $carbonTanggal->translatedFormat('d F Y'),
                        'kategori_alasan'    => $dbMemoHarian->kategori_urgensi ?: 'Penjualan Baru / Susulan Masuk',
                        'alasan'             => $dbMemoHarian->alasan,
                        'estimasi_eksemplar' => (int) preg_replace('/[^0-9]/', '', (string) $dbMemoHarian->spesifikasi_iklan),
                        'estimasi_nominal'   => (float) $dbMemoHarian->estimasi_nominal,
                        'pemohon'            => $dbMemoHarian->diketahui_oleh ?: 'Staf Sirkulasi',
                        'pemohon_role'       => 'Divisi Sirkulasi & Distribusi',
                        'status'             => 'PENDING',
                        'status_label'       => 'Menunggu Otorisasi Akuntansi',
                        'created_at'         => $dbMemoHarian->created_at ? $dbMemoHarian->created_at->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
                    ];
                }
            }
        }

        $jamCutoffSirkulasi = class_exists(SistemConfig::class) ? SistemConfig::getJamCutoffSirkulasi() : '17:00';
        $isToday = ($tanggalPilihan === Carbon::now('Asia/Jakarta')->toDateString());
        $isPastCutoffToday = class_exists(SistemConfig::class)
            ? SistemConfig::hasTimePassed($jamCutoffSirkulasi)
            : (Carbon::now('Asia/Jakarta')->format('H:i') >= $jamCutoffSirkulasi);

        if (!$isLockedHarian && !$hasApprovedMemo) {
            $savedJatahTarget = SirkulasiDataService::getJatahHarianMap($tanggalPilihan);
            if (!empty($savedJatahTarget)) {
                if (($isToday && $isPastCutoffToday) || ($tanggalPilihan < Carbon::now('Asia/Jakarta')->toDateString())) {
                    SirkulasiDataService::executeTutupHarian($tanggalPilihan, "Sistem Otomatis (Cut-Off {$jamCutoffSirkulasi} WIB)");
                    $isLockedHarian = true;
                }
            }
        }

        $formatIndo = function ($dateStr) {
            $hariIndo = [
                'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
                'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
            ];
            $bulanIndo = [
                'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'April' => 'April',
                'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus',
                'September' => 'September', 'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember',
            ];
            $c = Carbon::parse($dateStr);
            $h = $hariIndo[$c->format('l')] ?? $c->format('l');
            $b = $bulanIndo[$c->format('F')] ?? $c->format('F');
            return "{$h}, {$c->format('d')} {$b} {$c->format('Y')}";
        };

        $formatSingkat = function ($dateStr) {
            $bulanSingkat = [
                'January' => 'Jan', 'February' => 'Feb', 'March' => 'Mar', 'April' => 'Apr',
                'May' => 'Mei', 'June' => 'Jun', 'July' => 'Jul', 'August' => 'Agt',
                'September' => 'Sep', 'October' => 'Okt', 'November' => 'Nov', 'December' => 'Des',
            ];
            $c = Carbon::parse($dateStr);
            $b = $bulanSingkat[$c->format('F')] ?? $c->format('M');
            return "{$c->format('d')} {$b} {$c->format('Y')}";
        };

        $closedAtHarian = ($isLockedHarian && $cutoffRow && $cutoffRow->closed_at)
            ? Carbon::parse($cutoffRow->closed_at)->format('Y-m-d H:i:s')
            : ($isLockedHarian ? Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s') : null);
        $closedByHarian = ($isLockedHarian && $cutoffRow)
            ? ($cutoffRow->closedBy?->name ?? 'Sistem / Admin Sirkulasi')
            : ($isLockedHarian ? (auth()->user()?->name ?? 'Manager Sirkulasi') : null);

        $cfg = $this->sirkulasi->getConfig();
        $hargaEceran = (int) ($cfg['harga_eceran'] ?? 3000);
        $hargaLangganan = (int) ($cfg['harga_langganan'] ?? 3000);

        $harianMap = SirkulasiDataService::getJatahHarianMap($tanggalPilihan);
        $daftarAgenAktif = $this->sirkulasi->getDaftarAgen()->where('status', 'aktif');
        $agenById = $daftarAgenAktif->keyBy('id');

        $harianOplah = 0;
        $harianBerbayar = 0;
        $harianOmset = 0;
        $aggPerRute = [];

        foreach ($harianMap as $agId => $row) {
            if (!is_array($row)) {
                continue;
            }
            $l = (int) ($row['langganan'] ?? 0);
            $k = (int) ($row['konsinyasi'] ?? 0);
            $p = (int) ($row['pengenalan'] ?? 0);
            $g = (int) ($row['gratis'] ?? 0);
            $tot = $l + $k + $p + $g;
            if ($tot <= 0) {
                continue;
            }

            $omsetRow = ($l * $hargaLangganan) + ($k * $hargaEceran);
            $harianOplah += $tot;
            $harianBerbayar += ($l + $k);
            $harianOmset += $omsetRow;

            $ag = $agenById->get((int) $agId);
            $ruteKode = $ag->jurusan_kode ?? '01';
            if (!isset($aggPerRute[$ruteKode])) {
                $aggPerRute[$ruteKode] = ['oplah' => 0, 'berbayar' => 0, 'omset' => 0];
            }
            $aggPerRute[$ruteKode]['oplah'] += $tot;
            $aggPerRute[$ruteKode]['berbayar'] += ($l + $k);
            $aggPerRute[$ruteKode]['omset'] += $omsetRow;
        }

        $harianSaatIni = (object)[
            'tanggal'          => $formatIndo($tanggalPilihan),
            'tanggal_singkat'  => $formatSingkat($tanggalPilihan),
            'tanggal_key'      => $tanggalPilihan,
            'total_oplah_cetak'=> $harianOplah,
            'total_terjual'    => $harianBerbayar,
            'total_retur_eks'  => 0,
            'rasio_retur'      => 0,
            'omset_kotor'      => $harianOmset,
            'potongan_retur'   => 0,
            'omset_bersih'     => $harianOmset,
            'is_locked'        => $isLockedHarian,
            'status'           => $isLockedHarian ? 'LOCKED' : 'OPEN',
            'status_label'     => $isLockedHarian
                ? ($permintaanBukaHarian ? 'Terkunci (Menunggu Persetujuan Akuntansi)' : 'Ready to Pull Akunting & Kasir (Terkunci)')
                : 'Operasional Aktif (Belum Tutup Harian)',
            'closed_at'        => $closedAtHarian,
            'closed_by'        => $closedByHarian,
            'permintaan_buka'  => $permintaanBukaHarian,
            'is_auto_closed'   => str_contains((string) $closedByHarian, 'Otomatis'),
            'jam_cutoff'       => $jamCutoffSirkulasi,
            'is_past_cutoff'   => $isPastCutoffToday,
        ];

        $jurusanList = $this->sirkulasi->getDaftarJurusan();
        $rekapJurusanHarian = $jurusanList->map(function ($j) use ($isLockedHarian, $aggPerRute) {
            $kode = $j->kode ?? $j->kode_jurusan ?? '01';
            $stat = $aggPerRute[$kode] ?? ['oplah' => 0, 'berbayar' => 0, 'omset' => 0];
            return (object)[
                'kode'    => $kode,
                'nama'    => $j->nama_jurusan ?? ('Jurusan ' . $kode),
                'wilayah' => $j->titik_tujuan ?? '-',
                'oplah'   => $stat['oplah'],
                'terjual' => $stat['berbayar'],
                'retur'   => 0,
                'rasio'   => '0.00',
                'omset'   => $stat['omset'],
                'status'  => $isLockedHarian ? 'TERKUNCI' : 'VALID',
            ];
        });

        $riwayatClosingHarian = collect([]);
        if (Schema::hasTable('daily_cutoffs')) {
            $closedDays = DailyCutoff::with('closedBy')
                ->where('is_closed', true)
                ->where('catatan', 'like', '%Sirkulasi%')
                ->orderByDesc('tanggal_edisi')
                ->limit(15)
                ->get();

            foreach ($closedDays as $cd) {
                $tglStr = Carbon::parse($cd->tanggal_edisi)->toDateString();
                $dayMap = SirkulasiDataService::getJatahHarianMap($tglStr);
                $dOplah = 0;
                $dBerbayar = 0;
                $dOmset = 0;
                foreach ($dayMap as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $l = (int) ($row['langganan'] ?? 0);
                    $k = (int) ($row['konsinyasi'] ?? 0);
                    $p = (int) ($row['pengenalan'] ?? 0);
                    $g = (int) ($row['gratis'] ?? 0);
                    $dOplah += ($l + $k + $p + $g);
                    $dBerbayar += ($l + $k);
                    $dOmset += ($l * $hargaLangganan) + ($k * $hargaEceran);
                }

                $isPulled = Schema::hasTable('log_hitung_akuntansi')
                    && \App\Models\LogHitungAkuntansi::sudahDihitung('penjualan_sirkulasi_harian', $tglStr);

                $riwayatClosingHarian->push((object)[
                    'tanggal'            => $formatIndo($tglStr),
                    'tanggal_key'        => $tglStr,
                    'total_oplah_cetak'  => $dOplah,
                    'total_terjual'      => $dBerbayar,
                    'total_retur_eks'    => 0,
                    'rasio_retur'        => 0,
                    'total_omset_bersih' => $dOmset,
                    'status'             => $isPulled ? 'PULLED' : 'LOCKED',
                    'status_label'       => $isPulled ? 'Telah Diproses Akuntansi' : 'Ready to Pull Akunting',
                    'closed_at'          => $cd->closed_at ? Carbon::parse($cd->closed_at)->format('Y-m-d H:i:s') : '-',
                    'closed_by'          => $cd->closedBy?->name ?? 'Sistem / Admin Sirkulasi',
                ]);
            }
        }

        $bulanPilihan = $request->input('bulan', Carbon::now()->format('Y-m'));
        $carbonBulan = Carbon::parse($bulanPilihan . '-01');
        $bulananLockMeta = SirkulasiDataService::getBulananLockMeta($bulanPilihan);
        $isLockedBulanan = $bulananLockMeta !== null;
        $permintaanBukaBulanan = null;

        if (Schema::hasTable('memo_unlocks')) {
            $targetDateBulanCheck = $carbonBulan->copy()->endOfMonth()->toDateString();
            $dbMemoBulanan = MemoUnlock::forDivision('sirkulasi')
                ->whereDate('tanggal_target', $targetDateBulanCheck)
                ->where('nomor_memo', 'like', 'REQ-ULK-B%')
                ->latest('id')
                ->first();

            if ($dbMemoBulanan) {
                if ($dbMemoBulanan->isOpenActive()) {
                    $isLockedBulanan = false;
                    $permintaanBukaBulanan = null;
                } elseif ($dbMemoBulanan->isRejected() || $dbMemoBulanan->isClosedCompleted()) {
                    $permintaanBukaBulanan = null;
                } elseif ($dbMemoBulanan->isPending()) {
                    $permintaanBukaBulanan = (object)[
                        'id'                 => $dbMemoBulanan->nomor_memo,
                        'mode'               => 'bulanan',
                        'target'             => $bulanPilihan,
                        'target_label'       => $carbonBulan->translatedFormat('F Y'),
                        'kategori_alasan'    => $dbMemoBulanan->kategori_urgensi ?: 'Penjualan Baru / Susulan Masuk',
                        'alasan'             => $dbMemoBulanan->alasan,
                        'estimasi_eksemplar' => (int) preg_replace('/[^0-9]/', '', (string) $dbMemoBulanan->spesifikasi_iklan),
                        'estimasi_nominal'   => (float) $dbMemoBulanan->estimasi_nominal,
                        'pemohon'            => $dbMemoBulanan->diketahui_oleh ?: 'Staf Sirkulasi',
                        'pemohon_role'       => 'Divisi Sirkulasi & Distribusi',
                        'status'             => 'PENDING',
                        'status_label'       => 'Menunggu Otorisasi Akuntansi',
                        'created_at'         => $dbMemoBulanan->created_at ? $dbMemoBulanan->created_at->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
                    ];
                }
            }
        }

        $bulanStart = $carbonBulan->copy()->startOfMonth()->toDateString();
        $bulanEnd = $carbonBulan->copy()->endOfMonth()->toDateString();
        $bulananOplah = 0;
        $bulananBerbayar = 0;
        $bulananOmset = 0;

        if (Schema::hasTable('sirkulasi_jatah_harians')) {
            $aggBulan = \App\Models\SirkulasiJatahHarian::whereBetween('tanggal', [$bulanStart, $bulanEnd])
                ->selectRaw('COALESCE(SUM(langganan),0) as l, COALESCE(SUM(konsinyasi),0) as k, COALESCE(SUM(pengenalan),0) as p, COALESCE(SUM(gratis),0) as g')
                ->first();
            if ($aggBulan) {
                $bL = (int) $aggBulan->l;
                $bK = (int) $aggBulan->k;
                $bP = (int) $aggBulan->p;
                $bG = (int) $aggBulan->g;
                $bulananOplah = $bL + $bK + $bP + $bG;
                $bulananBerbayar = $bL + $bK;
                $bulananOmset = ($bL * $hargaLangganan) + ($bK * $hargaEceran);
            }
        }

        $riwayatClosingBulanan = collect([]);
        if (Schema::hasTable('sistem_configs')) {
            $lockedBulanRows = SistemConfig::where('key', 'like', 'sirkulasi_locked_bulanan_%')
                ->orderByDesc('key')
                ->get();
            foreach ($lockedBulanRows as $lbr) {
                $pKey = str_replace('sirkulasi_locked_bulanan_', '', $lbr->key);
                $meta = json_decode((string) $lbr->value, true) ?: [];
                $cBln = Carbon::parse($pKey . '-01');
                $bS = $cBln->copy()->startOfMonth()->toDateString();
                $bE = $cBln->copy()->endOfMonth()->toDateString();
                $rOplah = 0;
                $rOmset = 0;
                if (Schema::hasTable('sirkulasi_jatah_harians')) {
                    $agg = \App\Models\SirkulasiJatahHarian::whereBetween('tanggal', [$bS, $bE])
                        ->selectRaw('COALESCE(SUM(langganan),0) as l, COALESCE(SUM(konsinyasi),0) as k, COALESCE(SUM(pengenalan),0) as p, COALESCE(SUM(gratis),0) as g')
                        ->first();
                    if ($agg) {
                        $rOplah = (int) $agg->l + (int) $agg->k + (int) $agg->p + (int) $agg->g;
                        $rOmset = ((int) $agg->l * $hargaLangganan) + ((int) $agg->k * $hargaEceran);
                    }
                }
                $riwayatClosingBulanan->push((object)[
                    'periode'            => $cBln->translatedFormat('F Y'),
                    'periode_key'        => $pKey,
                    'total_oplah_cetak'  => $rOplah,
                    'total_retur_eks'    => 0,
                    'rasio_retur'        => 0,
                    'total_omset_bersih' => $rOmset,
                    'status'             => 'LOCKED',
                    'status_label'       => 'Ready to Pull Akunting',
                    'closed_at'          => $meta['closed_at'] ?? '-',
                    'closed_by'          => $meta['closed_by'] ?? 'Manager Sirkulasi',
                ]);
            }
        }

        $periodeSaatIni = (object)[
            'periode'           => $carbonBulan->translatedFormat('F Y'),
            'periode_key'       => $bulanPilihan,
            'total_oplah_cetak' => $bulananOplah,
            'total_terjual'     => $bulananBerbayar,
            'total_retur_eks'   => 0,
            'rasio_retur'       => 0,
            'omset_kotor'       => $bulananOmset,
            'potongan_retur'    => 0,
            'omset_bersih'      => $bulananOmset,
            'is_locked'         => $isLockedBulanan,
            'status'            => $isLockedBulanan ? 'LOCKED' : 'OPEN',
            'status_label'      => $isLockedBulanan
                ? ($permintaanBukaBulanan ? 'Terkunci (Menunggu Persetujuan Akuntansi)' : 'Ready to Pull Akunting (Terkunci)')
                : 'Operasional Aktif (Belum Tutup Buku)',
            'closed_at'         => $isLockedBulanan ? ($bulananLockMeta['closed_at'] ?? Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s')) : null,
            'closed_by'         => $isLockedBulanan ? ($bulananLockMeta['closed_by'] ?? 'Manager Sirkulasi') : null,
            'permintaan_buka'   => $permintaanBukaBulanan,
        ];

        $riwayatClosing = $riwayatClosingBulanan;
        $semuaPermintaanBuka = collect([]);

        if (Schema::hasTable('memo_unlocks')) {
            $dbMemos = MemoUnlock::forDivision('sirkulasi')
                ->latest('id')
                ->limit(15)
                ->get();

            foreach ($dbMemos as $m) {
                $existsInList = $semuaPermintaanBuka->contains(fn($item) => is_object($item) && ($item->id ?? '') === $m->nomor_memo);
                if (!$existsInList) {
                    $isBulanan = str_starts_with((string) $m->nomor_memo, 'REQ-ULK-B');
                    $tgt = $isBulanan
                        ? Carbon::parse($m->tanggal_target)->format('Y-m')
                        : Carbon::parse($m->tanggal_target)->toDateString();
                    $tgtLabel = $isBulanan
                        ? Carbon::parse($m->tanggal_target)->translatedFormat('F Y')
                        : Carbon::parse($m->tanggal_target)->translatedFormat('d F Y');
                    [$mStatus, $mLabel] = match (true) {
                        $m->isRejected()        => ['REJECTED', 'Ditolak Akuntansi'],
                        $m->isOpenActive()      => ['APPROVED', 'Disetujui & Dibuka Akuntansi'],
                        $m->isClosedCompleted() => ['CLOSED', 'Selesai & Ditutup Kembali'],
                        default                 => ['PENDING', 'Menunggu Otorisasi Akuntansi'],
                    };

                    $semuaPermintaanBuka->push((object)[
                        'id'                 => $m->nomor_memo,
                        'mode'               => $isBulanan ? 'bulanan' : 'harian',
                        'target'             => $tgt,
                        'target_label'       => $tgtLabel,
                        'kategori_alasan'    => $m->kategori_urgensi ?: 'Penjualan Baru / Susulan Masuk',
                        'alasan'             => $m->alasan,
                        'catatan_akuntansi'  => $m->catatan_akuntansi,
                        'estimasi_eksemplar' => (int) preg_replace('/[^0-9]/', '', (string) $m->spesifikasi_iklan),
                        'estimasi_nominal'   => (float) $m->estimasi_nominal,
                        'pemohon'            => $m->diketahui_oleh ?: 'Staf Sirkulasi',
                        'pemohon_role'       => 'Divisi Sirkulasi & Distribusi',
                        'status'             => $mStatus,
                        'status_label'       => $mLabel,
                        'created_at'         => $m->created_at ? $m->created_at->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
                    ]);
                }
            }
        }

        $user = auth()->user();
        $canDirectUnlock = $user && ($user->isAdmin() || $user->hasRole('akuntansi', 'accounting', 'keuangan'));
        $canManageCutoff = $user && ($user->isAdmin() || $user->hasRole('admin', 'administrator', 'manager', 'sirkulasi', 'akuntansi', 'accounting', 'keuangan'));
        $activeMemo = Schema::hasTable('memo_unlocks')
            ? MemoUnlock::forDivision('sirkulasi')
                ->whereDate('tanggal_target', $tanggalPilihan)
                ->latest('id')
                ->first()
            : null;

        return view('pages.sirkulasi.jatah.tutup', compact(
            'mode',
            'harianSaatIni',
            'tanggalPilihan',
            'rekapJurusanHarian',
            'riwayatClosingHarian',
            'riwayatClosingBulanan',
            'riwayatClosing',
            'periodeSaatIni',
            'bulanPilihan',
            'permintaanBukaHarian',
            'permintaanBukaBulanan',
            'semuaPermintaanBuka',
            'canDirectUnlock',
            'jamCutoffSirkulasi',
            'isPastCutoffToday',
            'canManageCutoff',
            'activeMemo'
        ));
    }

    /**
     * Kunci / Buka Kunci Data Penjualan Harian atau Bulanan.
     */
    public function lock(Request $request)
    {
        $mode = $request->input('mode', 'harian');
        $action = $request->input('action', 'lock');
        $operator = auth()->user()?->name ?? 'Manager Sirkulasi';

        if ($action === 'request_unlock') {
            return $this->requestUnlock($request);
        }

        if ($action === 'cancel_request_unlock') {
            return $this->cancelRequestUnlock($request);
        }

        if ($mode === 'harian') {
            $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
            $formatTanggal = Carbon::parse($tanggal)->translatedFormat('d F Y');

            if ($action === 'unlock') {
                $user = auth()->user();
                $canDirectUnlock = $user && ($user->isAdmin() || $user->hasRole('akuntansi', 'accounting', 'keuangan'));
                if (!$canDirectUnlock) {
                    return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'harian', 'tanggal' => $tanggal])
                        ->with('error', "Akses Ditolak: Sesuai SOP, transaksi yang telah ditutup HANYA DAPAT DIBUKA KEMBALI OLEH BAGIAN AKUNTANSI. Silakan ajukan permohonan buka kunci ke Bagian Akuntansi.");
                }

                session()->forget('locked_harian_' . $tanggal);
                session()->forget('locked_at_' . $tanggal);
                session()->forget('locked_by_' . $tanggal);
                session()->forget('request_unlock_harian_' . $tanggal);
                Cache::forget('locked_harian_' . $tanggal);
                Cache::forget('locked_at_' . $tanggal);
                Cache::forget('locked_by_' . $tanggal);
                Cache::forget('request_unlock_harian_' . $tanggal);

                if (Schema::hasTable('daily_cutoffs')) {
                    DailyCutoff::whereDate('tanggal_edisi', $tanggal)->update(['is_closed' => false]);
                }

                if (Schema::hasTable('memo_unlocks')) {
                    $updated = MemoUnlock::whereDate('tanggal_target', $tanggal)
                        ->where('tujuan_divisi', 'sirkulasi')
                        ->update([
                            'status'                  => 'OPEN',
                            'status_akuntansi'        => 'APPROVED',
                            'dibuka_pada'             => now(),
                            'diterima_akuntansi_pada' => now(),
                        ]);

                    if (!$updated) {
                        MemoUnlock::create([
                            'tanggal_target'          => $tanggal,
                            'nomor_memo'              => 'MEMO/SIRK/' . Carbon::parse($tanggal)->format('Y/m/d'),
                            'kategori_urgensi'        => 'Buka Kunci Harian Sirkulasi',
                            'nama_pemasang'           => 'Divisi Sirkulasi',
                            'spesifikasi_iklan'       => 'Otorisasi Buka Kunci Harian',
                            'estimasi_nominal'        => 0,
                            'alasan'                  => 'Dibuka langsung oleh Divisi Akuntansi (' . $operator . ')',
                            'tujuan_divisi'           => 'sirkulasi',
                            'status_akuntansi'        => 'APPROVED',
                            'diketahui_oleh'          => $operator,
                            'dibuka_oleh_user_id'     => auth()->id() ?? 1,
                            'status'                  => 'OPEN',
                            'dibuka_pada'             => now(),
                            'diterima_akuntansi_pada' => now(),
                        ]);
                    }
                }

                if (class_exists(AuditLogAkuntansi::class) && Schema::hasTable('audit_log_akuntansi')) {
                    AuditLogAkuntansi::catat('BUKA_KUNCI', 'SIRKULASI', "Otorisasi buka kunci data penjualan harian sirkulasi tanggal {$tanggal} oleh {$operator}");
                }

                $semua = collect(session('semua_permintaan_buka', Cache::get('semua_permintaan_buka', [])))
                    ->map(function ($item) use ($tanggal) {
                        if (is_object($item) && $item->mode === 'harian' && $item->target === $tanggal) {
                            $item->status = 'APPROVED';
                            $item->status_label = 'Disetujui & Dibuka Akuntansi';
                            $item->unlocked_at = Carbon::now()->format('Y-m-d H:i:s');
                        }
                        return $item;
                    })->all();
                session()->put('semua_permintaan_buka', $semua);
                Cache::put('semua_permintaan_buka', $semua, now()->addDays(7));

                return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'harian', 'tanggal' => $tanggal])
                    ->with('success', "Kunci Data Penjualan Harian Tanggal {$formatTanggal} ({$tanggal}) berhasil DIBUKA oleh Akuntansi. Staf Sirkulasi sekarang dapat menginput transaksi penjualan susulan.");
            }

            $savedJatah = SirkulasiDataService::getJatahHarianMap($tanggal);
            if (empty($savedJatah)) {
                return redirect()->back()
                    ->with('error', "Cut-Off Gagal: Belum ada data jatah oplah pada edisi {$formatTanggal} ({$tanggal}). Silakan lakukan Salin Jatah atau Edit Jatah terlebih dahulu sebelum melakukan Cut-Off.");
            }

            SirkulasiDataService::executeTutupHarian($tanggal, $operator);

            return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'harian', 'tanggal' => $tanggal])
                ->with('success', "Data Penjualan Harian Edisi {$formatTanggal} ({$tanggal}) berhasil DITUTUP & DIKUNCI (Status: READY TO PULL AKUNTING / REKONSILIASI KASIR). Data jatah dan retur harian terkunci dari perubahan.");
        }

        $periode = $request->input('periode', Carbon::now()->format('Y-m'));
        if (Schema::hasTable('periode_akuntansi') && PeriodeAkuntansi::isPeriodeLocked($periode)) {
            return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'bulanan', 'bulan' => $periode])
                ->with('error', "Periode akuntansi {$periode} sudah ditutup permanen (Close Book). Pengajuan memo buka cut-off ditolak.");
        }
        $formatPeriode = Carbon::parse($periode . '-01')->translatedFormat('F Y');
        $targetDateBulan = Carbon::parse($periode . '-01')->endOfMonth()->toDateString();

        if ($action === 'unlock') {
            $user = auth()->user();
            $canDirectUnlock = $user && ($user->isAdmin() || $user->hasRole('akuntansi', 'accounting', 'keuangan'));
            if (!$canDirectUnlock) {
                return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'bulanan', 'bulan' => $periode])
                    ->with('error', "Akses Ditolak: Sesuai SOP, transaksi yang telah ditutup HANYA DAPAT DIBUKA KEMBALI OLEH BAGIAN AKUNTANSI. Silakan ajukan permohonan buka kunci ke Bagian Akuntansi.");
            }

            SirkulasiDataService::clearBulananLockedInDb($periode);

            if (Schema::hasTable('memo_unlocks')) {
                MemoUnlock::whereDate('tanggal_target', $targetDateBulan)
                    ->where('tujuan_divisi', 'sirkulasi')
                    ->update([
                        'status'                  => 'OPEN',
                        'status_akuntansi'        => 'APPROVED',
                        'dibuka_pada'             => now(),
                        'diterima_akuntansi_pada' => now(),
                    ]);
            }

            if (class_exists(AuditLogAkuntansi::class) && Schema::hasTable('audit_log_akuntansis')) {
                AuditLogAkuntansi::catat('BUKA_KUNCI', 'SIRKULASI', "Otorisasi buka kunci data penjualan bulanan sirkulasi periode {$periode} oleh {$operator}");
            }

            $semua = collect(session('semua_permintaan_buka', Cache::get('semua_permintaan_buka', [])))
                ->map(function ($item) use ($periode) {
                    if (is_object($item) && $item->mode === 'bulanan' && $item->target === $periode) {
                        $item->status = 'APPROVED';
                        $item->status_label = 'Disetujui & Dibuka Akuntansi';
                        $item->unlocked_at = Carbon::now()->format('Y-m-d H:i:s');
                    }
                    return $item;
                })->all();
            session()->put('semua_permintaan_buka', $semua);
            Cache::put('semua_permintaan_buka', $semua, now()->addDays(7));

            return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'bulanan', 'bulan' => $periode])
                ->with('success', "Kunci Data Penjualan Periode Bulanan {$formatPeriode} berhasil DIBUKA oleh Akuntansi.");
        }

        SirkulasiDataService::setBulananLockedInDb($periode, $operator);

        if (Schema::hasTable('memo_unlocks')) {
            MemoUnlock::whereDate('tanggal_target', $targetDateBulan)
                ->where('tujuan_divisi', 'sirkulasi')
                ->where('status', 'OPEN')
                ->update([
                    'status'               => 'CLOSED',
                    'ditutup_kembali_pada' => now(),
                ]);
        }

        session()->forget('request_unlock_bulanan_' . $periode);
        Cache::forget('request_unlock_bulanan_' . $periode);

        return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'bulanan', 'bulan' => $periode])
            ->with('success', "Data Penjualan Periode Bulanan {$formatPeriode} berhasil DITUTUP & DIKUNCI (Status: READY TO PULL AKUNTING). Data jatah dan retur terkunci dari perubahan.");
    }

    /**
     * Pengajuan Permintaan Pembukaan Kunci Transaksi ke Divisi Akuntansi.
     */
    public function requestUnlock(Request $request)
    {
        $mode = $request->input('mode', 'harian');
        $operator = auth()->user()?->name ?? 'Staf Sirkulasi';

        if ($mode === 'harian') {
            $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
            $periodeHarian = substr($tanggal, 0, 7);
            if (Schema::hasTable('periode_akuntansi') && PeriodeAkuntansi::isPeriodeLocked($periodeHarian)) {
                return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'harian', 'tanggal' => $tanggal])
                    ->with('error', "Periode akuntansi {$periodeHarian} sudah ditutup permanen (Close Book). Pengajuan memo buka cut-off ditolak.");
            }
            $formatTanggal = Carbon::parse($tanggal)->translatedFormat('d F Y');
            $isLocked = $this->sirkulasi->isTanggalJatahLocked($tanggal);

            if (!$isLocked) {
                return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'harian', 'tanggal' => $tanggal])
                    ->with('error', "Transaksi penjualan tanggal {$formatTanggal} belum ditutup/dikunci. Data masih dapat diedit secara langsung tanpa perlu meminta izin ke Akuntansi.");
            }

            $request->validate([
                'alasan'             => 'required|string|min:5',
                'kategori_alasan'    => 'nullable|string',
                'estimasi_eksemplar' => 'nullable|integer',
                'estimasi_nominal'   => 'nullable|numeric',
            ], [
                'alasan.required' => 'Alasan permohonan pembukaan transaksi wajib diisi agar dapat diverifikasi oleh Akuntansi.',
                'alasan.min'      => 'Alasan permohonan minimal 5 karakter.',
            ]);

            $requestId = class_exists(MemoUnlock::class) ? MemoUnlock::generateNomorMemoSirkulasi() : ('REQ-ULK-H' . Carbon::parse($tanggal)->format('ymd') . '-' . strtoupper(substr(uniqid(), -4)));
            $estimasiEks = (int) $request->input('estimasi_eksemplar', 0);
            $estimasiNom = (int) str_replace(['.', ','], '', (string) $request->input('estimasi_nominal', 0));
            $kategoriAlasan = $request->input('kategori_alasan', 'Penjualan Baru / Susulan Masuk');

            $requestData = (object)[
                'id'                 => $requestId,
                'mode'               => 'harian',
                'target'             => $tanggal,
                'target_label'       => $formatTanggal,
                'kategori_alasan'    => $kategoriAlasan,
                'alasan'             => $request->input('alasan'),
                'estimasi_eksemplar' => $estimasiEks,
                'estimasi_nominal'   => (float) $estimasiNom,
                'pemohon'            => $operator,
                'pemohon_role'       => 'Divisi Sirkulasi & Distribusi',
                'status'             => 'PENDING',
                'status_label'       => 'Menunggu Otorisasi Akuntansi',
                'created_at'         => Carbon::now()->format('Y-m-d H:i:s'),
            ];

            if (Schema::hasTable('memo_unlocks')) {
                MemoUnlock::updateOrCreate(
                    ['tanggal_target' => $tanggal, 'tujuan_divisi' => 'sirkulasi', 'status_akuntansi' => 'PENDING'],
                    [
                        'nomor_memo'          => $requestId,
                        'kategori_urgensi'    => $kategoriAlasan,
                        'nama_pemasang'       => $operator . ' (Sirkulasi)',
                        'spesifikasi_iklan'   => "Susulan {$estimasiEks} Eks (Harian)",
                        'estimasi_nominal'    => $estimasiNom,
                        'alasan'              => $request->input('alasan'),
                        'diketahui_oleh'      => $operator,
                        'dibuka_oleh_user_id' => auth()->id() ?? 1,
                        'status'              => 'CLOSED',
                    ]
                );
            }

            session()->put('request_unlock_harian_' . $tanggal, $requestData);
            Cache::put('request_unlock_harian_' . $tanggal, $requestData, now()->addDays(7));

            $semua = collect(session('semua_permintaan_buka', Cache::get('semua_permintaan_buka', [])))
                ->reject(fn($item) => is_object($item) && $item->mode === 'harian' && $item->target === $tanggal)
                ->prepend($requestData)->values()->all();
            session()->put('semua_permintaan_buka', $semua);
            Cache::put('semua_permintaan_buka', $semua, now()->addDays(7));

            if (Schema::hasTable('audit_log_akuntansi')) {
                AuditLogAkuntansi::catat('AJUKAN_CUTOFF', 'SIRKULASI', "Pengajuan Memo Buka Cut-Off Sirkulasi Harian {$requestId} untuk tanggal {$tanggal} oleh {$operator}");
            }

            $msg = "Memo permohonan pembukaan transaksi harian tanggal {$formatTanggal} ({$tanggal}) BERHASIL DIKIRIM ke Divisi Akuntansi (Nomor: {$requestId}).";
            if ($request->filled('redirect_to')) {
                return redirect($request->input('redirect_to'))->with('success', $msg);
            }

            return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'harian', 'tanggal' => $tanggal])->with('success', $msg);
        }

        $periode = $request->input('periode', Carbon::now()->format('Y-m'));
        if (Schema::hasTable('periode_akuntansi') && PeriodeAkuntansi::isPeriodeLocked($periode)) {
            return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'bulanan', 'bulan' => $periode])
                ->with('error', "Periode akuntansi {$periode} sudah ditutup permanen (Close Book). Pengajuan memo buka cut-off ditolak.");
        }
        $formatPeriode = Carbon::parse($periode . '-01')->translatedFormat('F Y');
        $targetDateBulan = Carbon::parse($periode . '-01')->endOfMonth()->toDateString();
        $isLocked = SirkulasiDataService::isBulananLockedInDb($periode);

        if (!$isLocked) {
            return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'bulanan', 'bulan' => $periode])
                ->with('error', "Transaksi penjualan periode {$formatPeriode} belum ditutup/dikunci.");
        }

        $request->validate([
            'alasan'             => 'required|string|min:5',
            'kategori_alasan'    => 'nullable|string',
            'estimasi_eksemplar' => 'nullable|integer',
            'estimasi_nominal'   => 'nullable|numeric',
        ], [
            'alasan.required' => 'Alasan permohonan pembukaan transaksi bulanan wajib diisi agar dapat diverifikasi oleh Akuntansi.',
            'alasan.min'      => 'Alasan permohonan minimal 5 karakter.',
        ]);

        $requestId = 'REQ-ULK-B' . Carbon::parse($periode . '-01')->format('ym') . '-' . strtoupper(substr(uniqid(), -4));
        $estimasiEks = (int) $request->input('estimasi_eksemplar', 0);
        $estimasiNom = (int) str_replace(['.', ','], '', (string) $request->input('estimasi_nominal', 0));
        $kategoriAlasan = $request->input('kategori_alasan', 'Penjualan Baru / Susulan Masuk');

        $requestData = (object)[
            'id'                 => $requestId,
            'mode'               => 'bulanan',
            'target'             => $periode,
            'target_label'       => $formatPeriode,
            'kategori_alasan'    => $kategoriAlasan,
            'alasan'             => $request->input('alasan'),
            'estimasi_eksemplar' => $estimasiEks,
            'estimasi_nominal'   => (float) $estimasiNom,
            'pemohon'            => $operator,
            'pemohon_role'       => 'Divisi Sirkulasi & Distribusi',
            'status'             => 'PENDING',
            'status_label'       => 'Menunggu Otorisasi Akuntansi',
            'created_at'         => Carbon::now()->format('Y-m-d H:i:s'),
        ];

        if (Schema::hasTable('memo_unlocks')) {
            MemoUnlock::updateOrCreate(
                ['tanggal_target' => $targetDateBulan, 'tujuan_divisi' => 'sirkulasi', 'status_akuntansi' => 'PENDING'],
                [
                    'nomor_memo'          => $requestId,
                    'kategori_urgensi'    => $kategoriAlasan,
                    'nama_pemasang'       => $operator . ' (Sirkulasi)',
                    'spesifikasi_iklan'   => "Susulan {$estimasiEks} Eks (Bulanan {$periode})",
                    'estimasi_nominal'    => $estimasiNom,
                    'alasan'              => $request->input('alasan'),
                    'diketahui_oleh'      => $operator,
                    'dibuka_oleh_user_id' => auth()->id() ?? 1,
                    'status'              => 'CLOSED',
                ]
            );
        }

        session()->put('request_unlock_bulanan_' . $periode, $requestData);
        Cache::put('request_unlock_bulanan_' . $periode, $requestData, now()->addDays(7));

        $semua = collect(session('semua_permintaan_buka', Cache::get('semua_permintaan_buka', [])))
            ->reject(fn($item) => is_object($item) && $item->mode === 'bulanan' && $item->target === $periode)
            ->prepend($requestData)->values()->all();
        session()->put('semua_permintaan_buka', $semua);
        Cache::put('semua_permintaan_buka', $semua, now()->addDays(7));

        if (class_exists(AuditLogAkuntansi::class) && Schema::hasTable('audit_log_akuntansi')) {
            $operator = auth()->user()?->name ?? 'Staf Sirkulasi';
            AuditLogAkuntansi::catat('BATAL_MEMO_CUTOFF', 'SIRKULASI', "Pembatalan pengajuan Memo Buka Cut-Off Sirkulasi Bulanan periode {$periode} oleh {$operator}");
        }

        return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'bulanan', 'bulan' => $periode])
            ->with('success', "Memo permohonan pembukaan transaksi bulanan periode {$formatPeriode} BERHASIL DIKIRIM ke Divisi Akuntansi (Tiket: {$requestId}).");
    }

    /**
     * Membatalkan permohonan buka kunci transaksi sebelum diproses Akuntansi.
     */
    public function cancelRequestUnlock(Request $request)
    {
        $mode = $request->input('mode', 'harian');

        if ($mode === 'harian') {
            $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
            session()->forget('request_unlock_harian_' . $tanggal);
            Cache::forget('request_unlock_harian_' . $tanggal);

            if (Schema::hasTable('memo_unlocks')) {
                MemoUnlock::forDivision('sirkulasi')
                    ->whereDate('tanggal_target', $tanggal)
                    ->where('status_akuntansi', 'PENDING')
                    ->delete();
            }

            $semua = collect(session('semua_permintaan_buka', Cache::get('semua_permintaan_buka', [])))
                ->reject(fn($item) => is_object($item) && $item->mode === 'harian' && $item->target === $tanggal)
                ->values()->all();
            session()->put('semua_permintaan_buka', $semua);
            Cache::put('semua_permintaan_buka', $semua, now()->addDays(7));

            return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'harian', 'tanggal' => $tanggal])
                ->with('success', "Permintaan pembukaan kunci transaksi harian tanggal {$tanggal} telah dibatalkan.");
        }

        $periode = $request->input('periode', Carbon::now()->format('Y-m'));
        $targetDateBulan = Carbon::parse($periode . '-01')->endOfMonth()->toDateString();
        session()->forget('request_unlock_bulanan_' . $periode);
        Cache::forget('request_unlock_bulanan_' . $periode);

        if (Schema::hasTable('memo_unlocks')) {
            MemoUnlock::forDivision('sirkulasi')
                ->whereDate('tanggal_target', $targetDateBulan)
                ->where('status_akuntansi', 'PENDING')
                ->delete();
        }

        $semua = collect(session('semua_permintaan_buka', Cache::get('semua_permintaan_buka', [])))
            ->reject(fn($item) => is_object($item) && $item->mode === 'bulanan' && $item->target === $periode)
            ->values()->all();
        session()->put('semua_permintaan_buka', $semua);
        Cache::put('semua_permintaan_buka', $semua, now()->addDays(7));

        if (class_exists(AuditLogAkuntansi::class) && Schema::hasTable('audit_log_akuntansi')) {
            $operator = auth()->user()?->name ?? 'Staf Sirkulasi';
            AuditLogAkuntansi::catat('BATAL_MEMO_CUTOFF', 'SIRKULASI', "Pembatalan pengajuan Memo Buka Cut-Off Sirkulasi Bulanan periode {$periode} oleh {$operator}");
        }

        return redirect()->route('sirkulasi.jatah.tutup', ['mode' => 'bulanan', 'bulan' => $periode])
            ->with('success', "Permintaan pembukaan kunci transaksi bulanan periode {$periode} telah dibatalkan.");
    }

    /**
     * Cetak Lembar Dokumen Resmi Memo Buka Cut-Off Sirkulasi.
     */
    public function cetakMemo(string $id)
    {
        $memo = MemoUnlock::with(['dibukaOleh', 'diresponOleh'])->findOrFail($id);
        return view('pages.sirkulasi.jatah.cetak_memo', compact('memo'));
    }
}
