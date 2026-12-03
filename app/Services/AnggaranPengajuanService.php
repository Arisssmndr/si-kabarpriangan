<?php

namespace App\Services;

use App\Models\AnggaranRab;
use App\Models\BuktiPengeluaran;
use App\Models\PengajuanAnggaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
     * Hitung ringkasan COA, plafon RAB, realisasi terpakai, dan sisa plafon satu bidang pada periode YYYY-MM.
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

        $coaListParsed = [];
        $sumPlafonCoa = 0.0;

        foreach ($coaRaw as $c) {
            $realisasiCoa = (float) BuktiPengeluaran::where('kode_bagian', $kodeBagian)
                ->where('kode_perkiraan', $c['kode'])
                ->where('tanggal_pengajuan', 'like', "{$periode}%")
                ->whereIn('status', ['approved', 'dicairkan_kasir'])
                ->sum('nominal_acc');

            $alokasiCoa = isset($customRabs[$c['kode']])
                ? (float) $customRabs[$c['kode']]->plafon_anggaran
                : (float) ($c['alokasi'] ?? 0);

            $coaListParsed[] = [
                'kode'      => $c['kode'],
                'nama'      => $c['nama'],
                'alokasi'   => $alokasiCoa,
                'realisasi' => $realisasiCoa,
                'sisa'      => $alokasiCoa - $realisasiCoa,
            ];

            $sumPlafonCoa += $alokasiCoa;
        }

        $plafonBidang = $sumPlafonCoa > 0
            ? $sumPlafonCoa
            : (float) ($info['default_plafon'] ?? 0);

        $realisasiBidang = (float) BuktiPengeluaran::where('kode_bagian', $kodeBagian)
            ->where('tanggal_pengajuan', 'like', "{$periode}%")
            ->whereIn('status', ['approved', 'dicairkan_kasir'])
            ->sum('nominal_acc');

        return [
            'plafon'    => $plafonBidang,
            'realisasi' => $realisasiBidang,
            'sisa'      => $plafonBidang - $realisasiBidang,
            'coas'      => $coaListParsed,
        ];
    }

    /**
     * Siapkan payload formulir pembuatan pengajuan anggaran (dapat dibatasi per daftar kode bagian).
     *
     * @param list<string>|null $allowedCodes null = seluruh 21 bidang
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
                'plafon'    => $summary['plafon'],
                'realisasi' => $summary['realisasi'],
                'sisa'      => $summary['sisa'],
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
     * @param list<string>|null $allowedCodes null = bebas memilih seluruh 21 bidang (Anggaran/Keuangan/Admin)
     * @param bool              $allowDirectApprove false = wajib pending menunggu ACC Keuangan/Anggaran
     */
    public function storePengajuan(Request $request, ?array $allowedCodes = null, bool $allowDirectApprove = true): array
    {
        $request->validate([
            'no_pengajuan'      => 'required|string|unique:pengajuan_anggaran,no_pengajuan',
            'no_bp'             => 'nullable|string|unique:bukti_pengeluarans,no_bp',
            'divisi'            => 'required|string',
            'kode_perkiraan'    => 'nullable|string',
            'nama_perkiraan'    => 'nullable|string',
            'tanggal_pengajuan' => 'required|date',
            'nominal_diajukan'  => 'required|numeric|min:1000',
            'keterangan'        => 'required|string|max:1000',
            'pemohon'           => 'nullable|string|max:255',
            'metode_pencairan'  => 'nullable|string',
            'bank_penerima'     => 'nullable|string',
            'no_rekening'       => 'nullable|string',
        ]);

        $bidang = $this->resolveBidang((string) $request->divisi);
        if ($allowedCodes !== null) {
            if ($bidang === null || !in_array($bidang['kode'], $allowedCodes, true)) {
                abort(403, 'Anda tidak berwenang mengajukan anggaran untuk bidang/divisi lain.');
            }
        }

        if ($bidang === null) {
            $master21 = BuktiPengeluaran::getMaster21Bidang();
            $bidang = $master21['01'];
        }

        $kodeBagian = $bidang['kode'];
        $namaDivisi = $bidang['nama'];
        $divisiSlug = $bidang['slug'];

        return DB::transaction(function () use ($request, $allowDirectApprove, $kodeBagian, $namaDivisi, $divisiSlug, $bidang) {
            $userId = Auth::id() ?? 1;
            $userName = Auth::user()->name ?? 'Staf';

            $periodeIni = date('Y-m', strtotime((string) $request->tanggal_pengajuan));
            $budget = $this->computeBidangBudgetSummary($kodeBagian, $periodeIni);
            $sisaPlafon = (float) $budget['sisa'];

            $coaItemsInput = collect($request->input('coa_items', []))
                ->filter(fn ($item) => !empty($item['kode']))
                ->values();

            if ($coaItemsInput->count() > 1) {
                $sumCoa = (float) $coaItemsInput->sum('nominal');
                $totalNominalDiajukan = $sumCoa > 0 ? $sumCoa : (float) $request->nominal_diajukan;
            } else {
                $totalNominalDiajukan = (float) $request->nominal_diajukan;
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

            $kodePerkiraan = $request->input('kode_perkiraan');
            $namaPerkiraan = $request->input('nama_perkiraan');
            $coaListRef = BuktiPengeluaran::getCoaPerBidang($kodeBagian);

            if (empty($kodePerkiraan)) {
                $kodePerkiraan = $bidang['pos_beban'] ?? '6.00.01.01.01.02';
                $namaPerkiraan = $bidang['nama_pos'] ?? "Beban Operasional {$namaDivisi}";
            } elseif (empty($namaPerkiraan)) {
                foreach ($coaListRef as $c) {
                    if ($c['kode'] === $kodePerkiraan) {
                        $namaPerkiraan = $c['nama'];
                        break;
                    }
                }
                $namaPerkiraan = $namaPerkiraan ?: "Pos Perkiraan {$kodePerkiraan}";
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
                    $itemNama = $item['nama'] ?? '';
                    if (empty($itemNama)) {
                        foreach ($coaListRef as $c) {
                            if ($c['kode'] === $itemKode) {
                                $itemNama = $c['nama'];
                                break;
                            }
                        }
                        $itemNama = $itemNama ?: "Pos Perkiraan {$itemKode}";
                    }

                    $itemNominal = !empty($item['nominal']) && (float) $item['nominal'] > 0
                        ? (float) $item['nominal']
                        : round(((float) $request->nominal_diajukan) / $coaItemsInput->count());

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
