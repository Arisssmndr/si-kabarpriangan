<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AccountingAccountMapping;
use App\Models\Agen;
use App\Models\AkunPerkiraan;
use App\Models\AuditLogAkuntansi;
use App\Models\BuktiPengeluaran;
use App\Models\Customer;
use App\Models\JenisIklan;
use App\Models\JurnalGabMaster;
use App\Models\JurnalUmum;
use App\Models\JurnalUmumDetail;
use App\Models\KasBagianMaster;
use App\Models\MasterPerkiraan;
use App\Models\PeriodeAkuntansi;
use App\Models\SistemConfig;
use App\Models\TutupAnggaran;
use App\Services\AccountingService;
use App\Services\SirkulasiDataService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PengaturanController extends Controller
{
    public function __construct(protected AccountingService $accountingService)
    {
    }

    public function masterCoa(Request $request)
    {
        $query = AkunPerkiraan::query();

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('kode_perkiraan', 'like', "%{$q}%")
                    ->orWhere('nama_perkiraan', 'like', "%{$q}%")
                    ->orWhere('kode_bidang', 'like', "%{$q}%")
                    ->orWhere('nama_bidang', 'like', "%{$q}%");
            });
        }

        if ($request->filled('bidang') && $request->bidang !== 'all') {
            $query->where('kode_bidang', trim((string) $request->bidang));
        }

        if ($request->filled('kepala') && $request->kepala !== 'all') {
            $query->where('kepala', (int) $request->kepala);
        }

        if ($request->filled('level') && $request->level !== 'all') {
            $query->where('level', (int) $request->level);
        }

        if ($request->filled('tipe_coa') && $request->tipe_coa !== 'all') {
            $query->where('is_header', $request->tipe_coa === 'header');
        }

        if ($request->filled('saldo_normal') && $request->saldo_normal !== 'all') {
            $query->where('saldo_normal', strtolower($request->saldo_normal));
        }

        $daftarAkun = $query
            ->orderBy('kode_bidang')
            ->orderBy('kode_perkiraan')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        $daftarBidang = AkunPerkiraan::getDistinctBidang();
        $levelMap = AkunPerkiraan::levelRoleMap();

        $totalSaldoAwalDebet = (float) AkunPerkiraan::where('saldo_normal', 'debet')->sum('saldo_awal');
        $totalSaldoAwalKredit = (float) AkunPerkiraan::where('saldo_normal', 'kredit')->sum('saldo_awal');
        $selisihSaldoAwal = $totalSaldoAwalDebet - $totalSaldoAwalKredit;

        $stats = [
            'total_akun'            => AkunPerkiraan::count(),
            'total_bidang'          => $daftarBidang->count(),
            'total_neraca'          => AkunPerkiraan::whereIn('kepala', [1, 2, 3])->count(),
            'total_laba_rugi'       => AkunPerkiraan::whereNotIn('kepala', [1, 2, 3])->count(),
            'total_header'          => AkunPerkiraan::where('is_header', true)->count(),
            'total_detail'          => AkunPerkiraan::where('is_header', false)->count(),
            'total_saldo_awal'      => (float) AkunPerkiraan::sum('saldo_awal'),
            'saldo_awal_debet'      => $totalSaldoAwalDebet,
            'saldo_awal_kredit'     => $totalSaldoAwalKredit,
            'selisih_saldo_awal'    => $selisihSaldoAwal,
            'is_saldo_awal_balanced'=> abs($selisihSaldoAwal) < 1.0,
        ];

        return view('pages.accounting.pengaturan.coa', compact('daftarAkun', 'daftarBidang', 'stats', 'levelMap'));
    }

    public function storeCoa(Request $request)
    {
        $request->validate([
            'kode_bidang'        => 'required|string|max:10',
            'nama_bidang'        => 'nullable|string|max:120',
            'kode_perkiraan'     => 'required|string|max:60',
            'nama_perkiraan'     => 'required|string|max:150',
            'kepala'             => 'nullable|integer|between:1,9',
            'level'              => 'nullable|integer|between:1,9',
            'is_header'          => 'nullable|boolean',
            'kategori'           => 'nullable|string|max:120',
            'saldo_normal'       => 'nullable|in:debet,kredit',
            'saldo_awal'         => 'nullable|numeric|min:0',
            'saldo_awal_tanggal' => 'nullable|date',
            'deskripsi'          => 'nullable|string|max:255',
        ]);

        $kodeBidang = trim((string) $request->kode_bidang);
        $kodePerkiraan = trim((string) $request->kode_perkiraan);

        $exists = AkunPerkiraan::where('kode_bidang', $kodeBidang)
            ->where('kode_perkiraan', $kodePerkiraan)
            ->exists();
        if ($exists) {
            return redirect()->back()->withInput()->with('error', "Kode Perkiraan {$kodePerkiraan} pada Bidang {$kodeBidang} sudah terdaftar.");
        }

        $existingNamaBidang = AkunPerkiraan::where('kode_bidang', $kodeBidang)
            ->orderBy('id')
            ->value('nama_bidang');
        if (!empty($existingNamaBidang)) {
            $namaBidang = $existingNamaBidang;
        } else {
            $namaBidang = trim((string) $request->input('nama_bidang', ''));
            if ($namaBidang === '') {
                $namaBidang = "BIDANG {$kodeBidang}";
            }
        }

        $kepala = $request->filled('kepala')
            ? (int) $request->kepala
            : AkunPerkiraan::deriveKepalaFromKode($kodePerkiraan);
        $level = $request->filled('level')
            ? (int) $request->level
            : AkunPerkiraan::deriveLevelFromKode($kodePerkiraan);
        $kodeInduk = AkunPerkiraan::deriveParentKodeFromKode($kodePerkiraan);
        $isHeader = $request->has('is_header')
            ? $request->boolean('is_header')
            : AkunPerkiraan::deriveIsHeaderFromKode($kodePerkiraan, $request->nama_perkiraan);
        $saldoNormal = $request->input('saldo_normal')
            ?: AkunPerkiraan::deriveSaldoNormalFromKode($kodePerkiraan);

        $tglSaldoAwal = $request->input('saldo_awal_tanggal') ?: Carbon::today()->startOfYear()->toDateString();
        $periodeSaldoKey = Carbon::parse($tglSaldoAwal)->format('Y-m');
        if ((float) $request->input('saldo_awal', 0) != 0 && PeriodeAkuntansi::isPeriodeLocked($periodeSaldoKey)) {
            return redirect()->back()->withInput()->with('error', "Periode {$periodeSaldoKey} sudah ditutup (terkunci). Tidak dapat menginput saldo awal pada periode terkunci.");
        }

        $akunCreated = AkunPerkiraan::create([
            'kode_bidang'        => $kodeBidang,
            'nama_bidang'        => $namaBidang,
            'kode_perkiraan'     => $kodePerkiraan,
            'kode_induk'         => $kodeInduk,
            'nama_perkiraan'     => trim((string) $request->nama_perkiraan),
            'kepala'             => $kepala,
            'level'              => $level,
            'kategori'           => $request->input('kategori') ?: $namaBidang,
            'saldo_normal'       => $saldoNormal,
            'saldo_awal'         => (float) $request->input('saldo_awal', 0),
            'saldo_awal_tanggal' => $tglSaldoAwal,
            'entitas'            => 'Kabar Priangan',
            'status_aktif'       => true,
            'is_header'          => $isHeader,
            'deskripsi'          => $request->deskripsi,
        ]);

        if (Schema::hasTable('master_perkiraans')) {
            MasterPerkiraan::updateOrCreate(
                ['kode' => $kodePerkiraan],
                [
                    'nama'        => $akunCreated->nama_perkiraan,
                    'kode_bagian' => $kodeBidang,
                    'bidang'      => $namaBidang,
                    'kategori'    => $akunCreated->kategori,
                    'tipe'        => $saldoNormal === 'kredit' ? 'KREDIT' : 'DEBIT',
                    'keterangan'  => $request->deskripsi,
                    'is_active'   => true,
                ]
            );
        }

        AuditLogAkuntansi::catat('TAMBAH_COA', 'MASTER', "Tambah akun [{$namaBidang}] {$kodePerkiraan} - {$request->nama_perkiraan}");

        return redirect()->back()->with('success', 'Kode Perkiraan berhasil ditambahkan.');
    }

    public function updateSaldoAwalCoa(Request $request, int $id)
    {
        $request->validate([
            'saldo_awal'         => 'required|numeric|min:0',
            'saldo_awal_tanggal' => 'nullable|date',
            'nama_perkiraan'     => 'nullable|string|max:150',
            'saldo_normal'       => 'nullable|in:debet,kredit',
            'status_aktif'       => 'nullable|boolean',
            'is_header'          => 'nullable|boolean',
        ]);

        $akun = AkunPerkiraan::findOrFail($id);
        $lama = (float) ($akun->saldo_awal ?? 0);
        $baru = (float) $request->saldo_awal;
        $tglSaldoAwal = $request->input('saldo_awal_tanggal') ?: ($akun->saldo_awal_tanggal?->toDateString() ?: Carbon::today()->startOfYear()->toDateString());
        $periodeSaldoKey = Carbon::parse($tglSaldoAwal)->format('Y-m');
        if ($lama != $baru && PeriodeAkuntansi::isPeriodeLocked($periodeSaldoKey)) {
            return redirect()->back()->with('error', "Periode {$periodeSaldoKey} sudah ditutup (terkunci). Perubahan saldo awal ditolak.");
        }

        $akun->update([
            'nama_perkiraan'     => $request->filled('nama_perkiraan') ? trim((string) $request->nama_perkiraan) : $akun->nama_perkiraan,
            'saldo_normal'       => $request->filled('saldo_normal') ? strtolower((string) $request->saldo_normal) : $akun->saldo_normal,
            'saldo_awal'         => $baru,
            'saldo_awal_tanggal' => $tglSaldoAwal,
            'status_aktif'       => $request->has('status_aktif') ? $request->boolean('status_aktif') : $akun->status_aktif,
            'is_header'          => $request->has('is_header') ? $request->boolean('is_header') : $akun->is_header,
        ]);

        AuditLogAkuntansi::catat(
            'SALDO_AWAL_COA',
            'MASTER',
            "Update COA {$akun->kode_perkiraan} ({$akun->nama_bidang}): Saldo Awal Rp " . number_format($lama, 0, ',', '.') . " -> Rp " . number_format($baru, 0, ',', '.')
        );

        $selisih = (float) AkunPerkiraan::where('saldo_normal', 'debet')->sum('saldo_awal')
            - (float) AkunPerkiraan::where('saldo_normal', 'kredit')->sum('saldo_awal');
        $msg = "Kode Perkiraan {$akun->kode_perkiraan} berhasil diperbarui.";
        if (abs($selisih) >= 1.0) {
            $msg .= ' (Catatan: Total Saldo Awal Debet vs Kredit saat ini masih berselisih Rp ' . number_format(abs($selisih), 0, ',', '.') . ' — pastikan akun penyeimbang/ekuitas sudah diisi).';
        }

        return redirect()->back()->with('success', $msg);
    }

    public function importCoa(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $path = $request->file('file')->getRealPath();
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines || count($lines) === 0) {
            return redirect()->back()->with('error', 'File CSV kosong atau tidak dapat dibaca.');
        }

        $lines[0] = preg_replace('/^\xEF\xBB\xBF/', '', $lines[0]);
        $imported = 0;
        $updated = 0;
        $delimiter = str_contains($lines[0], ';') ? ';' : ',';
        $isBidangFormat = false;

        foreach ($lines as $idx => $line) {
            if ($idx === 0) {
                $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
            }
            $cols = array_map('trim', str_getcsv($line, $delimiter));
            if (count($cols) < 2 || $cols[0] === '') {
                continue;
            }
            if ($idx === 0 && (stripos($cols[0], 'kode') !== false || stripos($cols[0], 'bidang') !== false || stripos($cols[1], 'nama') !== false)) {
                $isBidangFormat = stripos($cols[0], 'bidang') !== false;
                continue;
            }

            if ($isBidangFormat || (preg_match('/^\d{2}$/', $cols[0]) && isset($cols[2]))) {
                // Format standar Accounting per Bidang: kode_bidang, nama_bidang, kode_perkiraan, nama_perkiraan, [saldo_normal], [saldo_awal]
                $kodeBidang = mb_substr($cols[0], 0, 10);
                $namaBidang = mb_substr(($cols[1] ?? '') !== '' ? $cols[1] : ("BIDANG {$kodeBidang}"), 0, 120);
                $kode = mb_substr($cols[2] ?? '', 0, 60);
                $nama = mb_substr($cols[3] ?? '', 0, 150);
                if ($kode === '' || $nama === '') {
                    continue;
                }
                $kepala = AkunPerkiraan::deriveKepalaFromKode($kode);
                $kategori = $namaBidang;
                $saldoNormalRaw = strtolower($cols[4] ?? '');
                if (!in_array($saldoNormalRaw, ['debet', 'kredit'], true)) {
                    $saldoNormalRaw = AkunPerkiraan::deriveSaldoNormalFromKode($kode);
                }
                $saldoAwalCsv = isset($cols[5]) && is_numeric($cols[5]) ? max(0, (float) $cols[5]) : null;
            } else {
                // Format kompatibel lama: kode_perkiraan, nama_perkiraan, kepala, kategori, saldo_normal, [saldo_awal]
                $kodeBidang = null;
                $namaBidang = mb_substr(($cols[3] ?? '') !== '' ? $cols[3] : 'Umum', 0, 120);
                $kode = mb_substr($cols[0], 0, 60);
                $nama = mb_substr($cols[1], 0, 150);
                if ($kode === '' || $nama === '') {
                    continue;
                }
                $kepala = isset($cols[2]) && is_numeric($cols[2])
                    ? (int) $cols[2]
                    : AkunPerkiraan::deriveKepalaFromKode($kode);
                $kepala = ($kepala >= 1 && $kepala <= 9) ? $kepala : 6;
                $kategori = $namaBidang;
                $saldoNormalRaw = strtolower($cols[4] ?? '');
                if (!in_array($saldoNormalRaw, ['debet', 'kredit'], true)) {
                    $saldoNormalRaw = AkunPerkiraan::deriveSaldoNormalFromKode($kode);
                }
                $saldoAwalCsv = isset($cols[5]) && is_numeric($cols[5]) ? max(0, (float) $cols[5]) : null;
            }

            $level = AkunPerkiraan::deriveLevelFromKode($kode);
            $kodeInduk = AkunPerkiraan::deriveParentKodeFromKode($kode);
            $isHeader = AkunPerkiraan::deriveIsHeaderFromKode($kode, $nama);

            $existing = AkunPerkiraan::where('kode_bidang', $kodeBidang)
                ->where('kode_perkiraan', $kode)
                ->first();

            if ($existing) {
                $payload = [
                    'nama_bidang'    => $namaBidang,
                    'nama_perkiraan' => $nama,
                    'kepala'         => $kepala,
                    'level'          => $level,
                    'kode_induk'     => $kodeInduk,
                    'kategori'       => $kategori,
                    'saldo_normal'   => $saldoNormalRaw,
                    'status_aktif'   => true,
                ];
                if ($saldoAwalCsv !== null) {
                    $payload['saldo_awal'] = $saldoAwalCsv;
                }
                $existing->update($payload);
                $updated++;
            } else {
                AkunPerkiraan::create([
                    'kode_bidang'    => $kodeBidang,
                    'nama_bidang'    => $namaBidang,
                    'kode_perkiraan' => $kode,
                    'kode_induk'     => $kodeInduk,
                    'nama_perkiraan' => $nama,
                    'kepala'         => $kepala,
                    'level'          => $level,
                    'kategori'       => $kategori,
                    'saldo_normal'   => $saldoNormalRaw,
                    'saldo_awal'     => $saldoAwalCsv ?? 0,
                    'entitas'        => 'Kabar Priangan',
                    'status_aktif'   => true,
                    'is_header'      => $isHeader,
                ]);
                $imported++;
            }
        }

        if ($imported === 0 && $updated === 0) {
            return redirect()->back()->with('error', 'Tidak ada baris COA valid pada file CSV (format: kode_bidang,nama_bidang,kode_perkiraan,nama_perkiraan,saldo_normal).');
        }

        AuditLogAkuntansi::catat('IMPORT_COA', 'MASTER', "Import CSV COA: {$imported} akun baru, {$updated} akun diperbarui.");

        return redirect()->back()->with('success', "Import COA selesai: {$imported} akun ditambahkan, {$updated} akun diperbarui.");
    }

    public function accountMapping()
    {
        $this->accountingService->ensureAccountMappingsSeeded();
        $mappings = AccountingAccountMapping::orderBy('kategori_modul')->orderBy('label')->get();
        $daftarAkun = AkunPerkiraan::aktif()->detailPostable()->orderBy('kode_perkiraan')->orderBy('kode_bidang')->get();
        $coaCodes = $daftarAkun->pluck('kode_perkiraan')->unique()->all();

        return view('pages.accounting.pengaturan.mapping', compact('mappings', 'daftarAkun', 'coaCodes'));
    }

    public function updateAccountMapping(Request $request)
    {
        $request->validate([
            'mappings' => 'required|array',
        ]);

        $notFound = [];
        $headerRejected = [];
        foreach ($request->mappings as $id => $kodePerkiraan) {
            $mapping = AccountingAccountMapping::find($id);
            if (!$mapping) {
                continue;
            }
            $kodePerkiraan = trim((string) $kodePerkiraan);
            $akun = AkunPerkiraan::where('kode_perkiraan', $kodePerkiraan)->where('status_aktif', true)->first();
            if (!$akun) {
                $notFound[] = "{$mapping->label} ({$kodePerkiraan})";
            } elseif ($akun->is_header) {
                $headerRejected[] = "{$mapping->label} ({$kodePerkiraan} - {$akun->nama_perkiraan})";
            } else {
                $mapping->update([
                    'kode_perkiraan' => $akun->kode_perkiraan,
                    'nama_perkiraan' => $akun->nama_perkiraan,
                ]);
            }
        }

        if (!empty($notFound)) {
            return redirect()->back()->with('error', 'Kode akun tidak terdaftar atau nonaktif di Master COA: ' . implode(', ', $notFound));
        }

        if (!empty($headerRejected)) {
            return redirect()->back()->with('error', 'Akun induk (Header) tidak dapat digunakan untuk transaksi: ' . implode(', ', $headerRejected));
        }

        AuditLogAkuntansi::catat('UPDATE_MAPPING_COA', 'MASTER', 'Memperbarui konfigurasi pemetaan akun COA otomatis sistem.');

        return redirect()->back()->with('success', 'Konfigurasi Mapping Akun COA otomatis berhasil disimpan.');
    }

    public function tutupBuku(Request $request)
    {
        $rawPeriode = trim((string) $request->input('periode_key', ''));
        $periodeKey = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawPeriode) ? $rawPeriode : Carbon::now()->format('Y-m');
        $startDate = Carbon::parse($periodeKey . '-01')->startOfMonth()->toDateString();
        $endDate = Carbon::parse($periodeKey . '-01')->endOfMonth()->toDateString();

        $periodeList = PeriodeAkuntansi::orderByDesc('tahun')->orderByDesc('bulan')->get();
        $unpostedSummary = $this->accountingService->getUnpostedSubledgerSummary($periodeKey);

        $glCheck = JurnalUmumDetail::whereHas('jurnal', function ($q) use ($startDate, $endDate) {
                $q->where('status', 'posted')->whereDate('tanggal', '>=', $startDate)->whereDate('tanggal', '<=', $endDate);
            })
            ->selectRaw('COALESCE(SUM(debet), 0) as total_d, COALESCE(SUM(kredit), 0) as total_k')
            ->first();

        $glTotalDebet = (float) ($glCheck->total_d ?? 0);
        $glTotalKredit = (float) ($glCheck->total_k ?? 0);
        $isGlBalanced = abs($glTotalDebet - $glTotalKredit) < 0.01;

        $tutupAnggaran = Schema::hasTable('tutup_anggarans')
            ? TutupAnggaran::where('periode', $periodeKey)->first()
            : null;
        $bpPendingCount = Schema::hasTable('bukti_pengeluarans')
            ? BuktiPengeluaran::where('tanggal_pengajuan', 'like', "{$periodeKey}%")
                ->whereIn('status', ['pending', 'approved'])
                ->count()
            : 0;

        return view('pages.accounting.pengaturan.tutup_buku', compact(
            'periodeList',
            'periodeKey',
            'unpostedSummary',
            'glTotalDebet',
            'glTotalKredit',
            'isGlBalanced',
            'tutupAnggaran',
            'bpPendingCount'
        ));
    }

    public function prosesTutupBuku(Request $request)
    {
        $request->validate([
            'periode_key' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);
        $periodeKey = $request->periode_key;
        $startDate = Carbon::parse($periodeKey . '-01')->startOfMonth()->toDateString();
        $endDate = Carbon::parse($periodeKey . '-01')->endOfMonth()->toDateString();

        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->with('error', "Periode {$periodeKey} sudah berstatus TERKUNCI sebelumnya.");
        }

        $glCheck = JurnalUmumDetail::whereHas('jurnal', function ($q) use ($startDate, $endDate) {
                $q->where('status', 'posted')->whereDate('tanggal', '>=', $startDate)->whereDate('tanggal', '<=', $endDate);
            })
            ->selectRaw('COALESCE(SUM(debet), 0) as total_d, COALESCE(SUM(kredit), 0) as total_k')
            ->first();
        $glTotalDebet = (float) ($glCheck->total_d ?? 0);
        $glTotalKredit = (float) ($glCheck->total_k ?? 0);
        if (abs($glTotalDebet - $glTotalKredit) >= 0.01) {
            return redirect()->back()->with('error', "Tutup Buku ditolak: General Ledger periode {$periodeKey} belum seimbang (Selisih Rp " . number_format(abs($glTotalDebet - $glTotalKredit), 0, ',', '.') . ").");
        }

        // Cegah tutup buku bila masih ada draft jurnal pada periode tersebut (kecuali force_close)
        $draftCount = JurnalUmum::whereDate('tanggal', '>=', $startDate)->whereDate('tanggal', '<=', $endDate)->where('status', 'draft')->count();
        if ($draftCount > 0 && !$request->boolean('force_close')) {
            return redirect()->back()->with('error', "Masih terdapat {$draftCount} jurnal berstatus DRAFT pada periode {$periodeKey}. Setujui atau selesaikan draft jurnal terlebih dahulu sebelum Tutup Buku.");
        }

        DB::transaction(function () use ($request, $periodeKey, $startDate, $endDate) {
            // Optional: Posting Closing Entry memindahkan Laba/Rugi Bersih periode ke Laba Tahun Berjalan (3.00.03...)
            if ($request->boolean('post_closing_entry')) {
                $existingClosing = JurnalUmum::where('referensi', "CLOSE-{$periodeKey}")
                    ->whereNull('reversed_by_jurnal_id')
                    ->exists();

                if (!$existingClosing) {
                    $glRows = JurnalUmumDetail::whereHas('jurnal', fn ($q) => $q->where('status', 'posted')->whereDate('tanggal', '>=', $startDate)->whereDate('tanggal', '<=', $endDate))
                        ->selectRaw("kode_perkiraan, COALESCE(kode_bidang, '') as kode_bidang, MAX(nama_perkiraan) as nama_perkiraan, COALESCE(SUM(debet), 0) as d, COALESCE(SUM(kredit), 0) as k")
                        ->groupBy('kode_perkiraan', DB::raw("COALESCE(kode_bidang, '')"))
                        ->get();

                    $closingLines = [];
                    $netIncome = 0.0;

                    foreach ($glRows as $row) {
                        $kode = (string) $row->kode_perkiraan;
                        if (!(str_starts_with($kode, '4.') || str_starts_with($kode, '5.') || str_starts_with($kode, '6.') || str_starts_with($kode, '7.') || str_starts_with($kode, '8.') || str_starts_with($kode, '9') || $kode === '99')) {
                            continue;
                        }
                        $net = (float) $row->k - (float) $row->d; // + jika kredit > debet (pendapatan), - jika beban
                        if (abs($net) < 0.01) {
                            continue;
                        }
                        $netIncome += $net;
                        $closingLines[] = [
                            'kode_perkiraan' => $kode,
                            'kode_bidang'    => $row->kode_bidang ?: null,
                            'nama_perkiraan' => $row->nama_perkiraan,
                            'debet'          => $net > 0 ? $net : 0,
                            'kredit'         => $net < 0 ? abs($net) : 0,
                        ];
                    }

                    if (!empty($closingLines)) {
                        $akunLaba = $this->accountingService->getMappedAccount('laba_tahun_berjalan');
                        $tglTutup = Carbon::parse($periodeKey . '-01')->endOfMonth()->toDateString();
                        $gabCls = JurnalUmum::deriveKodeGab('manual', 'auto', "CLOSE-{$periodeKey}");
                        $noJurnal = JurnalUmum::generateNomorJurnal($tglTutup, $gabCls);
                        $sumSide = array_sum(array_column($closingLines, 'debet')) + ($netIncome < 0 ? abs($netIncome) : 0);

                        $jurnal = JurnalUmum::create([
                            'no_jurnal'       => $noJurnal,
                            'tanggal'         => $tglTutup,
                            'tanggal_entry'   => now()->toDateString(),
                            'tipe'            => 'auto',
                            'sumber'          => 'manual',
                            'kode_jurnal_gab' => 'CLS',
                            'jurnal_id_kode'  => JurnalUmum::resolveJurnalIdFromGab('CLS'),
                            'referensi'       => "CLOSE-{$periodeKey}",
                            'keterangan'      => JurnalUmum::formatKeteranganStandar('CLS', ['periode' => $periodeKey, 'tanggal' => $tglTutup], false),
                            'total_debet'     => $sumSide,
                            'total_kredit'    => $sumSide,
                            'is_balanced'     => true,
                            'status'          => 'posted',
                            'user_id'         => auth()->id() ?? 1,
                            'approved_by'     => auth()->id() ?? 1,
                            'approved_at'     => now(),
                        ]);

                        $urutan = 1;
                        foreach ($closingLines as $line) {
                            $akunRef = AkunPerkiraan::where('kode_perkiraan', $line['kode_perkiraan'])
                                ->when(!empty($line['kode_bidang']), fn ($q) => $q->where('kode_bidang', $line['kode_bidang']))
                                ->first()
                                ?? AkunPerkiraan::where('kode_perkiraan', $line['kode_perkiraan'])->first();

                            if (! $akunRef) {
                                throw new \RuntimeException("Posting jurnal penutup ditolak: Kode perkiraan [{$line['kode_perkiraan']}] tidak terdaftar pada Master Bagan Akun (COA).");
                            }

                            JurnalUmumDetail::create([
                                'jurnal_umum_id'    => $jurnal->id,
                                'akun_perkiraan_id' => $akunRef->id,
                                'kode_bidang'       => $line['kode_bidang'] ?: $akunRef->kode_bidang,
                                'kode_perkiraan'    => $akunRef->kode_perkiraan,
                                'nama_perkiraan'    => $akunRef->nama_perkiraan,
                                'debet'             => $line['debet'],
                                'kredit'            => $line['kredit'],
                                'urutan'            => $urutan++,
                            ]);
                        }
                        $akunLabaRef = AkunPerkiraan::where('kode_perkiraan', $akunLaba['kode'])->first();
                        if (! $akunLabaRef) {
                            throw new \RuntimeException("Posting jurnal penutup ditolak: Akun laba tahun berjalan [{$akunLaba['kode']}] tidak terdaftar pada Master Bagan Akun (COA).");
                        }
                        JurnalUmumDetail::create([
                            'jurnal_umum_id'    => $jurnal->id,
                            'akun_perkiraan_id' => $akunLabaRef->id,
                            'kode_bidang'       => $akunLabaRef->kode_bidang ?? '05',
                            'kode_perkiraan'    => $akunLabaRef->kode_perkiraan,
                            'nama_perkiraan'    => $akunLabaRef->nama_perkiraan,
                            'debet'             => $netIncome < 0 ? abs($netIncome) : 0,
                            'kredit'            => $netIncome > 0 ? $netIncome : 0,
                            'urutan'            => $urutan++,
                        ]);
                    }
                }

                // Tutup Buku Akhir Tahun (Desember / flag tutup_tahun): Pindahkan Laba Tahun Berjalan (3.00.03) -> Laba Ditahan (3.00.02)
                $thClosing = (int) substr($periodeKey, 0, 4);
                $blClosing = (int) substr($periodeKey, 5, 2);
                if ($blClosing === 12 || $request->boolean('tutup_tahun')) {
                    $existingYearClose = JurnalUmum::where('referensi', "CLOSE-YEAR-{$thClosing}")
                        ->whereNull('reversed_by_jurnal_id')
                        ->exists();

                    if (!$existingYearClose) {
                        $akunLabaBerjalan = $this->accountingService->getMappedAccount('laba_tahun_berjalan');
                        $akunLabaDitahan = $this->accountingService->getMappedAccount('laba_ditahan');
                        $yearEndDate = Carbon::parse($periodeKey . '-01')->endOfMonth()->toDateString();

                        $awalLabaBerjalan = (float) AkunPerkiraan::where('kode_perkiraan', $akunLabaBerjalan['kode'])->sum('saldo_awal');
                        $glLabaBerjalan = JurnalUmumDetail::whereHas('jurnal', fn ($q) => $q->where('status', 'posted')->whereDate('tanggal', '<=', $yearEndDate))
                            ->where('kode_perkiraan', $akunLabaBerjalan['kode'])
                            ->selectRaw('COALESCE(SUM(kredit - debet), 0) as net')
                            ->value('net');
                        $saldoLabaBerjalan = $awalLabaBerjalan + (float) $glLabaBerjalan;

                        if (abs($saldoLabaBerjalan) >= 0.01) {
                            $this->accountingService->postJurnalUmum([
                                'tanggal'         => $yearEndDate,
                                'tanggal_entry'   => now()->toDateString(),
                                'tipe'            => 'auto',
                                'sumber'          => 'manual',
                                'kode_jurnal_gab' => 'CLS',
                                'referensi'       => "CLOSE-YEAR-{$thClosing}",
                                'keterangan'      => JurnalUmum::formatKeteranganStandar('CLS', ['tahun' => $thClosing, 'tanggal' => $yearEndDate], true),
                                'status'          => 'posted',
                                'user_id'         => auth()->id() ?? 1,
                                'approved_by'     => auth()->id() ?? 1,
                                'approved_at'     => now(),
                            ], [
                                [
                                    'kode_perkiraan' => $akunLabaBerjalan['kode'],
                                    'nama_perkiraan' => $akunLabaBerjalan['nama'],
                                    'debet'          => $saldoLabaBerjalan > 0 ? $saldoLabaBerjalan : 0,
                                    'kredit'         => $saldoLabaBerjalan < 0 ? abs($saldoLabaBerjalan) : 0,
                                ],
                                [
                                    'kode_perkiraan' => $akunLabaDitahan['kode'],
                                    'nama_perkiraan' => $akunLabaDitahan['nama'],
                                    'debet'          => $saldoLabaBerjalan < 0 ? abs($saldoLabaBerjalan) : 0,
                                    'kredit'         => $saldoLabaBerjalan > 0 ? $saldoLabaBerjalan : 0,
                                ],
                            ], true);
                        }
                    }
                }
            }

            $periode = PeriodeAkuntansi::where('periode_key', $periodeKey)->first();
            if ($periode) {
                $periode->update([
                    'status'               => 'terkunci',
                    'ditutup_pada'         => now(),
                    'ditutup_oleh_user_id' => auth()->id() ?? 1,
                ]);
            } else {
                $th = (int) substr($periodeKey, 0, 4);
                $bl = (int) substr($periodeKey, 5, 2);
                PeriodeAkuntansi::create([
                    'tahun'                => $th,
                    'bulan'                => $bl,
                    'periode_key'          => $periodeKey,
                    'status'               => 'terkunci',
                    'ditutup_pada'         => now(),
                    'ditutup_oleh_user_id' => auth()->id() ?? 1,
                    'catatan'              => 'Closing periode bulanan.',
                ]);
            }

            AuditLogAkuntansi::catat('TUTUP_BUKU', 'PERIODE', "Tutup buku periode {$periodeKey}");

            // Sinkronisasi realisasi aktual GL ke kolom realisasi & sisa_rab pada Master COA (AkunPerkiraan)
            $glExpense = $this->accountingService->getGlExpenseActualByBidangAndCoa($periodeKey);
            foreach ($glExpense['by_bidang_coa'] as $bid => $coas) {
                foreach ($coas as $kodeCoa => $realisasiVal) {
                    $akunCoa = AkunPerkiraan::where('kode_perkiraan', $kodeCoa)
                        ->when($bid !== '00', fn ($q) => $q->where('kode_bidang', $bid))
                        ->first();
                    if ($akunCoa) {
                        $rabNominal = (float) ($akunCoa->rab ?? 0);
                        $akunCoa->update([
                            'realisasi' => max(0, $realisasiVal),
                            'sisa_rab'  => $rabNominal > 0 ? max(0, $rabNominal - max(0, $realisasiVal)) : 0,
                        ]);
                    }
                }
            }
        });

        return redirect()->back()->with('success', "Periode {$periodeKey} berhasil ditutup dan dikunci.");
    }

    public function bukaTutupBuku(Request $request)
    {
        $request->validate([
            'periode_key' => 'required|string',
            'alasan'      => 'required|string|min:5|max:255',
        ]);

        DB::transaction(function () use ($request) {
            $periode = PeriodeAkuntansi::where('periode_key', $request->periode_key)->firstOrFail();

            // Jika sebelumnya periode ditutup dengan Closing Entry (bulanan maupun akhir tahun), buat jurnal pembalik agar bisa closing ulang
            $thReopen = (int) substr($request->periode_key, 0, 4);
            $startPeriode = Carbon::parse($request->periode_key . '-01')->startOfMonth()->toDateString();
            $endPeriode   = Carbon::parse($request->periode_key . '-01')->endOfMonth()->toDateString();
            $closingJournals = JurnalUmum::where(function ($q) use ($request, $thReopen, $startPeriode, $endPeriode) {
                    $q->where('referensi', "CLOSE-{$request->periode_key}")
                      ->orWhere(function ($sub) use ($thReopen, $startPeriode, $endPeriode) {
                          $sub->where('referensi', "CLOSE-YEAR-{$thReopen}")
                              ->whereDate('tanggal', '>=', $startPeriode)
                              ->whereDate('tanggal', '<=', $endPeriode);
                      });
                })
                ->where('status', 'posted')
                ->whereNull('reversed_by_jurnal_id')
                ->get();

            foreach ($closingJournals as $closing) {
                $this->accountingService->reverseJurnal(
                    $closing,
                    "Re-open periode {$request->periode_key}: " . trim($request->alasan),
                    $closing->tanggal?->toDateString(),
                    true
                );
            }

            $periode->update([
                'status'  => 'terbuka',
                'catatan' => 'Dibuka kembali: ' . trim($request->alasan),
            ]);

            AuditLogAkuntansi::catat('BUKA_PERIODE', 'PERIODE', "Membuka kembali periode {$request->periode_key}. Alasan: {$request->alasan}");
        });

        return redirect()->back()->with('success', "Periode {$request->periode_key} berhasil dibuka kembali secara terkontrol.");
    }

    public function auditLog(Request $request)
    {
        $query = AuditLogAkuntansi::with('user');

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('aksi', 'like', "%{$q}%")
                    ->orWhere('deskripsi', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($u) use ($q) {
                        $u->where('name', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('modul') && $request->modul !== 'all') {
            $query->where('modul', $request->modul);
        }

        if ($request->filled('dari')) {
            $query->whereDate('created_at', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('created_at', '<=', $request->sampai);
        }

        $logs = $query->latest('id')->paginate(25)->withQueryString();

        $stats = [
            'total_log'     => AuditLogAkuntansi::count(),
            'hari_ini'      => AuditLogAkuntansi::whereDate('created_at', Carbon::today())->count(),
            'total_modul'   => AuditLogAkuntansi::distinct('modul')->count('modul'),
            'user_tercatat' => AuditLogAkuntansi::distinct('user_id')->count('user_id'),
        ];

        return view('pages.accounting.pengaturan.audit_log', compact('logs', 'stats'));
    }

    /**
     * Halaman CRUD Terpusat Pengaturan Tarif & Cut-Off (Kasir, Sirkulasi, Iklan) oleh Divisi Akuntansi.
     * Divisi Kasir, Sirkulasi, & Iklan hanya memiliki akses View-Only (Mode Baca) atas konfigurasi ini.
     */
    public function tarifSirkulasi(Request $request)
    {
        $activeTab = in_array($request->query('tab'), ['kasir', 'sirkulasi', 'iklan'], true)
            ? (string) $request->query('tab')
            : 'sirkulasi';

        $settings = app(SirkulasiDataService::class)->getConfig();
        $isPastCutoff = SistemConfig::hasTimePassed($settings['jam_cutoff']);

        $barisJenis = Schema::hasTable('jenis_iklan') ? JenisIklan::where('tipe_dasar', 'BARIS')->first() : null;
        $mmkBwJenis = Schema::hasTable('jenis_iklan') ? JenisIklan::where('cara_hitung', 'PER_MMK')->where('mode_warna', 'BW')->first() : null;
        $mmkFcJenis = Schema::hasTable('jenis_iklan') ? JenisIklan::where('cara_hitung', 'PER_MMK')->where('mode_warna', 'FC')->first() : null;
        $portalJenis = Schema::hasTable('jenis_iklan')
            ? JenisIklan::where('nama_jenis', 'like', '%Portal Berita%')->orWhere('kode_jenis', 'ONL003')->first()
            : null;

        $iklanSettings = [
            'ppn_persen'                  => SistemConfig::getPpnPersen(),
            'jam_cutoff_iklan'            => substr(SistemConfig::getJamCutoff(), 0, 5),
            'is_past_cutoff'              => SistemConfig::isPastCutoff(),
            'tarif_per_baris'             => $barisJenis ? (int) $barisJenis->tarif_dasar : (int) SistemConfig::get('tarif_per_baris', 22750),
            'minimal_baris'               => (int) SistemConfig::get('minimal_baris', $barisJenis?->min_order ?: 2),
            'maksimal_karakter_per_baris' => (int) SistemConfig::get('maksimal_karakter_per_baris', 32),
            'tarif_mmk_bw'                => $mmkBwJenis ? (int) $mmkBwJenis->tarif_dasar : (int) SistemConfig::get('tarif_mmk_bw', 25000),
            'tarif_mmk_fc'                => $mmkFcJenis ? (int) $mmkFcJenis->tarif_dasar : (int) SistemConfig::get('tarif_mmk_fc', 45000),
            'tarif_portal_berita'         => (int) SistemConfig::get('tarif_portal_berita', $portalJenis ? (int) $portalJenis->tarif_dasar : 750000),
        ];

        $kasirSettings = [
            'kasir_jam_cutoff'         => substr(SistemConfig::getJamCutoffKasir(), 0, 5),
            'is_past_cutoff'           => SistemConfig::isPastCutoffKasir(),
            'kasir_saldo_awal_default' => (int) SistemConfig::get('kasir_saldo_awal_default', 0),
            'bank_utama_nama'          => (string) SistemConfig::get('bank_utama_nama', 'Bank BJB'),
            'kasir_wajib_tutup_shift'  => (string) SistemConfig::get('kasir_wajib_tutup_shift', '1') === '1',
        ];

        return view('pages.accounting.pengaturan.tarif_sirkulasi', compact(
            'activeTab',
            'settings',
            'isPastCutoff',
            'iklanSettings',
            'kasirSettings'
        ));
    }

    public function updateTarifSirkulasi(Request $request)
    {
        $cleanNumber = fn ($val) => (int) preg_replace('/[^0-9]/', '', (string) $val);

        $request->merge([
            'sirkulasi_harga_eceran'     => $cleanNumber($request->input('sirkulasi_harga_eceran')),
            'sirkulasi_harga_langganan'  => $cleanNumber($request->input('sirkulasi_harga_langganan')),
        ]);

        $validated = $request->validate([
            'sirkulasi_harga_eceran'       => 'required|integer|min:100',
            'sirkulasi_harga_langganan'    => 'required|integer|min:100',
            'sirkulasi_jam_cutoff'         => 'required|date_format:H:i',
        ]);

        $labels = [
            'sirkulasi_harga_eceran'       => 'Tarif jual konsinyasi/eceran koran per eksemplar',
            'sirkulasi_harga_langganan'    => 'Tarif langganan rutin per eksemplar',
            'sirkulasi_jam_cutoff'         => 'Batas waktu (Cut-Off) input oplah distribusi harian',
        ];

        foreach ($validated as $key => $val) {
            SistemConfig::set($key, $val, $labels[$key] ?? null);
        }

        \App\Services\SirkulasiDataService::reopenAutoClosedTodayIfNeeded($validated['sirkulasi_jam_cutoff']);

        AuditLogAkuntansi::catat(
            'UPDATE_TARIF_SIRKULASI',
            'MASTER',
            sprintf(
                'Pembaruan Tarif Sirkulasi oleh Akuntansi: Langganan Rp %s, Eceran Rp %s, Cut-Off %s WIB',
                number_format($validated['sirkulasi_harga_langganan'], 0, ',', '.'),
                number_format($validated['sirkulasi_harga_eceran'], 0, ',', '.'),
                $validated['sirkulasi_jam_cutoff']
            )
        );

        return redirect()->route('accounting.pengaturan.tarif-sirkulasi', ['tab' => 'sirkulasi'])
            ->with('success', 'Tarif harga per eksemplar & pengaturan Sirkulasi berhasil disimpan dan otomatis berlaku ke Hitung Penjualan, Faktur, & Credit Note.');
    }

    public function updateTarifIklan(Request $request)
    {
        $cleanCurrency = static function ($value): ?int {
            if ($value === null || $value === '') {
                return null;
            }
            return (int) preg_replace('/[^0-9]/', '', (string) $value);
        };

        $jamCutoffRaw = substr(trim((string) $request->input('jam_cutoff_iklan', '14:00')), 0, 5);
        $mergeData = ['jam_cutoff_iklan' => $jamCutoffRaw];
        foreach (['tarif_per_baris', 'tarif_mmk_bw', 'tarif_mmk_fc', 'tarif_portal_berita'] as $field) {
            if ($request->has($field)) {
                $mergeData[$field] = $cleanCurrency($request->input($field));
            }
        }
        $request->merge($mergeData);

        $validated = $request->validate([
            'ppn_persen'                  => 'required|numeric|min:0|max:100',
            'jam_cutoff_iklan'            => 'required|date_format:H:i',
            'tarif_per_baris'             => 'nullable|integer|min:1000',
            'minimal_baris'               => 'required|integer|min:1|max:50',
            'maksimal_karakter_per_baris' => 'required|integer|min:10|max:200',
            'tarif_mmk_bw'                => 'nullable|integer|min:1000',
            'tarif_mmk_fc'                => 'nullable|integer|min:1000',
            'tarif_portal_berita'         => 'nullable|integer|min:1000',
        ]);

        $descriptions = [
            'ppn_persen'                  => 'Persentase pajak PPN transaksi iklan',
            'jam_cutoff_iklan'            => 'Jam cut-off harian penerimaan iklan & penarikan Akuntansi',
            'tarif_per_baris'             => 'Tarif dasar iklan baris per baris setiap muat',
            'minimal_baris'               => 'Jumlah baris minimal pemesanan iklan baris',
            'maksimal_karakter_per_baris' => 'Batas karakter teks per baris cetak iklan baris',
            'tarif_mmk_bw'                => 'Tarif iklan display hitam putih (BW) per mmk',
            'tarif_mmk_fc'                => 'Tarif iklan display berwarna (FC) per mmk',
            'tarif_portal_berita'         => 'Tarif publikasi berita per portal web Online & Priangan TV',
        ];

        foreach ($validated as $key => $val) {
            if ($val !== null) {
                SistemConfig::set($key, $val, $descriptions[$key] ?? null);
            }
        }

        if (Schema::hasTable('jenis_iklan')) {
            if (!empty($validated['tarif_per_baris'])) {
                JenisIklan::where('tipe_dasar', 'BARIS')->update([
                    'tarif_dasar' => (int) $validated['tarif_per_baris'],
                    'min_order'   => (int) $validated['minimal_baris'],
                ]);
            } else {
                JenisIklan::where('tipe_dasar', 'BARIS')->update([
                    'min_order' => (int) $validated['minimal_baris'],
                ]);
            }
            if (!empty($validated['tarif_mmk_bw'])) {
                JenisIklan::where('cara_hitung', 'PER_MMK')->where('mode_warna', 'BW')
                    ->update(['tarif_dasar' => (int) $validated['tarif_mmk_bw']]);
            }
            if (!empty($validated['tarif_mmk_fc'])) {
                JenisIklan::where('cara_hitung', 'PER_MMK')->where('mode_warna', 'FC')
                    ->update(['tarif_dasar' => (int) $validated['tarif_mmk_fc']]);
            }
            if (!empty($validated['tarif_portal_berita'])) {
                JenisIklan::where('nama_jenis', 'like', '%Portal Berita%')
                    ->orWhere('kode_jenis', 'ONL003')
                    ->update(['tarif_dasar' => (int) $validated['tarif_portal_berita']]);
            }
        }

        AuditLogAkuntansi::catat(
            'UPDATE_TARIF_IKLAN',
            'MASTER',
            "Pembaruan Tarif & Cut-Off Iklan oleh Akuntansi: PPN {$validated['ppn_persen']}%, Cut-Off {$validated['jam_cutoff_iklan']} WIB, Min Baris {$validated['minimal_baris']}"
        );

        return redirect()->route('accounting.pengaturan.tarif-sirkulasi', ['tab' => 'iklan'])
            ->with('success', 'Tarif, PPN, ketentuan iklan baris, & jam cut-off Iklan berhasil disimpan.');
    }

    public function updateTarifKasir(Request $request)
    {
        $cleanCurrency = static fn ($v): int => (int) preg_replace('/[^0-9]/', '', (string) $v);
        $jamCutoffRaw = substr(trim((string) $request->input('kasir_jam_cutoff', '17:00')), 0, 5);

        $request->merge([
            'kasir_jam_cutoff'         => $jamCutoffRaw,
            'kasir_saldo_awal_default' => $cleanCurrency($request->input('kasir_saldo_awal_default', 0)),
        ]);

        $validated = $request->validate([
            'kasir_jam_cutoff'         => 'required|date_format:H:i',
            'kasir_saldo_awal_default' => 'required|integer|min:0',
            'bank_utama_nama'          => 'required|string|max:100',
            'kasir_wajib_tutup_shift'  => 'nullable|boolean',
        ]);

        SistemConfig::set('kasir_jam_cutoff', $validated['kasir_jam_cutoff'], 'Jam cut-off tutup kas harian Divisi Kasir');
        SistemConfig::set('kasir_saldo_awal_default', $validated['kasir_saldo_awal_default'], 'Saldo modal awal shift default Kasir');
        SistemConfig::set('bank_utama_nama', trim($validated['bank_utama_nama']), 'Nama bank utama tujuan setoran Kasir');
        SistemConfig::set('kasir_wajib_tutup_shift', $request->boolean('kasir_wajib_tutup_shift') ? '1' : '0', 'Wajib tutup shift harian kasir sebelum tarik data Akuntansi');

        AuditLogAkuntansi::catat(
            'UPDATE_TARIF_KASIR',
            'MASTER',
            "Pembaruan Kebijakan & Cut-Off Kasir oleh Akuntansi: Cut-Off {$validated['kasir_jam_cutoff']} WIB, Bank Utama {$validated['bank_utama_nama']}"
        );

        return redirect()->route('accounting.pengaturan.tarif-sirkulasi', ['tab' => 'kasir'])
            ->with('success', 'Pengaturan cut-off & kebijakan operasional Kasir berhasil disimpan.');
    }

    /**
     * Halaman Master Kode Jurnal (GAB), Kode Bagian Kas (KI/KO), Template Keterangan, & Sub-Akun COA.
     */
    public function masterGl()
    {
        $this->accountingService->ensureSystemAccountsExist();
        JurnalGabMaster::ensureSeeded();
        KasBagianMaster::ensureSeeded();

        $gabMasters = JurnalGabMaster::orderBy('id')->get();
        $bagianMasters = KasBagianMaster::orderBy('kode_bagian')->get();
        $daftarAkun = AkunPerkiraan::aktif()->detailPostable()->orderBy('kode_perkiraan')->orderBy('kode_bidang')->get();
        $jenisIklanList = Schema::hasTable('jenis_iklan')
            ? JenisIklan::with('kategoriMedia')->where('is_active', true)->orderBy('kategori_media_id')->orderBy('nama_jenis')->get()
            : collect();
        $agenList = Schema::hasTable('agens') ? Agen::orderBy('kode_agen')->get() : collect();
        $customerList = Schema::hasTable('customers') ? Customer::where('tipe', 'iklan')->orderBy('nama_customer')->limit(150)->get() : collect();

        return view('pages.accounting.pengaturan.master_gl', compact(
            'gabMasters',
            'bagianMasters',
            'daftarAkun',
            'jenisIklanList',
            'agenList',
            'customerList'
        ));
    }

    public function storeGabMaster(Request $request)
    {
        $validated = $request->validate([
            'kode_gab'                  => 'required|string|max:20|unique:jurnal_gab_masters,kode_gab',
            'nama_gab'                  => 'required|string|max:120',
            'jurnal_id_kode'            => 'required|integer|min:1|max:99',
            'buku_nama'                 => 'nullable|string|max:120',
            'referensi_prefixes'        => 'nullable|string|max:255',
            'sumber_default'            => 'nullable|string|max:40',
            'format_keterangan'         => 'nullable|string|max:180',
            'format_keterangan_tahunan' => 'nullable|string|max:180',
        ]);

        $validated['kode_gab'] = strtoupper(trim($validated['kode_gab']));
        $validated['is_active'] = true;

        $gab = JurnalGabMaster::create($validated);
        AuditLogAkuntansi::catat('CREATE_GAB_MASTER', 'MASTER', "Menambah Master GAB {$gab->kode_gab} ({$gab->nama_gab})");

        return back()->with('success', "Master Tipe Jurnal GAB {$gab->kode_gab} berhasil ditambahkan.");
    }

    public function updateGabMaster(Request $request, int $id)
    {
        $gab = JurnalGabMaster::findOrFail($id);
        $validated = $request->validate([
            'nama_gab'                  => 'required|string|max:120',
            'jurnal_id_kode'            => 'required|integer|min:1|max:99',
            'buku_nama'                 => 'nullable|string|max:120',
            'referensi_prefixes'        => 'nullable|string|max:255',
            'sumber_default'            => 'nullable|string|max:40',
            'format_keterangan'         => 'nullable|string|max:180',
            'format_keterangan_tahunan' => 'nullable|string|max:180',
            'is_active'                 => 'nullable|boolean',
        ]);
        $validated['is_active'] = $request->boolean('is_active', true);

        $gab->update($validated);
        AuditLogAkuntansi::catat('UPDATE_GAB_MASTER', 'MASTER', "Memperbarui Master GAB {$gab->kode_gab}");

        return back()->with('success', "Master GAB {$gab->kode_gab} berhasil diperbarui.");
    }

    public function storeBagianMaster(Request $request)
    {
        $validated = $request->validate([
            'kode_bagian'      => 'required|string|max:10|unique:kas_bagian_masters,kode_bagian',
            'nama_bagian'      => 'required|string|max:120',
            'nama_divisi'      => 'required|string|max:120',
            'divisi_aliases'   => 'nullable|string|max:255',
            'arah'             => 'required|in:KI,KO,BOTH',
            'kode_gab_ki'      => 'nullable|string|max:20',
            'kode_gab_ko'      => 'nullable|string|max:20',
            'default_coa_kode' => 'nullable|string|max:60',
        ]);

        $validated['kode_bagian'] = str_pad(trim($validated['kode_bagian']), 2, '0', STR_PAD_LEFT);
        $validated['is_active'] = true;

        $bagian = KasBagianMaster::create($validated);
        AuditLogAkuntansi::catat('CREATE_BAGIAN_MASTER', 'MASTER', "Menambah Master Kode Bagian {$bagian->kode_bagian} ({$bagian->nama_bagian})");

        return back()->with('success', "Master Kode Bagian {$bagian->kode_bagian} berhasil ditambahkan.");
    }

    public function updateBagianMaster(Request $request, int $id)
    {
        $bagian = KasBagianMaster::findOrFail($id);
        $validated = $request->validate([
            'nama_bagian'      => 'required|string|max:120',
            'nama_divisi'      => 'required|string|max:120',
            'divisi_aliases'   => 'nullable|string|max:255',
            'arah'             => 'required|in:KI,KO,BOTH',
            'kode_gab_ki'      => 'nullable|string|max:20',
            'kode_gab_ko'      => 'nullable|string|max:20',
            'default_coa_kode' => 'nullable|string|max:60',
            'is_active'        => 'nullable|boolean',
        ]);
        $validated['is_active'] = $request->boolean('is_active', true);

        $bagian->update($validated);
        AuditLogAkuntansi::catat('UPDATE_BAGIAN_MASTER', 'MASTER', "Memperbarui Master Kode Bagian {$bagian->kode_bagian}");

        return back()->with('success', "Master Kode Bagian {$bagian->kode_bagian} berhasil diperbarui.");
    }

    public function updateSubAkunConfig(Request $request)
    {
        $request->validate([
            'jenis_iklan_coa'     => 'nullable|array',
            'agen_coa_piutang'    => 'nullable|array',
            'customer_coa_piutang'=> 'nullable|array',
        ]);

        $updatedCount = 0;
        foreach ((array) $request->input('jenis_iklan_coa', []) as $id => $kode) {
            if ($row = JenisIklan::find((int) $id)) {
                $row->update(['kode_coa_pendapatan' => trim((string) $kode) ?: null]);
                $updatedCount++;
            }
        }
        foreach ((array) $request->input('agen_coa_piutang', []) as $id => $kode) {
            if ($row = Agen::find((int) $id)) {
                $row->update(['kode_coa_piutang' => trim((string) $kode) ?: null]);
                $updatedCount++;
            }
        }
        foreach ((array) $request->input('customer_coa_piutang', []) as $id => $kode) {
            if ($row = Customer::find((int) $id)) {
                $row->update(['kode_coa_piutang' => trim((string) $kode) ?: null]);
                $updatedCount++;
            }
        }

        AuditLogAkuntansi::catat('UPDATE_SUBAKUN_COA', 'MASTER', "Memperbarui pemetaan sub-akun COA ({$updatedCount} entri).");

        return back()->with('success', 'Pemetaan sub-akun COA per Jenis Iklan / Agen / Pemasang berhasil disimpan.');
    }
}
