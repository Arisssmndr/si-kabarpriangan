<?php

namespace App\Services;

use App\Models\AkunPerkiraan;
use App\Models\AnggaranRab;
use App\Models\BuktiPengeluaran;
use App\Models\KasKeluar;
use App\Models\MasterPerkiraan;
use App\Models\PengajuanAnggaran;
use App\Models\PeriodeAkuntansi;
use App\Models\User;
use App\Models\VendorTagihan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AnggaranPengajuanService
{
    /**
     * Alias slug yang umum dipakai oleh divisi pengusul ke kode bagian resmi (01-21).
     */
    private const SLUG_ALIASES = [
        'sekum'          => '03',
        'umum'           => '03',
        'sdm'            => '03',
        'accounting'     => '04',
        'teknik_redaksi' => '08',
        'online'         => '21',
    ];

    /**
     * Selesaikan input bidang (kode '01'..'21', slug resmi, atau alias) menjadi metadata bidang resmi.
     */
    public function resolveBidang(string $input): ?array
    {
        $normalized = strtolower(trim($input));
        if ($normalized === '') {
            return null;
        }

        $master21 = BuktiPengeluaran::getMaster21Bidang();

        // Cocokkan langsung dengan kode bidang (mis. '01', '21')
        $padded = ctype_digit($normalized) ? str_pad($normalized, 2, '0', STR_PAD_LEFT) : $input;
        if (isset($master21[$padded])) {
            return $master21[$padded];
        }

        // Cocokkan dengan slug resmi pada master 21 bidang
        foreach ($master21 as $info) {
            if (strtolower($info['slug']) === $normalized) {
                return $info;
            }
        }

        // Cocokkan dengan alias umum
        if (isset(self::SLUG_ALIASES[$normalized])) {
            $kode = self::SLUG_ALIASES[$normalized];
            return $master21[$kode] ?? null;
        }

        return null;
    }

    /**
     * Kumpulkan semua nilai divisi (slug resmi + alias historis) yang berkorespondensi dengan daftar kode bagian.
     *
     * @param list<string> $allowedCodes
     * @return list<string>
     */
    public function getAllowedDivisiSlugs(array $allowedCodes): array
    {
        $master21 = BuktiPengeluaran::getMaster21Bidang();
        $slugs = [];

        foreach ($allowedCodes as $kode) {
            if (isset($master21[$kode]['slug'])) {
                $slugs[] = $master21[$kode]['slug'];
            }
        }

        foreach (self::SLUG_ALIASES as $alias => $kode) {
            if (in_array($kode, $allowedCodes, true)) {
                $slugs[] = $alias;
            }
        }

        return array_values(array_unique($slugs));
    }

    /**
     * Resolve user ID penginput yang valid dari sesi aktif atau fallback aman.
     */
    protected function resolveActorUserId(): int
    {
        return (int) (Auth::id()
            ?? User::where('role', 'anggaran')->value('id')
            ?? User::where('role', 'administrator')->value('id')
            ?? User::value('id')
            ?? 1);
    }

    /**
     * Tentukan nilai RAB efektif satu perkiraan: memakai nilai ketetapan rapat (plafon_anggaran) bila sudah ditetapkan,
     * atau fallback ke alokasi default sebelum rapat anggaran menetapkan plafon resmi periode tersebut.
     */
    public function resolveEffectiveRabAmount(?AnggaranRab $customRab, float $defaultAlokasi): float
    {
        if ($customRab && ($customRab->rab_ditetapkan || $customRab->plafon_anggaran !== null)) {
            return (float) $customRab->plafon_anggaran;
        }

        return $defaultAlokasi;
    }

    /**
     * Hitung ringkasan COA, pengajuan awal, plafon RAB, realisasi terpakai, dan sisa plafon satu bidang pada periode YYYY-MM.
     */
    public function computeBidangBudgetSummary(string $kodeBagian, string $periode): array
    {
        $master21 = BuktiPengeluaran::getMaster21Bidang();
        $info = $master21[$kodeBagian] ?? null;

        $coaRaw = BuktiPengeluaran::getCoaPerBidang($kodeBagian);
        $customRabs = AnggaranRab::where('periode', $periode)
            ->where('kode_bagian', $kodeBagian)
            ->get()
            ->keyBy('kode_perkiraan');

        $bpBidang = BuktiPengeluaran::where('kode_bagian', $kodeBagian)
            ->where('tanggal_pengajuan', 'like', "{$periode}%")
            ->whereIn('status', ['approved', 'dicairkan_kasir'])
            ->get();

        // Pakai nominal KasKeluar aktif (non-void) jika BP sudah dicairkan kasir, sehingga void kasir otomatis mengembalikan pagu
        $kasKeluarByBp = ($bpBidang->isNotEmpty() && Schema::hasTable('kas_keluars'))
            ? KasKeluar::whereIn('bp_id', $bpBidang->pluck('id'))->get()->groupBy('bp_id')
            : collect();

        $resolveBpEffectiveRealisasi = function (BuktiPengeluaran $bp) use ($kasKeluarByBp): float {
            if ($bp->status === 'dicairkan_kasir' && $kasKeluarByBp->has($bp->id)) {
                $kks = $kasKeluarByBp->get($bp->id);
                $aktif = $kks->filter(fn ($k) => !$k->status_void);
                if ($aktif->isEmpty()) {
                    return 0.0;
                }
                return (float) $aktif->sum(fn ($k) => (float) ($k->nominal_keluar > 0 ? $k->nominal_keluar : $k->jumlah_keluar));
            }
            return (float) $bp->nominal_acc;
        };

        $apBidang = Schema::hasTable('vendor_tagihans') && Schema::hasColumn('vendor_tagihans', 'kode_bidang')
            ? VendorTagihan::where('kode_bidang', $kodeBagian)
                ->where('tanggal_tagihan', 'like', "{$periode}%")
                ->whereNotIn('status', ['batal', 'draft'])
                ->get()
            : collect();

        $glData = app(AccountingService::class)->getGlExpenseActualByBidangAndCoa($periode);
        $glByCoaBidang = $glData['by_bidang_coa'][$kodeBagian] ?? [];

        $pendingReserved = (float) BuktiPengeluaran::where('kode_bagian', $kodeBagian)
            ->where('tanggal_pengajuan', 'like', "{$periode}%")
            ->where('status', 'pending')
            ->sum('nominal_pengajuan');

        $coaListParsed = [];
        $sumPengajuanAwal = 0.0;
        $sumPlafonCoa = 0.0;

        foreach ($coaRaw as $c) {
            /** @var AnggaranRab|null $customRab */
            $customRab = $customRabs[$c['kode']] ?? null;
            $realisasiCoaBp = (float) $bpBidang->where('kode_perkiraan', $c['kode'])->sum($resolveBpEffectiveRealisasi);
            $realisasiCoaAp = (float) $apBidang->where('kode_perkiraan_beban', $c['kode'])->sum('dpp');
            $realisasiCoa = $realisasiCoaBp + $realisasiCoaAp;
            $glCoa = (float) ($glByCoaBidang[$c['kode']] ?? 0.0);
            $pengajuanAwalCoa = (float) ($customRab?->pengajuan_awal ?? 0);
            $alokasiCoa = $this->resolveEffectiveRabAmount($customRab, (float) ($c['alokasi'] ?? 0));

            $coaListParsed[] = [
                'kode'              => $c['kode'],
                'nama'              => $c['nama'],
                'pengajuan_awal'    => $pengajuanAwalCoa,
                'alokasi'           => $alokasiCoa,
                'rab_ditetapkan'    => (bool) ($customRab?->rab_ditetapkan || ($customRab && $customRab->plafon_anggaran !== null)),
                'realisasi'         => $realisasiCoa,
                'gl_realisasi'      => $glCoa,
                'sisa'              => $alokasiCoa - $realisasiCoa,
                'usulan_keterangan' => (string) ($customRab?->usulan_keterangan ?? ''),
                'keterangan'        => (string) ($customRab?->keterangan ?? ''),
            ];

            $sumPengajuanAwal += $pengajuanAwalCoa;
            $sumPlafonCoa += $alokasiCoa;
        }

        $hasAnyFinalizedRab = $customRabs->contains(
            fn (AnggaranRab $r) => $r->rab_ditetapkan || $r->plafon_anggaran !== null
        );

        $plafonBidang = ($sumPlafonCoa > 0 || $hasAnyFinalizedRab)
            ? $sumPlafonCoa
            : (float) ($info['default_plafon'] ?? 0);

        $realisasiBpBidang = (float) $bpBidang->sum($resolveBpEffectiveRealisasi);
        $apKomitmen = (float) $apBidang->sum('dpp');
        $realisasiBidang = $realisasiBpBidang + $apKomitmen;
        $glRealisasiTotal = (float) ($glData['by_bidang'][$kodeBagian] ?? 0.0);

        return [
            'pengajuan_awal'     => $sumPengajuanAwal,
            'plafon'             => $plafonBidang,
            'realisasi'          => $realisasiBidang,
            'realisasi_bp'       => $realisasiBpBidang,
            'ap_komitmen'        => $apKomitmen,
            'gl_realisasi_total' => $glRealisasiTotal,
            'pending_reserved'   => $pendingReserved,
            'sisa'               => $plafonBidang - $realisasiBidang,
            'sisa_efektif'       => $plafonBidang - $realisasiBidang - $pendingReserved,
            'coas'               => $coaListParsed,
        ];
    }

    /**
     * Simpan pengajuan awal RAB (sebelum rapat anggaran) dari masing-masing bidang per perkiraan COA.
     * Tidak menimpa nilai RAB resmi (plafon_anggaran / rab_ditetapkan) yang menjadi wewenang rapat Anggaran.
     *
     * @param array<int, array{kode_perkiraan?: string, pengajuan_awal?: mixed, usulan_keterangan?: mixed}> $items
     */
    public function saveDivisionInitialProposal(string $kodeBagian, string $periode, array $items, int $userId): int
    {
        if (Schema::hasTable('periode_akuntansi') && PeriodeAkuntansi::isPeriodeLocked($periode)) {
            throw ValidationException::withMessages([
                'periode' => "Periode akuntansi {$periode} sudah ditutup (terkunci). Usulan RAB awal tidak dapat diubah.",
            ]);
        }

        $master21 = BuktiPengeluaran::getMaster21Bidang();
        $divisi = $master21[$kodeBagian]['slug'] ?? 'umum';
        $validCodes = array_flip(array_column(BuktiPengeluaran::getCoaPerBidang($kodeBagian), 'kode'));

        return DB::transaction(function () use ($kodeBagian, $periode, $divisi, $items, $validCodes, $userId): int {
            $savedCount = 0;

            foreach ($items as $item) {
                $kodePerkiraan = trim((string) ($item['kode_perkiraan'] ?? ''));
                $isValidCoa = $kodePerkiraan !== '' && (
                    isset($validCodes[$kodePerkiraan])
                    || (Schema::hasTable('akun_perkiraan') && AkunPerkiraan::where('kode_perkiraan', $kodePerkiraan)->where('status_aktif', true)->exists())
                    || (Schema::hasTable('master_perkiraans') && MasterPerkiraan::where('kode', $kodePerkiraan)->where('is_active', true)->exists())
                );
                if (!$isValidCoa) {
                    continue;
                }

                $nominal = max(0.0, (float) ($item['pengajuan_awal'] ?? 0));
                $catatan = trim((string) ($item['usulan_keterangan'] ?? ''));

                $existing = AnggaranRab::where('periode', $periode)
                    ->where('kode_bagian', $kodeBagian)
                    ->where('kode_perkiraan', $kodePerkiraan)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'divisi'            => $divisi,
                        'pengajuan_awal'    => $nominal,
                        'usulan_keterangan' => $catatan !== '' ? $catatan : null,
                        'diusulkan_oleh'    => $userId,
                        'diusulkan_at'      => now(),
                    ]);
                    $savedCount++;
                } elseif ($nominal > 0 || $catatan !== '') {
                    AnggaranRab::create([
                        'periode'           => $periode,
                        'kode_bagian'       => $kodeBagian,
                        'kode_perkiraan'    => $kodePerkiraan,
                        'divisi'            => $divisi,
                        'pengajuan_awal'    => $nominal,
                        'plafon_anggaran'   => null,
                        'rab_ditetapkan'    => false,
                        'usulan_keterangan' => $catatan !== '' ? $catatan : null,
                        'diusulkan_oleh'    => $userId,
                        'diusulkan_at'      => now(),
                        'created_by'        => $userId,
                    ]);
                    $savedCount++;
                }
            }

            return $savedCount;
        });
    }

    /**
     * Simpan ketetapan/perubahan plafon RAB hasil rapat anggaran per perkiraan COA dalam satu bidang.
     *
     * @param array<int, array{kode_perkiraan?: string, plafon_anggaran?: mixed, keterangan?: mixed}> $items
     */
    public function saveFinalRabBatch(string $kodeBagian, string $periode, array $items, int $userId): int
    {
        if (Schema::hasTable('periode_akuntansi') && PeriodeAkuntansi::isPeriodeLocked($periode)) {
            throw ValidationException::withMessages([
                'periode' => "Periode akuntansi {$periode} sudah ditutup (terkunci). Plafon RAB tidak dapat diubah.",
            ]);
        }

        $master21 = BuktiPengeluaran::getMaster21Bidang();
        $divisi = $master21[$kodeBagian]['slug'] ?? 'umum';
        $validCodes = array_flip(array_column(BuktiPengeluaran::getCoaPerBidang($kodeBagian), 'kode'));
        $isCurrentPeriod = ($periode === date('Y-m'));

        return DB::transaction(function () use ($kodeBagian, $periode, $divisi, $items, $validCodes, $userId, $isCurrentPeriod): int {
            $savedCount = 0;

            foreach ($items as $item) {
                $kodePerkiraan = trim((string) ($item['kode_perkiraan'] ?? ''));
                $isValidCoa = $kodePerkiraan !== '' && (
                    isset($validCodes[$kodePerkiraan])
                    || (Schema::hasTable('akun_perkiraan') && AkunPerkiraan::where('kode_perkiraan', $kodePerkiraan)->where('status_aktif', true)->exists())
                    || (Schema::hasTable('master_perkiraans') && MasterPerkiraan::where('kode', $kodePerkiraan)->where('is_active', true)->exists())
                );
                if (!$isValidCoa) {
                    continue;
                }

                $plafon = max(0.0, (float) ($item['plafon_anggaran'] ?? 0));
                $keterangan = isset($item['keterangan']) ? trim((string) $item['keterangan']) : null;

                $rab = AnggaranRab::firstOrNew([
                    'periode'        => $periode,
                    'kode_bagian'    => $kodeBagian,
                    'kode_perkiraan' => $kodePerkiraan,
                ]);

                if (!$rab->exists) {
                    $rab->created_by = $userId;
                    $rab->pengajuan_awal = 0;
                }

                $rab->divisi = $divisi;
                $rab->plafon_anggaran = $plafon;
                $rab->rab_ditetapkan = true;
                if ($keterangan !== null) {
                    $rab->keterangan = $keterangan !== '' ? $keterangan : null;
                }
                $rab->disetujui_rab_oleh = $userId;
                $rab->disetujui_rab_at = now();
                $rab->save();

                if ($isCurrentPeriod) {
                    if (Schema::hasTable('master_perkiraans')) {
                        MasterPerkiraan::where('kode', $kodePerkiraan)
                            ->update(['default_alokasi' => $plafon]);
                    }
                    if (Schema::hasTable('akun_perkiraan')) {
                        AkunPerkiraan::where('kode_perkiraan', $kodePerkiraan)
                            ->where('kode_bidang', $kodeBagian)
                            ->get()
                            ->each(function (AkunPerkiraan $akun) use ($plafon) {
                                $real = (float) ($akun->realisasi ?? 0);
                                $akun->update([
                                    'rab'      => $plafon,
                                    'sisa_rab' => max(0, $plafon - $real),
                                ]);
                            });
                    }
                }

                $savedCount++;
            }

            return $savedCount;
        });
    }

    /**
     * Siapkan payload formulir pembuatan pengajuan anggaran (dapat dibatasi per daftar kode bagian).
     *
     * @param list<string>|null $allowedCodes null = seluruh bidang resmi
     */
    public function buildCreateFormData(?array $allowedCodes = null, ?string $periode = null): array
    {
        $periode = $periode ?: date('Y-m');
        $allMaster21 = BuktiPengeluaran::getMaster21Bidang();

        if ($allowedCodes !== null) {
            $master21 = array_intersect_key($allMaster21, array_flip($allowedCodes));
        } else {
            $master21 = $allMaster21;
        }

        $daftarDivisi = [];
        $allCoaByBidang = [];
        $plafonByBidang = [];

        foreach ($master21 as $kode => $info) {
            $daftarDivisi[$kode] = $info['nama_lengkap'];
            $summary = $this->computeBidangBudgetSummary($kode, $periode);

            $plafonMeta = [
                'plafon'           => $summary['plafon'],
                'realisasi'        => $summary['realisasi'],
                'pending_reserved' => $summary['pending_reserved'],
                'sisa'             => $summary['sisa'],
                'sisa_efektif'     => $summary['sisa_efektif'],
            ];

            $plafonByBidang[$kode] = $plafonMeta;
            $plafonByBidang[$info['slug']] = $plafonMeta;

            $allCoaByBidang[$kode] = $summary['coas'];
            $allCoaByBidang[$info['slug']] = $summary['coas'];
        }

        return [
            'daftarDivisi'         => $daftarDivisi,
            'master21'             => $master21,
            'allCoaByBidang'       => $allCoaByBidang,
            'plafonByBidang'       => $plafonByBidang,
            'bankList'             => BuktiPengeluaran::getDaftarRekeningBank(),
            'noPengajuanSuggested' => $this->generateNoPengajuan(),
            'noBpSuggested'        => BuktiPengeluaran::generateNoBp(),
        ];
    }

    /**
     * Generator nomor urut pengajuan anggaran bulanan yang portabel (MySQL & SQLite).
     */
    public function generateNoPengajuan(): string
    {
        $period = date('Ym');
        $prefix = "ANG-{$period}-";

        $existing = PengajuanAnggaran::where('no_pengajuan', 'like', "{$prefix}%")
            ->pluck('no_pengajuan');

        $maxSeq = 0;
        foreach ($existing as $no) {
            $parts = explode('-', (string) $no);
            $seqVal = (int) end($parts);
            if ($seqVal > $maxSeq) {
                $maxSeq = $seqVal;
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $suggested = $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (PengajuanAnggaran::where('no_pengajuan', $suggested)->exists());

        return $suggested;
    }

    /**
     * Validasi & simpan Pengajuan Anggaran + Bukti Pengeluaran Priangan dalam transaksi database.
     *
     * @param list<string>|null $allowedCodes null = bebas memilih seluruh bidang (Anggaran/Keuangan/Admin)
     * @param bool              $allowDirectApprove false = wajib pending menunggu ACC Keuangan/Anggaran
     */
    public function storePengajuan(Request $request, ?array $allowedCodes = null, bool $allowDirectApprove = true): array
    {
        $request->validate([
            'no_pengajuan'        => 'required|string|unique:pengajuan_anggaran,no_pengajuan',
            'no_bp'               => 'nullable|string|unique:bukti_pengeluarans,no_bp',
            'divisi'              => 'required|string',
            'kode_perkiraan'      => 'nullable|string|max:60',
            'nama_perkiraan'      => 'nullable|string|max:255',
            'tanggal_pengajuan'   => 'required|date',
            'nominal_diajukan'    => 'required|numeric|min:1000',
            'keterangan'          => 'required|string|max:1000',
            'pemohon'             => 'nullable|string|max:255',
            'metode_pencairan'    => 'nullable|in:tunai,transfer',
            'bank_penerima'       => 'nullable|required_if:metode_pencairan,transfer|string|max:120',
            'no_rekening'         => 'nullable|required_if:metode_pencairan,transfer|string|max:60',
            'coa_items'           => 'nullable|array',
            'coa_items.*.kode'    => 'nullable|string|max:60',
            'coa_items.*.nama'    => 'nullable|string|max:255',
            'coa_items.*.nominal' => 'nullable|numeric|min:0',
            'coa_items.*.rincian' => 'nullable|string|max:500',
        ], [
            'bank_penerima.required_if' => 'Bank tujuan transfer wajib dipilih jika metode pencairan transfer.',
            'no_rekening.required_if'   => 'Nomor rekening tujuan wajib diisi jika metode pencairan transfer.',
        ]);

        $bidang = $this->resolveBidang((string) $request->divisi);
        if ($allowedCodes !== null) {
            if ($bidang === null || !in_array($bidang['kode'], $allowedCodes, true)) {
                abort(403, 'Anda tidak berwenang mengajukan anggaran untuk bidang/divisi lain.');
            }
        } elseif ($bidang === null) {
            throw ValidationException::withMessages([
                'divisi' => 'Bidang / kode bagian tidak dikenali pada master anggaran.',
            ]);
        }

        $kodeBagian = $bidang['kode'];
        $namaDivisi = $bidang['nama'];
        $divisiSlug = $bidang['slug'];

        return DB::transaction(function () use ($request, $allowDirectApprove, $kodeBagian, $namaDivisi, $divisiSlug, $bidang) {
            $userId = $this->resolveActorUserId();
            $userName = Auth::user()->name ?? 'Staf';

            $periodeIni = date('Y-m', strtotime((string) $request->tanggal_pengajuan));

            if (Schema::hasTable('periode_akuntansi') && PeriodeAkuntansi::isPeriodeLocked($periodeIni)) {
                throw ValidationException::withMessages([
                    'tanggal_pengajuan' => "Periode akuntansi {$periodeIni} sudah ditutup (Tutup Buku). Pengajuan anggaran pada periode terkunci tidak diperbolehkan.",
                ]);
            }

            // Lock baris RAB & BP bidang pada periode ini untuk mencegah race condition kuota plafon
            AnggaranRab::where('periode', $periodeIni)
                ->where('kode_bagian', $kodeBagian)
                ->lockForUpdate()
                ->get();

            $budget = $this->computeBidangBudgetSummary($kodeBagian, $periodeIni);
            $sisaPlafon = (float) $budget['sisa'];
            $sisaEfektif = (float) $budget['sisa_efektif'];

            $coaListRef = BuktiPengeluaran::getCoaPerBidang($kodeBagian);
            $coaMap = [];
            foreach ($coaListRef as $c) {
                $coaMap[$c['kode']] = $c['nama'];
            }

            $coaItemsInput = collect($request->input('coa_items', []))
                ->filter(fn ($item) => !empty(trim((string) ($item['kode'] ?? ''))))
                ->map(function ($item) {
                    $item['kode'] = trim((string) $item['kode']);
                    return $item;
                })
                ->values();

            // Validasi kepemilikan kode perkiraan agar hanya COA sah milik bidang tersebut yang dapat dipakai
            foreach ($coaItemsInput as $idx => $item) {
                if (!empty($coaMap) && !isset($coaMap[$item['kode']])) {
                    throw ValidationException::withMessages([
                        "coa_items.{$idx}.kode" => "Akun perkiraan {$item['kode']} tidak terdaftar pada Bidang {$namaDivisi} ({$kodeBagian}).",
                    ]);
                }
            }

            if ($coaItemsInput->count() > 1) {
                foreach ($coaItemsInput as $idx => $item) {
                    $rowNom = (float) ($item['nominal'] ?? 0);
                    if ($rowNom < 1000) {
                        throw ValidationException::withMessages([
                            "coa_items.{$idx}.nominal" => 'Nominal tiap baris rincian COA minimal Rp 1.000 pada pengajuan multi-pos.',
                        ]);
                    }
                }
                $totalNominalDiajukan = (float) $coaItemsInput->sum(fn ($item) => (float) ($item['nominal'] ?? 0));
            } else {
                $totalNominalDiajukan = (float) $request->nominal_diajukan;
            }

            $kodePerkiraanInput = trim((string) $request->input('kode_perkiraan', ''));
            if ($kodePerkiraanInput === '' && $coaItemsInput->count() === 1) {
                $kodePerkiraanInput = $coaItemsInput->first()['kode'];
            }

            if ($kodePerkiraanInput !== '' && !empty($coaMap) && !isset($coaMap[$kodePerkiraanInput])) {
                throw ValidationException::withMessages([
                    'kode_perkiraan' => "Akun perkiraan {$kodePerkiraanInput} tidak terdaftar pada Bidang {$namaDivisi} ({$kodeBagian}).",
                ]);
            }

            if ($sisaPlafon <= 0) {
                throw ValidationException::withMessages([
                    'nominal_diajukan' => "Sisa plafon RAB Bidang {$namaDivisi} ({$kodeBagian}) bulan ini telah habis (Sisa Plafon: Rp " . number_format($sisaPlafon, 0, ',', '.') . "). Pengajuan anggaran baru tidak dapat diproses.",
                ]);
            }

            if ($totalNominalDiajukan > $sisaPlafon) {
                throw ValidationException::withMessages([
                    'nominal_diajukan' => "Nominal pengajuan (Rp " . number_format($totalNominalDiajukan, 0, ',', '.') . ") melebihi sisa plafon RAB Bidang {$namaDivisi} yang tersedia (Sisa Plafon: Rp " . number_format($sisaPlafon, 0, ',', '.') . "). Pengajuan tidak dapat disimpan.",
                ]);
            }

            if ($totalNominalDiajukan > $sisaEfektif) {
                throw ValidationException::withMessages([
                    'nominal_diajukan' => "Nominal pengajuan (Rp " . number_format($totalNominalDiajukan, 0, ',', '.') . ") melebihi sisa plafon tersedia setelah memperhitungkan pengajuan Pending (Sisa Efektif: Rp " . number_format(max(0, $sisaEfektif), 0, ',', '.') . ").",
                ]);
            }

            $kodePerkiraan = $kodePerkiraanInput;
            $namaPerkiraan = trim((string) $request->input('nama_perkiraan', ''));

            if ($kodePerkiraan === '') {
                $kodePerkiraan = $bidang['pos_beban'] ?? '6.00.01.01.01.02';
                $namaPerkiraan = $bidang['nama_pos'] ?? "Beban Operasional {$namaDivisi}";
            } else {
                $namaPerkiraan = $coaMap[$kodePerkiraan] ?? ($namaPerkiraan !== '' ? $namaPerkiraan : "Pos Perkiraan {$kodePerkiraan}");
            }

            $pemohon = trim((string) $request->input('pemohon', '')) ?: $userName;
            $catatanPencairan = 'Pendaftaran pengajuan anggaran baru via sistem terpadu';
            if ($request->input('metode_pencairan') === 'transfer') {
                $catatanPencairan .= " | Pencairan Transfer Bank {$request->input('bank_penerima')} No. Rek {$request->input('no_rekening')} a/n {$pemohon}";
            } else {
                $catatanPencairan .= " | Pencairan via Kasir (Tunai)";
            }

            $statusPersetujuan = $allowDirectApprove
                ? $request->input('status_persetujuan', 'pending')
                : 'pending';
            $isApproved = ($statusPersetujuan === 'approved');

            if ($coaItemsInput->count() > 1) {
                $createdNos = [];
                $firstPengajuan = null;

                foreach ($coaItemsInput as $idx => $item) {
                    $itemKode = $item['kode'];
                    $itemNama = $coaMap[$itemKode] ?? (!empty($item['nama']) ? trim((string) $item['nama']) : "Pos Perkiraan {$itemKode}");
                    $itemNominal = (float) $item['nominal'];

                    $itemKet = $request->keterangan;
                    if (!empty($item['rincian'])) {
                        $itemKet .= ' (' . trim((string) $item['rincian']) . ')';
                    }

                    $noAng = ($idx === 0 && !PengajuanAnggaran::where('no_pengajuan', $request->no_pengajuan)->exists())
                        ? $request->no_pengajuan
                        : $this->generateNoPengajuan();

                    $noBpRow = ($idx === 0 && $request->filled('no_bp') && !BuktiPengeluaran::where('no_bp', trim((string) $request->no_bp))->exists())
                        ? trim((string) $request->no_bp)
                        : BuktiPengeluaran::generateNoBp();

                    $noRegisterRow = $isApproved ? BuktiPengeluaran::generateNoRegister() : null;

                    $pengajuanRow = PengajuanAnggaran::create([
                        'no_pengajuan'      => $noAng,
                        'divisi'            => $divisiSlug,
                        'tanggal_pengajuan' => $request->tanggal_pengajuan,
                        'nominal_diajukan'  => $itemNominal,
                        'nominal_disetujui' => $isApproved ? $itemNominal : null,
                        'status'            => $isApproved ? 'approved' : 'pending',
                        'keterangan'        => $itemKet,
                        'created_by'        => $userId,
                        'approved_by'       => $isApproved ? $userId : null,
                    ]);

                    if ($firstPengajuan === null) {
                        $firstPengajuan = $pengajuanRow;
                    }

                    BuktiPengeluaran::create([
                        'no_bp'                 => $noBpRow,
                        'no_register_anggaran'  => $noRegisterRow,
                        'pengajuan_anggaran_id' => $pengajuanRow->id,
                        'divisi'                => $namaDivisi,
                        'kode_bagian'           => $kodeBagian,
                        'kode_perkiraan'        => $itemKode,
                        'nama_perkiraan'        => $itemNama,
                        'tanggal_pengajuan'     => $pengajuanRow->tanggal_pengajuan,
                        'pemohon'               => $pemohon,
                        'keperluan'             => $itemKet,
                        'nominal_pengajuan'     => $itemNominal,
                        'nominal_acc'           => $itemNominal,
                        'status'                => $isApproved ? 'approved' : 'pending',
                        'approved_by'           => $isApproved ? $userId : null,
                        'catatan'               => $catatanPencairan,
                    ]);

                    $createdNos[] = "{$noBpRow} ({$itemKode})";
                }

                return [
                    'multi'       => true,
                    'created_nos' => $createdNos,
                    'is_approved' => $isApproved,
                    'pengajuan'   => $firstPengajuan,
                ];
            }

            $noRegister = $isApproved ? BuktiPengeluaran::generateNoRegister() : null;

            $pengajuan = PengajuanAnggaran::create([
                'no_pengajuan'      => $request->no_pengajuan,
                'divisi'            => $divisiSlug,
                'tanggal_pengajuan' => $request->tanggal_pengajuan,
                'nominal_diajukan'  => $request->nominal_diajukan,
                'nominal_disetujui' => $isApproved ? $request->nominal_diajukan : null,
                'status'            => $isApproved ? 'approved' : 'pending',
                'keterangan'        => $request->keterangan,
                'created_by'        => $userId,
                'approved_by'       => $isApproved ? $userId : null,
            ]);

            $noBp = $request->filled('no_bp') ? trim((string) $request->no_bp) : BuktiPengeluaran::generateNoBp();
            BuktiPengeluaran::create([
                'no_bp'                 => $noBp,
                'no_register_anggaran'  => $noRegister,
                'pengajuan_anggaran_id' => $pengajuan->id,
                'divisi'                => $namaDivisi,
                'kode_bagian'           => $kodeBagian,
                'kode_perkiraan'        => $kodePerkiraan,
                'nama_perkiraan'        => $namaPerkiraan,
                'tanggal_pengajuan'     => $pengajuan->tanggal_pengajuan,
                'pemohon'               => $pemohon,
                'keperluan'             => $pengajuan->keterangan,
                'nominal_pengajuan'     => $pengajuan->nominal_diajukan,
                'nominal_acc'           => $pengajuan->nominal_diajukan,
                'status'                => $isApproved ? 'approved' : 'pending',
                'approved_by'           => $isApproved ? $userId : null,
                'catatan'               => $catatanPencairan,
            ]);

            return [
                'multi'          => false,
                'created_nos'    => ["{$noBp} ({$kodePerkiraan})"],
                'is_approved'    => $isApproved,
                'pengajuan'      => $pengajuan,
                'no_bp'          => $noBp,
                'no_register'    => $noRegister,
                'kode_perkiraan' => $kodePerkiraan,
                'nama_perkiraan' => $namaPerkiraan,
            ];
        });
    }
}
