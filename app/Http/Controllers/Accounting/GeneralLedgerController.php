<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AkunPerkiraan;
use App\Models\AuditLogAkuntansi;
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

    public function glJurnal(Request $request)
    {
        $query = JurnalUmum::with([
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
        ]);

        if ($request->filled('q')) {
            $q = trim($request->q);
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
        if ($request->filled('sumber') && $request->sumber !== 'all') {
            $query->where('sumber', $request->sumber);
        }
        if ($request->filled('gab') && $request->gab !== 'all') {
            $query->where('kode_jurnal_gab', $request->gab);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('dari')) {
            $query->whereDate('tanggal', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('tanggal', '<=', $request->sampai);
        }

        $stats = [
            'total_jurnal'  => (clone $query)->count(),
            'total_nominal' => (float) (clone $query)->where('status', 'posted')->whereNull('reversed_by_jurnal_id')->sum('total_debet'),
            'posted_count'  => (clone $query)->where('status', 'posted')->count(),
            'draft_count'   => (clone $query)->where('status', 'draft')->count(),
        ];

        $gabMap = JurnalUmum::gabLabelMap();
        $jurnalList = $query->latest('tanggal')->latest('id')->paginate(20)->withQueryString();
        return view('pages.accounting.gl.jurnal', compact('jurnalList', 'stats', 'gabMap'));
    }

    public function cetakGlJurnal(Request $request)
    {
        $query = JurnalUmum::with([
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
        ]);
        if ($request->filled('q')) {
            $q = trim($request->q);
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
        if ($request->filled('sumber') && $request->sumber !== 'all') {
            $query->where('sumber', $request->sumber);
        }
        if ($request->filled('gab') && $request->gab !== 'all') {
            $query->where('kode_jurnal_gab', $request->gab);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('dari')) {
            $query->whereDate('tanggal', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('tanggal', '<=', $request->sampai);
        }
        $jurnalList = $query->orderBy('tanggal', 'asc')->orderBy('id', 'asc')->get();
        return view('pages.accounting.gl.cetak_jurnal', compact('jurnalList'));
    }

    public function glMemorial(Request $request)
    {
        $this->accountingService->ensureSystemAccountsExist();
        $daftarAkun = AkunPerkiraan::aktif()->detailPostable()->orderBy('kode_bidang')->orderBy('kode_perkiraan')->get();
        return view('pages.accounting.gl.memorial', compact('daftarAkun'));
    }

    public function storeGlMemorial(Request $request)
    {
        $request->validate([
            'tanggal'     => 'required|date',
            'referensi'   => 'nullable|string|max:60',
            'keterangan'  => 'required|string|max:255',
            'akun_debet'  => 'required|string',
            'akun_kredit' => 'required|string',
            'nominal'     => 'required|numeric|min:1',
            'action_mode' => 'nullable|in:posted,draft',
            'sumber'      => 'nullable|in:manual,akrual',
        ]);

        [$bidangDebet, $kodeDebet] = str_contains($request->akun_debet, '|')
            ? explode('|', $request->akun_debet, 2)
            : [null, trim((string) $request->akun_debet)];
        [$bidangKredit, $kodeKredit] = str_contains($request->akun_kredit, '|')
            ? explode('|', $request->akun_kredit, 2)
            : [null, trim((string) $request->akun_kredit)];

        if ($kodeDebet === $kodeKredit && $bidangDebet === $bidangKredit) {
            return redirect()->back()->withInput()->with('error', 'Akun Debet dan Akun Kredit tidak boleh sama.');
        }

        $periodeKey = Carbon::parse($request->tanggal)->format('Y-m');
        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->withInput()->with('error', "Periode {$periodeKey} sudah ditutup (terkunci). Pembuatan jurnal ditolak.");
        }

        $status = $request->input('action_mode', 'posted');
        $sumber = $request->input('sumber', 'manual');
        $nominal = (float) $request->nominal;

        $akunDebetQuery = AkunPerkiraan::where('kode_perkiraan', $kodeDebet);
        if ($bidangDebet) {
            $akunDebetQuery->where('kode_bidang', $bidangDebet);
        }
        $akunDebet = $akunDebetQuery->first();

        $akunKreditQuery = AkunPerkiraan::where('kode_perkiraan', $kodeKredit);
        if ($bidangKredit) {
            $akunKreditQuery->where('kode_bidang', $bidangKredit);
        }
        $akunKredit = $akunKreditQuery->first();

        if ($bidangDebet && !$akunDebet) {
            return redirect()->back()->withInput()->with('error', 'Akun Perkiraan Debet tidak ditemukan dalam Master COA.');
        }
        if ($bidangKredit && !$akunKredit) {
            return redirect()->back()->withInput()->with('error', 'Akun Perkiraan Kredit tidak ditemukan dalam Master COA.');
        }
        if ($akunDebet && $akunDebet->is_header) {
            return redirect()->back()->withInput()->with('error', "Akun Debet {$akunDebet->kode_perkiraan} ({$akunDebet->nama_perkiraan}) adalah akun Header (Ringkasan Level {$akunDebet->level}) dan tidak dapat diposting langsung. Pilih akun Detail (Level 5-9).");
        }
        if ($akunKredit && $akunKredit->is_header) {
            return redirect()->back()->withInput()->with('error', "Akun Kredit {$akunKredit->kode_perkiraan} ({$akunKredit->nama_perkiraan}) adalah akun Header (Ringkasan Level {$akunKredit->level}) dan tidak dapat diposting langsung. Pilih akun Detail (Level 5-9).");
        }

        $noJurnal = DB::transaction(function () use ($request, $nominal, $akunDebet, $akunKredit, $kodeDebet, $kodeKredit, $bidangDebet, $bidangKredit, $status, $sumber) {
            $noJurnal = JurnalUmum::generateNomorJurnal($request->tanggal);
            $isPosted = $status === 'posted';

            $jurnal = JurnalUmum::create([
                'no_jurnal'    => $noJurnal,
                'tanggal'      => $request->tanggal,
                'tipe'         => 'memorial',
                'sumber'       => $sumber,
                'referensi'    => $request->referensi ?: ($sumber === 'akrual' ? 'AKRUAL' : 'MEMORIAL'),
                'keterangan'   => $request->keterangan,
                'total_debet'  => $nominal,
                'total_kredit' => $nominal,
                'is_balanced'  => true,
                'status'       => $status,
                'user_id'      => auth()->id() ?? 1,
                'approved_by'  => $isPosted ? (auth()->id() ?? 1) : null,
                'approved_at'  => $isPosted ? now() : null,
            ]);

            JurnalUmumDetail::create([
                'jurnal_umum_id'    => $jurnal->id,
                'akun_perkiraan_id' => $akunDebet?->id,
                'kode_bidang'       => $akunDebet?->kode_bidang ?? $bidangDebet,
                'kode_perkiraan'    => $kodeDebet,
                'nama_perkiraan'    => $akunDebet ? $akunDebet->nama_perkiraan : 'Akun Debet',
                'debet'             => $nominal,
                'kredit'            => 0,
                'urutan'            => 1,
            ]);

            JurnalUmumDetail::create([
                'jurnal_umum_id'    => $jurnal->id,
                'akun_perkiraan_id' => $akunKredit?->id,
                'kode_bidang'       => $akunKredit?->kode_bidang ?? $bidangKredit,
                'kode_perkiraan'    => $kodeKredit,
                'nama_perkiraan'    => $akunKredit ? $akunKredit->nama_perkiraan : 'Akun Kredit',
                'debet'             => 0,
                'kredit'            => $nominal,
                'urutan'            => 2,
            ]);

            AuditLogAkuntansi::catat(
                $isPosted ? 'POST_MEMORIAL' : 'DRAFT_MEMORIAL',
                'GL',
                ($isPosted ? 'Posting ' : 'Simpan Draft ') . "Jurnal {$noJurnal} sebesar Rp " . number_format($nominal, 0, ',', '.') . " ({$request->keterangan})"
            );

            return $noJurnal;
        });

        $msg = $status === 'draft'
            ? "Draft Jurnal {$noJurnal} berhasil disimpan (menunggu persetujuan posting)."
            : "Jurnal Memorial {$noJurnal} berhasil diposting ke GL.";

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

        $fakturExists = \App\Models\TransaksiKoran::where('nofakturkoran', $noFaktur)->exists()
            || \App\Models\TransaksiOnline::where('nofakturonline', $noFaktur)->exists()
            || \App\Models\TransaksiPriangan::where('nofakturpriangan', $noFaktur)->exists()
            || \App\Models\PaketIklan::where('nofaktur_paket', $noFaktur)->exists()
            || \App\Models\Faktur::where('no_faktur', $noFaktur)->exists();

        if (!$fakturExists) {
            return redirect()->back()->withInput()->with('error', "Nomor faktur {$noFaktur} tidak ditemukan.");
        }

        $nominal = (float) $request->nominal;
        $akunUm = $this->accountingService->getMappedAccount('uang_muka_iklan');
        $pendapatanKey = match (true) {
            str_starts_with(strtoupper($noFaktur), 'IKLO') => 'pendapatan_online',
            str_starts_with(strtoupper($noFaktur), 'PRG')  => 'pendapatan_tv',
            default                                        => 'pendapatan_koran',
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
            'tanggal'    => $request->tanggal,
            'tipe'       => 'auto',
            'sumber'     => 'iklan',
            'referensi'  => "RLS-UM/{$noFaktur}",
            'keterangan' => "Realisasi Pendapatan Uang Muka Iklan Faktur {$noFaktur}",
        ], [
            [
                'kode_perkiraan' => $akunUm['kode'],
                'nama_perkiraan' => $akunUm['nama'],
                'debet'          => $nominal,
                'kredit'         => 0,
            ],
            [
                'kode_perkiraan' => $akunPendapatan['kode'],
                'nama_perkiraan' => $akunPendapatan['nama'],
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
                        $r->whereNull('referensi')->orWhere('referensi', 'not like', 'CLOSE-%');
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
