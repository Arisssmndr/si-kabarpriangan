<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AkunPerkiraan;
use App\Models\AuditLogAkuntansi;
use App\Models\JurnalGabMaster;
use App\Models\JurnalUmum;
use App\Models\JurnalUmumDetail;
use App\Models\PeriodeAkuntansi;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GeneralLedgerController extends Controller
{
    public function __construct(protected AccountingService $accountingService)
    {
    }

    private function resolveJurnalPeriod(Request $request, string $defaultRange = 'today'): array
    {
        $now = Carbon::now();
        $todayStr = $now->toDateString();

        $range = trim((string) $request->input('range', ''));
        if ($range === '') {
            if ($request->filled('dari') || $request->filled('sampai')) {
                $range = 'custom';
            } else {
                $range = $defaultRange;
            }
        }

        $startDate = null;
        $endDate = null;
        $rangeTitle = 'Hari Ini';
        $rangeSub = $now->format('d/m/y');

        switch ($range) {
            case 'all':
                $rangeTitle = 'Semua';
                $rangeSub = '';
                break;
            case '7days':
            case 'week':
                $range = '7days';
                $startDate = $now->copy()->subDays(6)->toDateString();
                $endDate = $todayStr;
                $rangeTitle = '7 Hari';
                $rangeSub = Carbon::parse($startDate)->format('d/m') . '-' . $now->format('d/m');
                break;
            case 'month':
                $startDate = $now->copy()->startOfMonth()->toDateString();
                $endDate = $now->copy()->endOfMonth()->toDateString();
                $rangeTitle = 'Bulan Ini';
                $rangeSub = $now->translatedFormat('M y');
                break;
            case '30days':
                $startDate = $now->copy()->subDays(29)->toDateString();
                $endDate = $todayStr;
                $rangeTitle = '30 Hari';
                $rangeSub = Carbon::parse($startDate)->format('d/m') . '-' . $now->format('d/m');
                break;
            case 'last_month':
                $subMonth = $now->copy()->subMonth();
                $startDate = $subMonth->copy()->startOfMonth()->toDateString();
                $endDate = $subMonth->copy()->endOfMonth()->toDateString();
                $rangeTitle = 'Bln Lalu';
                $rangeSub = $subMonth->translatedFormat('M y');
                break;
            case 'year':
                $startDate = $now->copy()->startOfYear()->toDateString();
                $endDate = $now->copy()->endOfYear()->toDateString();
                $rangeTitle = 'Tahun';
                $rangeSub = $now->format('Y');
                break;
            case 'custom':
                try {
                    $startDate = $request->filled('dari') ? Carbon::parse((string) $request->input('dari'))->toDateString() : null;
                } catch (\Throwable) {
                    $startDate = null;
                }
                try {
                    $endDate = $request->filled('sampai') ? Carbon::parse((string) $request->input('sampai'))->toDateString() : null;
                } catch (\Throwable) {
                    $endDate = null;
                }
                if ($startDate && $endDate && $startDate > $endDate) {
                    [$startDate, $endDate] = [$endDate, $startDate];
                }
                if ($startDate && $endDate) {
                    $rangeTitle = Carbon::parse($startDate)->format('d/m/y') . '-' . Carbon::parse($endDate)->format('d/m/y');
                } elseif ($startDate) {
                    $rangeTitle = '>= ' . Carbon::parse($startDate)->format('d/m/y');
                } elseif ($endDate) {
                    $rangeTitle = '<= ' . Carbon::parse($endDate)->format('d/m/y');
                } else {
                    $rangeTitle = 'Kustom';
                }
                $rangeSub = '';
                break;
            case 'today':
            default:
                $range = 'today';
                $startDate = $todayStr;
                $endDate = $todayStr;
                $rangeTitle = 'Hari Ini';
                $rangeSub = $now->format('d/m/y');
                break;
        }

        return [
            'range'      => $range,
            'dari'       => $startDate,
            'sampai'     => $endDate,
            'rangeTitle' => $rangeTitle,
            'rangeSub'   => $rangeSub,
        ];
    }

    private function buildFilteredJurnalQuery(Request $request, array $with = [], ?array $period = null)
    {
        $query = JurnalUmum::with($with);

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            if ($q !== '') {
                $query->where(function ($sub) use ($q) {
                    $sub->where('no_jurnal', 'like', "%{$q}%")
                        ->orWhere('referensi', 'like', "%{$q}%")
                        ->orWhere('kode_jurnal_gab', 'like', "%{$q}%")
                        ->orWhere('keterangan', 'like', "%{$q}%")
                        ->orWhereHas('details', function ($dq) use ($q) {
                            $dq->where('nomor_bukti', 'like', "%{$q}%")
                                ->orWhere('kode_perkiraan', 'like', "%{$q}%")
                                ->orWhere('nama_perkiraan', 'like', "%{$q}%")
                                ->orWhere('partner_nama', 'like', "%{$q}%")
                                ->orWhere('keterangan_baris', 'like', "%{$q}%");
                        });
                });
            }
        }

        $sumber = trim((string) $request->input('sumber', 'all'));
        if ($sumber !== '' && strtolower($sumber) !== 'all') {
            $query->where('sumber', $sumber);
        }

        $gab = trim((string) $request->input('gab', 'all'));
        if ($gab !== '' && strtolower($gab) !== 'all') {
            $query->where('kode_jurnal_gab', strtoupper($gab));
        }

        $status = trim((string) $request->input('status', 'all'));
        if ($status === 'reversed') {
            $query->whereNotNull('reversed_by_jurnal_id');
        } elseif ($status !== '' && strtolower($status) !== 'all') {
            $query->where('status', $status);
        }

        $dariDate = $period['dari'] ?? null;
        $sampaiDate = $period['sampai'] ?? null;

        if (!empty($dariDate)) {
            $query->whereDate('tanggal', '>=', $dariDate);
        }
        if (!empty($sampaiDate)) {
            $query->whereDate('tanggal', '<=', $sampaiDate);
        }

        return $query;
    }

    public function glJurnal(Request $request)
    {
        $detailWith = [
            'details' => function ($q) {
                $q->with([
                    'akunPerkiraan',
                    'source' => function (MorphTo $morphTo) {
                        $morphTo->morphWith([
                            \App\Models\Faktur::class                 => ['customer'],
                            \App\Models\SirkulasiFakturBulanan::class => ['agen'],
                            \App\Models\VendorPembayaran::class       => ['tagihan'],
                        ]);
                    },
                ]);
            },
            'approvedBy',
            'reversedBy',
            'reversalOf',
        ];

        $period = $this->resolveJurnalPeriod($request, 'today');
        $query = $this->buildFilteredJurnalQuery($request, $detailWith, $period);

        $stats = [
            'total_jurnal'  => (clone $query)->count(),
            'total_nominal' => (float) (clone $query)->where('status', 'posted')->whereNull('reversed_by_jurnal_id')->sum('total_debet'),
            'posted_count'  => (clone $query)->where('status', 'posted')->count(),
            'draft_count'   => (clone $query)->where('status', 'draft')->count(),
        ];

        $gabMap = JurnalUmum::gabLabelMap();
        $jurnalList = $query->latest('tanggal')->latest('id')->paginate(20)->withQueryString();

        return view('pages.accounting.gl.jurnal', [
            'jurnalList' => $jurnalList,
            'stats'      => $stats,
            'gabMap'     => $gabMap,
            'range'      => $period['range'],
            'dari'       => $period['dari'] ?: Carbon::today()->toDateString(),
            'sampai'     => $period['sampai'] ?: Carbon::today()->toDateString(),
            'rangeTitle' => $period['rangeTitle'],
            'rangeSub'   => $period['rangeSub'],
        ]);
    }

    public function cetakGlJurnal(Request $request)
    {
        $detailWith = [
            'details' => function ($q) {
                $q->with([
                    'akunPerkiraan',
                    'source' => function (MorphTo $morphTo) {
                        $morphTo->morphWith([
                            \App\Models\Faktur::class                 => ['customer'],
                            \App\Models\SirkulasiFakturBulanan::class => ['agen'],
                            \App\Models\VendorPembayaran::class       => ['tagihan'],
                        ]);
                    },
                ]);
            },
        ];

        $period = $this->resolveJurnalPeriod($request, 'all');
        $jurnalList = $this->buildFilteredJurnalQuery($request, $detailWith, $period)
            ->orderBy('tanggal', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return view('pages.accounting.gl.cetak_jurnal', compact('jurnalList'));
    }

    public function glMemorial(Request $request)
    {
        $this->accountingService->ensureSystemAccountsExist();
        JurnalGabMaster::ensureSeeded();

        $daftarAkun = AkunPerkiraan::aktif()
            ->detailPostable()
            ->orderBy('kode_bidang')
            ->orderBy('kode_perkiraan')
            ->get();

        $akunUm = $this->accountingService->getMappedAccount('uang_muka_iklan');

        // Daftar faktur uang muka yang masih memiliki saldo belum terealisasi (PSAK 72)
        $umKasRows = $this->accountingService->kasMasukAktif()
            ->where('kode_perkiraan', $akunUm['kode'])
            ->whereNotNull('no_faktur_ref')
            ->where('no_faktur_ref', '!=', '')
            ->selectRaw('no_faktur_ref, MAX(terima_dari) as partner_nama, SUM(jumlah_dibayar) as total_um, MAX(tgl_transaksi) as tgl_terakhir')
            ->groupBy('no_faktur_ref')
            ->orderByDesc('tgl_terakhir')
            ->get();

        $realizedMap = JurnalUmum::where('referensi', 'like', 'RLS-UM/%')
            ->where('status', 'posted')
            ->whereNull('reversed_by_jurnal_id')
            ->selectRaw('referensi, SUM(total_debet) as total_realized')
            ->groupBy('referensi')
            ->pluck('total_realized', 'referensi');

        $daftarUangMuka = $umKasRows->map(function ($row) use ($realizedMap) {
            $refKey = 'RLS-UM/' . trim((string) $row->no_faktur_ref);
            $sudahRealisasi = (float) ($realizedMap[$refKey] ?? 0);
            $totalUm = (float) $row->total_um;
            $sisaUm = max(0, $totalUm - $sudahRealisasi);

            return (object) [
                'no_faktur'      => trim((string) $row->no_faktur_ref),
                'partner_nama'   => $row->partner_nama ?: '-',
                'tgl_terakhir'   => $row->tgl_terakhir,
                'total_um'       => $totalUm,
                'sudah_realisasi'=> $sudahRealisasi,
                'sisa_um'        => $sisaUm,
            ];
        })->filter(fn ($item) => $item->sisa_um > 0.01)->values();

        $memorialScope = fn ($q) => $q->where('tipe', 'memorial')->orWhere('referensi', 'like', 'RLS-UM/%');

        $stats = [
            'total_memorial' => JurnalUmum::where($memorialScope)->count(),
            'total_nominal'  => (float) JurnalUmum::where($memorialScope)->where('status', 'posted')->whereNull('reversed_by_jurnal_id')->sum('total_debet'),
            'draft_count'    => JurnalUmum::where('tipe', 'memorial')->where('status', 'draft')->count(),
            'saldo_um_aktif' => (float) $daftarUangMuka->sum('sisa_um'),
        ];

        $recentMemorial = JurnalUmum::with(['details'])
            ->where($memorialScope)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('pages.accounting.gl.memorial', compact('daftarAkun', 'daftarUangMuka', 'stats', 'recentMemorial'));
    }

    public function storeGlMemorial(Request $request)
    {
        $isMultiLine = is_array($request->input('lines')) && count($request->input('lines')) > 0;

        $rules = [
            'tanggal'      => 'required|date',
            'referensi'    => 'nullable|string|max:60',
            'keterangan'   => 'required|string|max:255',
            'partner_nama' => 'nullable|string|max:120',
            'action_mode'  => 'nullable|in:posted,draft',
            'sumber'       => 'nullable|in:manual,akrual',
        ];

        if ($isMultiLine) {
            $rules['lines'] = 'required|array|min:2';
            $rules['lines.*.akun'] = 'required|string';
            $rules['lines.*.debet'] = 'nullable|numeric|min:0';
            $rules['lines.*.kredit'] = 'nullable|numeric|min:0';
            $rules['lines.*.keterangan_baris'] = 'nullable|string|max:255';
        } else {
            $rules['akun_debet'] = 'required|string';
            $rules['akun_kredit'] = 'required|string';
            $rules['nominal'] = 'required|numeric|min:1';
        }

        $request->validate($rules);

        $periodeKey = Carbon::parse($request->tanggal)->format('Y-m');
        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->withInput()->with('error', "Periode {$periodeKey} sudah ditutup (terkunci). Pembuatan jurnal ditolak.");
        }

        $rawEntries = [];
        if ($isMultiLine) {
            foreach ($request->input('lines', []) as $row) {
                $deb = (float) ($row['debet'] ?? 0);
                $kre = (float) ($row['kredit'] ?? 0);
                if ($deb <= 0 && $kre <= 0) {
                    continue;
                }
                if ($deb > 0 && $kre > 0) {
                    return redirect()->back()->withInput()->with('error', 'Setiap baris akun hanya boleh mengisi sisi Debet ATAU Kredit, tidak keduanya.');
                }
                $rawEntries[] = [
                    'akun'             => trim((string) ($row['akun'] ?? '')),
                    'debet'            => $deb,
                    'kredit'           => $kre,
                    'keterangan_baris' => trim((string) ($row['keterangan_baris'] ?? '')) ?: null,
                ];
            }
        } else {
            $nominalSingle = (float) $request->nominal;
            $akunDebetStr = trim((string) $request->akun_debet);
            $akunKreditStr = trim((string) $request->akun_kredit);
            if ($akunDebetStr === $akunKreditStr) {
                return redirect()->back()->withInput()->with('error', 'Akun Debet dan Akun Kredit tidak boleh sama.');
            }
            $rawEntries = [
                ['akun' => $akunDebetStr, 'debet' => $nominalSingle, 'kredit' => 0.0, 'keterangan_baris' => null],
                ['akun' => $akunKreditStr, 'debet' => 0.0, 'kredit' => $nominalSingle, 'keterangan_baris' => null],
            ];
        }

        if (count($rawEntries) < 2) {
            return redirect()->back()->withInput()->with('error', 'Jurnal Memorial minimal harus memiliki 2 baris akun (Debet & Kredit).');
        }

        $totalDebet = 0.0;
        $totalKredit = 0.0;
        $resolvedLines = [];

        foreach ($rawEntries as $idx => $entry) {
            $rawAkun = $entry['akun'];
            [$bidang, $kode] = str_contains($rawAkun, '|')
                ? explode('|', $rawAkun, 2)
                : [null, $rawAkun];
            $kode = trim((string) $kode);
            $bidang = $bidang !== null ? trim((string) $bidang) : null;

            $akunQuery = AkunPerkiraan::where('kode_perkiraan', $kode);
            if ($bidang) {
                $akunQuery->where('kode_bidang', $bidang);
            }
            $akun = $akunQuery->first();

            if ($bidang && !$akun) {
                return redirect()->back()->withInput()->with('error', "Akun Perkiraan {$kode} tidak ditemukan dalam Master COA.");
            }
            if ($akun && $akun->is_header) {
                $sisiLabel = $entry['debet'] > 0 ? 'Debet' : 'Kredit';
                return redirect()->back()->withInput()->with('error', "Akun {$sisiLabel} {$akun->kode_perkiraan} ({$akun->nama_perkiraan}) adalah akun Header (Ringkasan Level {$akun->level}) dan tidak dapat diposting langsung. Pilih akun Detail (Level 5-9).");
            }

            $totalDebet += $entry['debet'];
            $totalKredit += $entry['kredit'];

            $resolvedLines[] = [
                'akun_perkiraan_id' => $akun?->id,
                'kode_bidang'       => $akun?->kode_bidang ?? $bidang,
                'kode_perkiraan'    => $kode,
                'nama_perkiraan'    => $akun?->nama_perkiraan ?? ($entry['debet'] > 0 ? 'Akun Debet' : 'Akun Kredit'),
                'debet'             => $entry['debet'],
                'kredit'            => $entry['kredit'],
                'keterangan_baris'  => $entry['keterangan_baris'],
                'urutan'            => $idx + 1,
            ];
        }

        if ($totalDebet <= 0 || abs($totalDebet - $totalKredit) >= 0.01) {
            return redirect()->back()->withInput()->with('error', 'Total Debet (Rp ' . number_format($totalDebet, 0, ',', '.') . ') harus seimbang dengan Total Kredit (Rp ' . number_format($totalKredit, 0, ',', '.') . ').');
        }

        $status = $request->input('action_mode', 'posted');
        $sumber = $request->input('sumber', 'manual');
        $isPosted = $status === 'posted';
        $referensi = trim((string) $request->referensi);
        if ($referensi === '') {
            $referensi = $sumber === 'akrual'
                ? 'AKRUAL'
                : 'MEM-' . Carbon::parse($request->tanggal)->format('Ym') . '-' . str_pad((string) (JurnalUmum::where('referensi', 'like', 'MEM-%')->count() + 1), 4, '0', STR_PAD_LEFT);
        }

        $partnerNama = trim((string) $request->input('partner_nama', '')) ?: null;

        $jurnal = $this->accountingService->postJurnalUmum([
            'tanggal'         => $request->tanggal,
            'tipe'            => 'memorial',
            'sumber'          => $sumber,
            'kode_jurnal_gab' => $sumber === 'manual' ? 'MEM' : null,
            'referensi'       => $referensi,
            'keterangan'      => $request->keterangan,
            'partner_nama'    => $partnerNama,
            'status'          => $status,
            'user_id'         => auth()->id() ?? 1,
            'approved_by'     => $isPosted ? (auth()->id() ?? 1) : null,
            'approved_at'     => $isPosted ? now() : null,
        ], $resolvedLines, true);

        AuditLogAkuntansi::catat(
            $isPosted ? 'POST_MEMORIAL' : 'DRAFT_MEMORIAL',
            'GL',
            ($isPosted ? 'Posting ' : 'Simpan Draft ') . "Jurnal {$jurnal->no_jurnal} sebesar Rp " . number_format($totalDebet, 0, ',', '.') . " ({$request->keterangan})"
        );

        $msg = $status === 'draft'
            ? "Draft Jurnal {$jurnal->no_jurnal} berhasil disimpan (menunggu persetujuan posting)."
            : "Jurnal Memorial {$jurnal->no_jurnal} berhasil diposting ke GL.";

        return redirect()->route('accounting.gl.jurnal')->with('success', $msg);
    }

    public function approveJurnal(Request $request, int $id)
    {
        $request->validate([
            'approval_notes' => 'nullable|string|max:255',
        ]);

        $jurnal = JurnalUmum::with('details')->findOrFail($id);
        if ($jurnal->status !== 'draft') {
            return redirect()->back()->with('error', "Hanya jurnal berstatus DRAFT yang dapat diverifikasi/diposting ulang.");
        }
        if ($jurnal->reversed_by_jurnal_id) {
            return redirect()->back()->with('error', "Jurnal {$jurnal->no_jurnal} sudah dibalik dan tidak dapat disetujui.");
        }

        $periodeKey = Carbon::parse($jurnal->tanggal)->format('Y-m');

        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->with('error', "Periode {$periodeKey} sudah terkunci. Persetujuan ditolak.");
        }

        if (!$jurnal->is_balanced || abs((float) $jurnal->total_debet - (float) $jurnal->total_kredit) > 0.01) {
            return redirect()->back()->with('error', "Jurnal {$jurnal->no_jurnal} tidak seimbang (Debet != Kredit).");
        }

        $notes = trim((string) $request->input('approval_notes', 'Diverifikasi & disetujui ke General Ledger'));

        $jurnal->update([
            'status'         => 'posted',
            'tanggal_entry'  => now()->toDateString(),
            'approved_by'    => auth()->id() ?? 1,
            'approved_at'    => now(),
            'approval_notes' => $notes,
        ]);

        AuditLogAkuntansi::catat('APPROVE_JURNAL', 'GL', "Verifikasi/Posting jurnal {$jurnal->no_jurnal}: {$notes}");

        return redirect()->back()->with('success', "Jurnal {$jurnal->no_jurnal} resmi diverifikasi & berstatus POSTED.");
    }

    public function reverseJurnal(Request $request, int $id)
    {
        $request->validate([
            'alasan' => 'required|string|min:3|max:255',
        ]);

        $jurnal = JurnalUmum::with('details')->findOrFail($id);
        if ($jurnal->status !== 'posted') {
            return redirect()->back()->with('error', "Hanya jurnal berstatus POSTED yang dapat dibuatkan Jurnal Pembalik.");
        }
        if ($jurnal->reversed_by_jurnal_id) {
            return redirect()->back()->with('error', "Jurnal {$jurnal->no_jurnal} sudah pernah dibalik sebelumnya.");
        }
        if ($jurnal->reversal_of_jurnal_id) {
            return redirect()->back()->with('error', "Jurnal {$jurnal->no_jurnal} adalah jurnal pembalik dan tidak dapat dibalik ulang.");
        }

        $tglRev = Carbon::today()->toDateString();
        $periodeRev = Carbon::parse($tglRev)->format('Y-m');
        if (PeriodeAkuntansi::isPeriodeLocked($periodeRev)) {
            return redirect()->back()->with('error', "Periode {$periodeRev} sudah ditutup (terkunci).");
        }

        $rev = $this->accountingService->reverseJurnal($jurnal, $request->alasan, $tglRev);

        AuditLogAkuntansi::catat(
            'REVERSE_JURNAL',
            'GL',
            "Penerbitan Jurnal Pembalik {$rev->no_jurnal} atas {$jurnal->no_jurnal}. Alasan: {$request->alasan}"
        );

        return redirect()->back()->with('success', "Jurnal Pembalik {$rev->no_jurnal} berhasil diterbitkan (jejak audit jurnal lama tetap terjaga).");
    }

    public function realisasiUangMuka(Request $request)
    {
        $request->validate([
            'no_faktur' => 'required|string|max:60',
            'tanggal'   => 'required|date',
            'nominal'   => 'required|numeric|min:1',
        ]);

        $noFaktur = trim((string) $request->no_faktur);
        $periodeKey = Carbon::parse($request->tanggal)->format('Y-m');
        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->with('error', "Periode {$periodeKey} sudah ditutup (terkunci). Realisasi uang muka ditolak.");
        }

        $tk = \App\Models\TransaksiKoran::where('nofakturkoran', $noFaktur)->first();
        $to = $tk ? null : \App\Models\TransaksiOnline::where('nofakturonline', $noFaktur)->first();
        $tp = ($tk || $to) ? null : \App\Models\TransaksiPriangan::where('nofakturpriangan', $noFaktur)->first();
        $pk = ($tk || $to || $tp) ? null : \App\Models\PaketIklan::where('nofaktur_paket', $noFaktur)->first();
        $fk = ($tk || $to || $tp || $pk) ? null : \App\Models\Faktur::where('no_faktur', $noFaktur)->first();

        $matchedModel = $tk ?? $to ?? $tp ?? $pk ?? $fk;
        if (!$matchedModel) {
            return redirect()->back()->withInput()->with('error', "Nomor faktur {$noFaktur} tidak ditemukan.");
        }

        $partnerNama = $tk?->nama_pemasangkoran
            ?? $to?->nama_pemasangonline
            ?? $tp?->nama_pemasangpriangan
            ?? $pk?->nama_pemasang
            ?? ($fk?->nama_pelanggan ?? $fk?->customer_nama ?? null);

        $sourceType = $matchedModel ? get_class($matchedModel) : null;
        $sourceId = $matchedModel?->id;

        $nominal = (float) $request->nominal;
        $akunUm = $this->accountingService->getMappedAccount('uang_muka_iklan');
        $pendapatanKey = match (true) {
            (bool) $to || str_starts_with(strtoupper($noFaktur), 'IKLO') => 'pendapatan_online',
            (bool) $tp || str_starts_with(strtoupper($noFaktur), 'PRG')  => 'pendapatan_tv',
            default                                                       => 'pendapatan_koran',
        };
        $akunPendapatan = $this->accountingService->getMappedAccount($pendapatanKey);

        $alreadyRealized = JurnalUmum::where('referensi', "RLS-UM/{$noFaktur}")
            ->where('status', 'posted')
            ->whereNull('reversed_by_jurnal_id')
            ->sum('total_debet');
        $totalUmFaktur = (float) $this->accountingService->kasMasukAktif()
            ->where('no_faktur_ref', $noFaktur)
            ->where('kode_perkiraan', $akunUm['kode'])
            ->sum('jumlah_dibayar');
        if ($totalUmFaktur > 0 && ($alreadyRealized + $nominal) > ($totalUmFaktur + 0.01)) {
            return redirect()->back()->withInput()->with('error', "Nominal realisasi melebihi sisa saldo Uang Muka faktur {$noFaktur}.");
        }
        if ($totalUmFaktur <= 0 && $alreadyRealized > 0) {
            return redirect()->back()->withInput()->with('error', "Uang muka faktur {$noFaktur} sudah pernah direalisasikan.");
        }

        $jurnal = $this->accountingService->postJurnalUmum([
            'tanggal'         => $request->tanggal,
            'tipe'            => 'auto',
            'sumber'          => 'iklan',
            'referensi'       => "RLS-UM/{$noFaktur}",
            'source_type'     => $sourceType,
            'source_id'       => $sourceId,
            'partner_nama'    => $partnerNama,
            'keterangan'      => "RLS UM {$noFaktur}" . ($partnerNama ? " - {$partnerNama}" : ''),
        ], [
            [
                'kode_perkiraan' => $akunUm['kode'],
                'nama_perkiraan' => $akunUm['nama'],
                'partner_nama'   => $partnerNama,
                'debet'          => $nominal,
                'kredit'         => 0,
            ],
            [
                'kode_perkiraan' => $akunPendapatan['kode'],
                'nama_perkiraan' => $akunPendapatan['nama'],
                'partner_nama'   => $partnerNama,
                'debet'          => 0,
                'kredit'         => $nominal,
            ],
        ]);

        AuditLogAkuntansi::catat(
            'REALISASI_UM',
            'IKLAN',
            "Realisasi uang muka faktur {$noFaktur} sebesar Rp " . number_format($nominal, 0, ',', '.') . " (Jurnal: {$jurnal->no_jurnal})"
        );

        return redirect()->back()->with('success', "Uang muka iklan {$noFaktur} berhasil direalisasikan ke Pendapatan ({$jurnal->no_jurnal}).");
    }

    public function glBukuBesar(Request $request)
    {
        $bidangPilihan = trim((string) $request->input('bidang', 'all'));
        $daftarBidang = AkunPerkiraan::getDistinctBidang();

        $masterAkun = AkunPerkiraan::aktif()
            ->when($bidangPilihan !== 'all' && $bidangPilihan !== '', fn ($q) => $q->where('kode_bidang', $bidangPilihan))
            ->orderBy('kode_perkiraan')
            ->orderBy('kode_bidang')
            ->get();
        $masterByKode = $masterAkun->unique('kode_perkiraan')->keyBy('kode_perkiraan');

        // Sertakan pula kode akun yang sudah memiliki mutasi posted di GL namun belum ada di master COA
        $glOnlyAccounts = JurnalUmumDetail::whereHas('jurnal', fn ($q) => $q->where('status', 'posted'))
            ->when($bidangPilihan !== 'all' && $bidangPilihan !== '', fn ($q) => $q->where('kode_bidang', $bidangPilihan))
            ->selectRaw('kode_perkiraan, MAX(nama_perkiraan) as nama_perkiraan')
            ->groupBy('kode_perkiraan')
            ->orderBy('kode_perkiraan')
            ->get()
            ->filter(fn ($row) => !$masterByKode->has($row->kode_perkiraan))
            ->map(function ($row) {
                $obj = new AkunPerkiraan([
                    'kode_perkiraan' => $row->kode_perkiraan,
                    'nama_perkiraan' => $row->nama_perkiraan,
                    'kepala'         => AkunPerkiraan::deriveKepalaFromKode($row->kode_perkiraan),
                    'saldo_normal'   => AkunPerkiraan::deriveSaldoNormalFromKode($row->kode_perkiraan),
                    'saldo_awal'     => 0,
                ]);
                $obj->nama_bidang = 'GL Transaksi';
                return $obj;
            });

        $daftarAkun = $masterByKode->values()->concat($glOnlyAccounts)->sortBy('kode_perkiraan')->values();
        $akunPilihan = $request->input('kode_perkiraan', $daftarAkun->first()?->kode_perkiraan);
        $dari = $request->input('dari');
        $sampai = $request->input('sampai');

        $akun = AkunPerkiraan::where('kode_perkiraan', $akunPilihan)
            ->when($bidangPilihan !== 'all' && $bidangPilihan !== '', fn ($q) => $q->where('kode_bidang', $bidangPilihan))
            ->first()
            ?? $daftarAkun->firstWhere('kode_perkiraan', $akunPilihan);

        // Hitung Saldo Awal Akumulatif (Saldo Awal Master COA + mutasi posted sebelum $dari)
        $saldoAwalMaster = (float) AkunPerkiraan::where('kode_perkiraan', $akunPilihan)
            ->when($bidangPilihan !== 'all' && $bidangPilihan !== '', fn ($q) => $q->where('kode_bidang', $bidangPilihan))
            ->sum('saldo_awal');
        $mutasiSebelumDebet = 0.0;
        $mutasiSebelumKredit = 0.0;

        if ($dari && $akunPilihan) {
            $aggSebelum = JurnalUmumDetail::where('kode_perkiraan', $akunPilihan)
                ->when($bidangPilihan !== 'all' && $bidangPilihan !== '', fn ($q) => $q->where('kode_bidang', $bidangPilihan))
                ->whereHas('jurnal', function ($q) use ($dari) {
                    $q->where('status', 'posted')->whereDate('tanggal', '<', $dari);
                })
                ->selectRaw('COALESCE(SUM(debet), 0) as d, COALESCE(SUM(kredit), 0) as k')
                ->first();

            $mutasiSebelumDebet = (float) ($aggSebelum->d ?? 0);
            $mutasiSebelumKredit = (float) ($aggSebelum->k ?? 0);
        }

        $isKreditNormal = $akun
            ? ($akun->saldo_normal === 'kredit')
            : (AkunPerkiraan::deriveSaldoNormalFromKode((string) $akunPilihan) === 'kredit');
        $saldoAwal = $saldoAwalMaster + ($isKreditNormal
            ? ($mutasiSebelumKredit - $mutasiSebelumDebet)
            : ($mutasiSebelumDebet - $mutasiSebelumKredit));

        $query = JurnalUmumDetail::with('jurnal')
            ->join('jurnal_umum', 'jurnal_umum.id', '=', 'jurnal_umum_detail.jurnal_umum_id')
            ->where('jurnal_umum_detail.kode_perkiraan', $akunPilihan)
            ->when($bidangPilihan !== 'all' && $bidangPilihan !== '', fn ($q) => $q->where('jurnal_umum_detail.kode_bidang', $bidangPilihan))
            ->where('jurnal_umum.status', 'posted')
            ->when($dari, fn ($q) => $q->whereDate('jurnal_umum.tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('jurnal_umum.tanggal', '<=', $sampai))
            ->orderBy('jurnal_umum.tanggal', 'asc')
            ->orderBy('jurnal_umum_detail.id', 'asc')
            ->select('jurnal_umum_detail.*');

        $mutasiBuku = $query->get();

        $totalDebet = (float) $mutasiBuku->sum('debet');
        $totalKredit = (float) $mutasiBuku->sum('kredit');
        $mutasiNet = $isKreditNormal ? ($totalKredit - $totalDebet) : ($totalDebet - $totalKredit);
        $saldoAkhir = $saldoAwal + $mutasiNet;

        return view('pages.accounting.gl.buku_besar', compact(
            'daftarAkun',
            'daftarBidang',
            'bidangPilihan',
            'akunPilihan',
            'akun',
            'mutasiBuku',
            'saldoAwal',
            'totalDebet',
            'totalKredit',
            'saldoAkhir',
            'dari',
            'sampai'
        ));
    }

    public function cetakGlBukuBesar(Request $request)
    {
        $response = $this->glBukuBesar($request);
        return view('pages.accounting.gl.cetak_buku_besar', $response->getData());
    }

    public function glNeracaLajur(Request $request)
    {
        $rawPeriode = trim((string) $request->input('periode', ''));
        $periode = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawPeriode) ? $rawPeriode : Carbon::now()->format('Y-m');
        $q = trim((string) $request->input('q', ''));
        $kepala = $request->input('kepala', 'all');
        $level = $request->input('level', 'all');
        $bidang = trim((string) $request->input('bidang', 'all'));
        $sembunyikanNol = $request->boolean('hide_zero', false);
        $startOfPeriod = Carbon::parse($periode . '-01')->startOfMonth()->toDateString();
        $endOfPeriod = Carbon::parse($periode . '-01')->endOfMonth()->toDateString();

        $daftarBidang = AkunPerkiraan::getDistinctBidang();

        // 1. Query saldo awal akumulatif sebelum periode berjalan (termasuk seluruh jurnal posted < awal bulan agar TB seimbang lintas bulan)
        $openingMap = JurnalUmumDetail::whereHas('jurnal', function ($query) use ($startOfPeriod) {
                $query->where('status', 'posted')->whereDate('tanggal', '<', $startOfPeriod);
            })
            ->when($bidang !== 'all' && $bidang !== '', fn ($qr) => $qr->where('kode_bidang', $bidang))
            ->selectRaw('kode_perkiraan, MAX(nama_perkiraan) as nama_perkiraan, COALESCE(SUM(debet), 0) as total_debet, COALESCE(SUM(kredit), 0) as total_kredit')
            ->groupBy('kode_perkiraan')
            ->get()
            ->keyBy('kode_perkiraan');

        // 2. Query mutasi bulan berjalan (kecualikan jurnal penutup CLOSE-% agar laba/rugi periode tetap tampak)
        $mutasiMap = JurnalUmumDetail::whereHas('jurnal', function ($query) use ($startOfPeriod, $endOfPeriod) {
                $query->where('status', 'posted')
                    ->whereDate('tanggal', '>=', $startOfPeriod)
                    ->whereDate('tanggal', '<=', $endOfPeriod)
                    ->where(function ($r) {
                        $r->whereNull('referensi')
                          ->orWhere(fn ($x) => $x->where('referensi', 'not like', 'CLOSE-%')->where('referensi', 'not like', 'REV-CLOSE-%'));
                    });
            })
            ->when($bidang !== 'all' && $bidang !== '', fn ($qr) => $qr->where('kode_bidang', $bidang))
            ->selectRaw('kode_perkiraan, MAX(nama_perkiraan) as nama_perkiraan, COALESCE(SUM(debet), 0) as total_debet, COALESCE(SUM(kredit), 0) as total_kredit')
            ->groupBy('kode_perkiraan')
            ->get()
            ->keyBy('kode_perkiraan');

        // 3. Deduplikasi master COA per kode_perkiraan (agregasi saldo_awal lintas akun aktif/nonaktif atau filter bidang)
        $masterGrouped = AkunPerkiraan::orderBy('kode_perkiraan')
            ->when($bidang !== 'all' && $bidang !== '', fn ($qr) => $qr->where('kode_bidang', $bidang))
            ->orderBy('kode_bidang')
            ->get()
            ->groupBy('kode_perkiraan')
            ->map(function ($group, $kode) {
                $first = $group->first();
                $derivedNormal = (str_starts_with((string) $kode, '1.00.11') || str_starts_with((string) $kode, '4.00.05'))
                    ? AkunPerkiraan::deriveSaldoNormalFromKode((string) $kode)
                    : ($first->saldo_normal ?? AkunPerkiraan::deriveSaldoNormalFromKode((string) $kode));
                $names = $group->pluck('nama_perkiraan')->filter()->unique()->values();
                return [
                    'kode_perkiraan' => $kode,
                    'nama_perkiraan' => $names->count() > 1 ? $names->take(2)->implode(' / ') : $first->nama_perkiraan,
                    'kepala'         => (int) $first->kepala,
                    'level'          => (int) ($first->level ?: AkunPerkiraan::deriveLevelFromKode((string) $kode)),
                    'is_header'      => (bool) $first->is_header,
                    'saldo_normal'   => $derivedNormal,
                    'saldo_awal'     => (float) $group->sum('saldo_awal'),
                ];
            });

        // Gabungkan kode yang ada di mutasi/opening GL namun belum terdaftar di master COA
        $allAccounts = collect($masterGrouped->all());
        $glCodes = $openingMap->keys()->merge($mutasiMap->keys())->unique();
        foreach ($glCodes as $glKode) {
            if (!$allAccounts->has($glKode)) {
                $sample = $mutasiMap->get($glKode) ?? $openingMap->get($glKode);
                $allAccounts->put($glKode, [
                    'kode_perkiraan' => $glKode,
                    'nama_perkiraan' => $sample->nama_perkiraan ?? 'Akun GL',
                    'kepala'         => AkunPerkiraan::deriveKepalaFromKode($glKode),
                    'level'          => AkunPerkiraan::deriveLevelFromKode((string) $glKode),
                    'is_header'      => AkunPerkiraan::deriveIsHeaderFromKode((string) $glKode, $sample->nama_perkiraan ?? null),
                    'saldo_normal'   => AkunPerkiraan::deriveSaldoNormalFromKode($glKode),
                    'saldo_awal'     => 0.0,
                ]);
            }
        }

        $daftarAkun = $allAccounts
            ->filter(function ($item) use ($q, $kepala, $level) {
                if ($kepala !== 'all' && (int) $item['kepala'] !== (int) $kepala) {
                    return false;
                }
                if ($level === 'header' && empty($item['is_header'])) {
                    return false;
                } elseif ($level === 'detail' && !empty($item['is_header'])) {
                    return false;
                } elseif ($level !== 'all' && is_numeric($level) && (int) $item['level'] !== (int) $level) {
                    return false;
                }
                if ($q !== '') {
                    $needle = mb_strtolower($q);
                    return str_contains(mb_strtolower($item['kode_perkiraan']), $needle)
                        || str_contains(mb_strtolower($item['nama_perkiraan']), $needle);
                }
                return true;
            })
            ->sortBy('kode_perkiraan')
            ->values();

        $neracaLajur = [];
        $totalMutasiDebet = 0.0;
        $totalMutasiKredit = 0.0;
        $totalDebet = 0.0;
        $totalKredit = 0.0;

        foreach ($daftarAkun as $akun) {
            $kode = $akun['kode_perkiraan'];
            $masterAwal = (float) ($akun['saldo_awal'] ?? 0);

            $openRow = $openingMap->get($kode);
            $openDebet = (float) ($openRow->total_debet ?? 0) + (($akun['saldo_normal'] !== 'kredit' && $masterAwal != 0) ? $masterAwal : 0);
            $openKredit = (float) ($openRow->total_kredit ?? 0) + (($akun['saldo_normal'] === 'kredit' && $masterAwal != 0) ? $masterAwal : 0);

            $mutRow = $mutasiMap->get($kode);
            $mutDebet = (float) ($mutRow->total_debet ?? 0);
            $mutKredit = (float) ($mutRow->total_kredit ?? 0);

            $cumDebet = $openDebet + $mutDebet;
            $cumKredit = $openKredit + $mutKredit;

            if ($akun['saldo_normal'] === 'kredit') {
                $saldoKredit = max(0, $cumKredit - $cumDebet);
                $saldoDebet = max(0, $cumDebet - $cumKredit);
                $saldoAwalNet = ($openKredit - $openDebet);
            } else {
                $saldoDebet = max(0, $cumDebet - $cumKredit);
                $saldoKredit = max(0, $cumKredit - $cumDebet);
                $saldoAwalNet = ($openDebet - $openKredit);
            }

            if ($sembunyikanNol && $saldoDebet == 0 && $saldoKredit == 0 && $mutDebet == 0 && $mutKredit == 0 && $saldoAwalNet == 0) {
                continue;
            }

            $totalMutasiDebet += $mutDebet;
            $totalMutasiKredit += $mutKredit;
            $totalDebet += $saldoDebet;
            $totalKredit += $saldoKredit;

            $neracaLajur[] = [
                'kode'          => $kode,
                'nama'          => $akun['nama_perkiraan'],
                'kepala'        => (int) ($akun['kepala'] ?? AkunPerkiraan::deriveKepalaFromKode($kode)),
                'level'         => (int) ($akun['level'] ?? AkunPerkiraan::deriveLevelFromKode($kode)),
                'is_header'     => (bool) ($akun['is_header'] ?? false),
                'posisi_normal' => $akun['saldo_normal'] ?? 'debet',
                'saldo_awal'    => $saldoAwalNet,
                'mutasi_debet'  => $mutDebet,
                'mutasi_kredit' => $mutKredit,
                'debet'         => $saldoDebet,
                'kredit'        => $saldoKredit,
            ];
        }

        $levelMap = AkunPerkiraan::levelRoleMap();

        return view('pages.accounting.gl.neraca_lajur', compact(
            'periode',
            'neracaLajur',
            'totalMutasiDebet',
            'totalMutasiKredit',
            'totalDebet',
            'totalKredit',
            'q',
            'kepala',
            'level',
            'levelMap',
            'bidang',
            'daftarBidang',
            'sembunyikanNol'
        ));
    }

    public function cetakGlNeracaLajur(Request $request)
    {
        $response = $this->glNeracaLajur($request);
        return view('pages.accounting.gl.cetak_neraca_lajur', $response->getData());
    }
}
