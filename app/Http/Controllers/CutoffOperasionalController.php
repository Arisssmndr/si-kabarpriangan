<?php

namespace App\Http\Controllers;

use App\Models\AuditLogAkuntansi;
use App\Models\DailyCutoff;
use App\Models\MemoUnlock;
use App\Models\PeriodeAkuntansi;
use App\Models\SistemConfig;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CutoffOperasionalController extends Controller
{
    /**
     * Jalankan Tutup Transaksi Harian (Daily Cut-off Lock)
     */
    public function tutup(Request $request)
    {
        $request->validate([
            'tanggal_edisi' => 'required|date',
            'catatan'       => 'nullable|string|max:500',
        ]);

        $tanggal = $request->tanggal_edisi;

        DailyCutoff::markClosed(
            $tanggal,
            Auth::id(),
            $request->catatan ?? 'Tutup transaksi harian pracetak resmi.'
        );

        // Jika ada memo unlock aktif sebelumnya untuk tanggal ini, tutup juga
        MemoUnlock::whereDate('tanggal_target', $tanggal)
            ->where('status', 'OPEN')
            ->update([
                'status'               => 'CLOSED',
                'ditutup_kembali_pada' => now(),
            ]);

        return back()->with('success', "Transaksi edisi {$tanggal} resmi DITUTUP (Cut-Off). Data pracetak dikunci dari penambahan baru.");
    }

    /**
     * Ajukan Memo Digital Buka Cut-Off (Menunggu Otorisasi Divisi Akuntansi sebelum Cut-Off & GL dibuka)
     */
    public function bukaMemo(Request $request)
    {
        $request->validate([
            'tanggal_target'    => 'required|date',
            'kategori_urgensi'  => 'required|string|max:100',
            'nama_pemasang'     => 'required|string|max:150',
            'pengaju'           => 'nullable|string|max:150',
            'spesifikasi_iklan' => 'nullable|string|max:150',
            'estimasi_nominal'  => 'nullable',
            'alasan'            => 'required|string|min:5|max:800',
            'diketahui_oleh'    => 'nullable|string|max:100',
        ]);

        $targetDate = Carbon::parse($request->tanggal_target)->toDateString();
        $periodeKey = Carbon::parse($targetDate)->format('Y-m');
        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            $msg = "Periode {$periodeKey} sudah Tutup Buku (terkunci). Pengajuan memo buka cut-off untuk tanggal {$targetDate} ditolak.";
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }
            return back()->withInput()->with('error', $msg);
        }

        $nomorMemo = $request->filled('nomor_memo')
            ? strtoupper(trim($request->nomor_memo))
            : MemoUnlock::generateNomorMemo();

        $estimasiClean = (int) preg_replace('/[^0-9]/', '', (string) ($request->estimasi_nominal ?? 0));
        $pengajuStr = trim((string) ($request->input('pengaju') ?: (Auth::user()->name ?? 'Front Office')));
        $spekInput  = trim((string) $request->input('spesifikasi_iklan'));
        $spesifikasiFinal = $spekInput !== '' ? $spekInput : $pengajuStr;

        // Status awal WAJIB PENDING + CLOSED; baru terbuka & unpull GL setelah disetujui Akuntansi
        $memo = MemoUnlock::create([
            'tanggal_target'      => $targetDate,
            'nomor_memo'          => $nomorMemo,
            'kategori_urgensi'    => $request->input('kategori_urgensi', 'Iklan Dukacita'),
            'nama_pemasang'       => $request->input('nama_pemasang'),
            'spesifikasi_iklan'   => $spesifikasiFinal,
            'estimasi_nominal'    => $estimasiClean,
            'alasan'              => $request->alasan,
            'tujuan_divisi'       => 'iklan',
            'status_akuntansi'    => 'PENDING',
            'diketahui_oleh'      => $request->input('diketahui_oleh', 'Shinta Dewi, SH., M.H.'),
            'dibuka_oleh_user_id' => Auth::id(),
            'status'              => 'CLOSED',
            'dibuka_pada'         => null,
        ]);

        AuditLogAkuntansi::catat(
            'AJUKAN_CUTOFF',
            'IKLAN',
            "Pengajuan memo buka cut-off #{$memo->nomor_memo} target {$targetDate} oleh {$pengajuStr} (Menunggu Otorisasi Akuntansi)"
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'     => 'success',
                'message'    => "Memo Digital #{$memo->nomor_memo} berhasil dikirim ke Divisi Akuntansi. Kunci edisi {$targetDate} akan terbuka setelah disetujui Akuntansi.",
                'data'       => [
                    'id'               => $memo->id,
                    'nomor_memo'       => $memo->nomor_memo,
                    'tanggal_target'   => Carbon::parse($memo->tanggal_target)->toDateString(),
                    'kategori_urgensi' => $memo->kategori_urgensi,
                    'status_akuntansi' => $memo->status_akuntansi,
                    'cetak_url'        => route('iklan.cutoff.memo-unlock.cetak', $memo->id),
                ],
                'next_nomor' => MemoUnlock::generateNomorMemo(),
            ]);
        }

        return back()->with('success', "Memo Digital #{$memo->nomor_memo} resmi diajukan ke Divisi Akuntansi. Menunggu persetujuan Akuntansi agar kunci edisi {$targetDate} dibuka.");
    }

    /**
     * Tutup Kembali Memo Unlock setelah order darurat selesai diinput (siap ditarik ulang Akuntansi)
     */
    public function tutupMemo(string $id)
    {
        $memo = MemoUnlock::findOrFail($id);

        if ($memo->isPending() || $memo->isRejected()) {
            return back()->with('error', "Memo #{$memo->nomor_memo} belum disetujui atau sudah ditolak, tidak perlu dikunci kembali.");
        }

        $memo->update([
            'status'               => 'CLOSED',
            'ditutup_kembali_pada' => now(),
        ]);

        if ($memo->tanggal_target) {
            DailyCutoff::markClosed(
                Carbon::parse($memo->tanggal_target)->toDateString(),
                Auth::id(),
                "Dikunci kembali setelah revisi Memo #{$memo->nomor_memo}."
            );
        }

        AuditLogAkuntansi::catat(
            'TUTUP_MEMO_CUTOFF',
            'IKLAN',
            "Penutupan kembali Memo #{$memo->nomor_memo} oleh Divisi Iklan (edisi siap ditarik ulang Akuntansi)"
        );

        return back()->with('success', "Memo #{$memo->nomor_memo} resmi DITUTUP KEMBALI. Edisi kembali terkunci Cut-Off dan siap ditarik ulang Akuntansi.");
    }

    /**
     * Tampilan / Cetak Dokumen Resmi Memo Digital Buka Cut-Off (Tembusan Divisi Akuntansi)
     */
    public function cetakMemo(string $id)
    {
        $memo = MemoUnlock::with('dibukaOleh')->findOrFail($id);

        return view('pages.iklan.rekap_pracetak.cetak_memo', compact('memo'));
    }

    /**
     * Riwayat Seluruh Memo Buka Kunci Divisi Iklan
     */
    public function memoHistory(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $status = strtoupper(trim((string) $request->input('status', '')));
        $tanggal = $request->input('tanggal');

        $baseQuery = MemoUnlock::query()->where(function ($sub) {
            $sub->where('nomor_memo', 'like', '%IKL%')
                ->orWhere(function ($nested) {
                    $nested->where('tujuan_divisi', '!=', 'sirkulasi')
                           ->where('nomor_memo', 'not like', '%SRK%')
                           ->where('nomor_memo', 'not like', '%SIRK%')
                           ->where('nomor_memo', 'not like', 'REQ-ULK-%');
                });
        });

        $stats = [
            'total'    => (clone $baseQuery)->count(),
            'pending'  => (clone $baseQuery)->where('status_akuntansi', 'PENDING')->count(),
            'approved' => (clone $baseQuery)->whereIn('status_akuntansi', ['APPROVED', 'OPEN', 'DISETUJUI', 'TERKIRIM'])->count(),
            'rejected' => (clone $baseQuery)->whereIn('status_akuntansi', ['REJECTED', 'DITOLAK'])->count(),
        ];

        $query = (clone $baseQuery)->with(['dibukaOleh', 'diresponOleh'])->latest();

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('nomor_memo', 'like', "%{$q}%")
                    ->orWhere('alasan', 'like', "%{$q}%")
                    ->orWhere('nama_pemasang', 'like', "%{$q}%")
                    ->orWhere('kategori_urgensi', 'like', "%{$q}%");
            });
        }

        if ($status !== '' && $status !== 'SEMUA') {
            if ($status === 'APPROVED') {
                $query->whereIn('status_akuntansi', ['APPROVED', 'OPEN', 'DISETUJUI', 'TERKIRIM']);
            } elseif ($status === 'REJECTED') {
                $query->whereIn('status_akuntansi', ['REJECTED', 'DITOLAK']);
            } else {
                $query->where('status_akuntansi', $status);
            }
        }

        if (!empty($tanggal)) {
            $query->whereDate('tanggal_target', $tanggal);
        }

        $memos = $query->paginate(15)->withQueryString();

        return view('pages.iklan.memo.history', compact('memos', 'stats', 'q', 'status', 'tanggal'));
    }
}
