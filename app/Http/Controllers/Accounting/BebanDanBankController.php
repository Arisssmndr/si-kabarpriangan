<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AkunPerkiraan;
use App\Models\AnggaranRab;
use App\Models\AsetTetap;
use App\Models\AuditLogAkuntansi;
use App\Models\BuktiPengeluaran;
use App\Models\JurnalUmum;
use App\Models\JurnalUmumDetail;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\PengajuanAnggaran;
use App\Models\PeriodeAkuntansi;
use App\Models\RekonsiliasiBank;
use App\Models\ShiftKasir;
use App\Models\VendorTagihan;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BebanDanBankController extends Controller
{
    public function __construct(protected AccountingService $accountingService)
    {
    }

    public function bebanVerifikasi(Request $request)
    {
        $query = $this->accountingService->kasKeluarBebanAktif()->with('kasir');

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('no_bkk', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%")
                    ->orWhere('diberikan_kepada', 'like', "%{$q}%")
                    ->orWhere('kategori', 'like', "%{$q}%");
            });
        }

        if ($request->input('status') === 'pending') {
            $query->where('is_pulled_accounting', false);
        } elseif ($request->input('status') === 'posted') {
            $query->where('is_pulled_accounting', true);
        }

        if ($request->filled('dari')) {
            $query->whereDate('tanggal_keluar', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('tanggal_keluar', '<=', $request->sampai);
        }

        $daftarBeban = $query->latest('tanggal_keluar')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $daftarAkunBeban = AkunPerkiraan::aktif()
            ->where(function ($sub) {
                $sub->whereIn('kepala', [5, 6])
                    ->orWhere('kategori', 'like', '%Beban%');
            })
            ->orderBy('kode_perkiraan')
            ->get();

        $totalBelumPosting = (float) $this->accountingService->kasKeluarBebanAktif()->where('is_pulled_accounting', false)->sum('nominal_keluar');
        $totalSudahPosting = (float) $this->accountingService->kasKeluarBebanAktif()->where('is_pulled_accounting', true)->sum('nominal_keluar');
        $countBelumPosting = $this->accountingService->kasKeluarBebanAktif()->where('is_pulled_accounting', false)->count();
        $countSudahPosting = $this->accountingService->kasKeluarBebanAktif()->where('is_pulled_accounting', true)->count();

        return view('pages.accounting.beban.verifikasi', compact(
            'daftarBeban',
            'daftarAkunBeban',
            'totalBelumPosting',
            'totalSudahPosting',
            'countBelumPosting',
            'countSudahPosting'
        ));
    }

    public function postingBebanGl(Request $request, $id)
    {
        $request->validate([
            'kode_perkiraan' => 'required|string',
        ]);

        $kasKeluar = KasKeluar::findOrFail($id);
        if ($kasKeluar->status_void) {
            return redirect()->back()->with('error', 'Bukti kas keluar yang sudah di-void tidak dapat diposting ke GL.');
        }
        if ($kasKeluar->is_pulled_accounting) {
            return redirect()->back()->with('error', 'Bukti kas keluar ini sudah diposting ke GL.');
        }

        if (!$kasKeluar->is_closed) {
            $shift = $kasKeluar->shift_id ? ShiftKasir::find($kasKeluar->shift_id) : null;
            if ($shift && in_array($shift->status, ['open', 'aktif'])) {
                return redirect()->back()->with('error', 'Shift kasir masih aktif. Tutup kasir terlebih dahulu sebelum posting ke jurnal.');
            }
        }

        $nominal = (float) ($kasKeluar->nominal_keluar ?: $kasKeluar->jumlah_keluar ?: 0);
        if ($nominal <= 0) {
            return redirect()->back()->with('error', 'Nominal pengeluaran bernilai Rp 0 atau tidak valid.');
        }
        $tglPosting = ($kasKeluar->tgl_transaksi ?: $kasKeluar->tanggal_keluar ?: Carbon::today())->toDateString();
        $periodeKey = Carbon::parse($tglPosting)->format('Y-m');

        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->with('error', "Periode {$periodeKey} sudah ditutup (terkunci). Posting beban operasional ditolak.");
        }

        $akunBeban = AkunPerkiraan::where('kode_perkiraan', $request->kode_perkiraan)->first();
        $namaAkunBeban = $akunBeban ? $akunBeban->nama_perkiraan : 'Beban Operasional';

        // Tentukan akun sumber dana kasir/bank secara dinamis berdasarkan bank_tujuan / metode_bayar / keterangan
        $metode = strtolower((string) ($kasKeluar->metode_bayar ?? 'tunai'));
        $ketLower = trim((string) ($kasKeluar->bank_tujuan ?? '') . ' ' . ($kasKeluar->keterangan ?? '') . ' ' . ($kasKeluar->diberikan_kepada ?? ''));
        if (in_array($metode, ['transfer', 'qris', 'giro', 'cek'], true)) {
            $akunSumber = $this->accountingService->resolveBankAccountByText($ketLower, 'bank_bca');
        } else {
            $akunSumber = $this->accountingService->getMappedAccount('kas_operasional');
        }
        $akunSumberModel = AkunPerkiraan::where('kode_perkiraan', $akunSumber['kode'])->first();

        $posted = DB::transaction(function () use ($kasKeluar, $nominal, $tglPosting, $request, $akunBeban, $namaAkunBeban, $akunSumber, $akunSumberModel) {
            $lockedKk = KasKeluar::lockForUpdate()->findOrFail($kasKeluar->id);
            if ($lockedKk->status_void || $lockedKk->is_pulled_accounting) {
                return false;
            }

            $noBuktiKk = (string) ($lockedKk->no_bkk ?: "BKK-{$lockedKk->id}");
            $gabKk = JurnalUmum::deriveKodeGab('kasir', 'auto', $noBuktiKk, (string) $lockedKk->kode_bagian);
            $noJurnal = JurnalUmum::generateNomorJurnal($tglPosting, $gabKk);
            $noUrutJurnal = JurnalUmum::extractNoUrutFromNoJurnal($noJurnal);
            $ketKk = trim((string) ($lockedKk->keterangan ?: ($lockedKk->diberikan_kepada ?: 'Beban Operasional')));

            $jurnal = JurnalUmum::create([
                'no_jurnal'       => $noJurnal,
                'no_urut_jurnal'  => $noUrutJurnal,
                'tanggal'         => $tglPosting,
                'tanggal_entry'   => now()->toDateString(),
                'tipe'            => 'auto',
                'sumber'          => 'kasir',
                'kode_jurnal_gab' => $gabKk,
                'jurnal_id_kode'  => JurnalUmum::resolveJurnalIdFromGab($gabKk),
                'referensi'       => $noBuktiKk,
                'source_type'     => KasKeluar::class,
                'source_id'       => $lockedKk->id,
                'keterangan'      => "Beban: {$ketKk}" . ($lockedKk->diberikan_kepada ? " ({$lockedKk->diberikan_kepada})" : ''),
                'total_debet'     => $nominal,
                'total_kredit'    => $nominal,
                'is_balanced'     => true,
                'status'          => 'posted',
                'user_id'         => auth()->id() ?? 1,
                'approved_by'     => auth()->id() ?? 1,
                'approved_at'     => now(),
            ]);

            JurnalUmumDetail::create([
                'jurnal_umum_id'    => $jurnal->id,
                'akun_perkiraan_id' => $akunBeban?->id,
                'kode_bidang'       => $lockedKk->kode_bagian ?: $akunBeban?->kode_bidang,
                'kode_perkiraan'    => $request->kode_perkiraan,
                'nomor_bukti'       => $noBuktiKk,
                'tanggal_transaksi' => $tglPosting,
                'nama_perkiraan'    => $namaAkunBeban,
                'partner_nama'      => trim((string) ($lockedKk->diberikan_kepada ?: $lockedKk->nama_penerima)) ?: null,
                'debet'             => $nominal,
                'kredit'            => 0,
                'keterangan_baris'  => $ketKk,
                'urutan'            => 1,
                'no_jurnal_baris'   => $noUrutJurnal,
                'kode_gab_baris'    => $gabKk,
                'source_type'       => KasKeluar::class,
                'source_id'         => $lockedKk->id,
            ]);

            JurnalUmumDetail::create([
                'jurnal_umum_id'    => $jurnal->id,
                'akun_perkiraan_id' => $akunSumberModel?->id,
                'kode_bidang'       => $akunSumberModel?->kode_bidang ?? $lockedKk->kode_bagian,
                'kode_perkiraan'    => $akunSumber['kode'],
                'nomor_bukti'       => $noBuktiKk,
                'tanggal_transaksi' => $tglPosting,
                'nama_perkiraan'    => $akunSumber['nama'],
                'partner_nama'      => trim((string) ($lockedKk->diberikan_kepada ?: $lockedKk->nama_penerima)) ?: null,
                'debet'             => 0,
                'kredit'            => $nominal,
                'keterangan_baris'  => $ketKk,
                'urutan'            => 2,
                'no_jurnal_baris'   => $noUrutJurnal,
                'kode_gab_baris'    => $gabKk,
                'source_type'       => KasKeluar::class,
                'source_id'         => $lockedKk->id,
            ]);

            $lockedKk->update([
                'is_pulled_accounting'  => true,
                'status_tarik_akunting' => true,
                'kode_perkiraan'        => $request->kode_perkiraan,
                'nama_perkiraan'        => $namaAkunBeban,
            ]);

            AuditLogAkuntansi::catat(
                'POST_BEBAN',
                'GL',
                "Posting beban {$lockedKk->no_bkk} sebesar Rp " . number_format($nominal, 0, ',', '.') . " ke akun {$request->kode_perkiraan} (Jurnal: {$noJurnal})"
            );

            return true;
        });

        if (!$posted) {
            return redirect()->back()->with('error', 'Bukti kas keluar ini sudah diposting atau di-void sebelumnya.');
        }

        return redirect()->back()->with('success', 'Beban pengeluaran kasir berhasil diposting ke GL.');
    }

    public function bebanMutasiBank(Request $request)
    {
        $bulanPilihan = $request->input('bulan', Carbon::now()->format('Y-m'));
        $q = trim((string) $request->input('q', ''));
        $rekening = $request->input('rekening', 'all');
        $dari = $request->input('dari');
        $sampai = $request->input('sampai');

        $queryMasuk = $this->accountingService->kasMasukAktif();
        if ($rekening === 'all') {
            $queryMasuk->where(function ($sub) {
                $sub->where('metode_bayar', 'transfer')
                    ->orWhereNotNull('bank_tujuan');
            });
        } elseif ($rekening === 'bca') {
            $queryMasuk->where('bank_tujuan', 'like', '%BCA%');
        } elseif ($rekening === 'bjb') {
            $queryMasuk->where('bank_tujuan', 'like', '%BJB%');
        } elseif ($rekening === 'kasir') {
            $queryMasuk->whereIn('metode_bayar', ['tunai', 'kas_fisik']);
        }

        if ($dari && $sampai) {
            $queryMasuk->whereRaw('DATE(COALESCE(tanggal_terima, tgl_transaksi)) BETWEEN ? AND ?', [$dari, $sampai]);
        } else {
            $queryMasuk->whereRaw("DATE(COALESCE(tanggal_terima, tgl_transaksi)) LIKE ?", ["{$bulanPilihan}%"]);
        }

        if ($q !== '') {
            $queryMasuk->where(function ($sub) use ($q) {
                $sub->where('no_kuitansi', 'like', "%{$q}%")
                    ->orWhere('no_bkm', 'like', "%{$q}%")
                    ->orWhere('no_faktur_ref', 'like', "%{$q}%")
                    ->orWhere('terima_dari', 'like', "%{$q}%")
                    ->orWhere('nama_pembayar', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%");
            });
        }

        $mutasiMasuk = $queryMasuk->latest('id')->get();

        $queryKeluar = KasKeluar::where(fn ($sub) => $sub->where('status_void', false)->orWhereNull('status_void'));
        if ($rekening === 'all') {
            $queryKeluar->where('metode_bayar', 'transfer')
                ->where(fn ($sub) => $sub->whereNull('kategori_beban')->orWhere('kategori_beban', '!=', 'setor_bank'));
        } elseif ($rekening === 'bca') {
            $queryKeluar->where('metode_bayar', 'transfer')
                ->where(fn ($sub) => $sub->whereNull('kategori_beban')->orWhere('kategori_beban', '!=', 'setor_bank'))
                ->where(function ($sub) {
                    $sub->where('keterangan', 'like', '%BCA%')
                        ->orWhere('nama_perkiraan', 'like', '%BCA%');
                });
        } elseif ($rekening === 'bjb') {
            $queryKeluar->where('metode_bayar', 'transfer')
                ->where(fn ($sub) => $sub->whereNull('kategori_beban')->orWhere('kategori_beban', '!=', 'setor_bank'))
                ->where(function ($sub) {
                    $sub->where('keterangan', 'like', '%BJB%')
                        ->orWhere('nama_perkiraan', 'like', '%BJB%');
                });
        } elseif ($rekening === 'kasir') {
            $queryKeluar->whereIn('metode_bayar', ['tunai', 'kas_fisik']);
        }

        if ($dari && $sampai) {
            $queryKeluar->whereBetween('tanggal_keluar', [$dari, $sampai]);
        } else {
            $queryKeluar->where('tanggal_keluar', 'like', "{$bulanPilihan}%");
        }

        if ($q !== '') {
            $queryKeluar->where(function ($sub) use ($q) {
                $sub->where('no_bkk', 'like', "%{$q}%")
                    ->orWhere('diberikan_kepada', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%");
            });
        }

        $mutasiKeluar = $queryKeluar->latest('tanggal_keluar')->get();

        $totalMasuk = (float) $mutasiMasuk->sum('jumlah_dibayar');
        $totalKeluar = (float) $mutasiKeluar->sum('nominal_keluar');
        $saldoMutasi = $totalMasuk - $totalKeluar;

        // Data Rekonsiliasi Bank (Rekening Koran)
        $rekonList = Schema::hasTable('rekonsiliasi_banks')
            ? RekonsiliasiBank::with('jurnal')
                ->where('periode', $bulanPilihan)
                ->orderByDesc('tanggal_transaksi')
                ->orderByDesc('id')
                ->get()
            : collect();

        $rekonStats = [
            'total'     => $rekonList->count(),
            'matched'   => $rekonList->where('status_match', 'matched')->count(),
            'adjusted'  => $rekonList->where('status_match', 'adjusted')->count(),
            'unmatched' => $rekonList->where('status_match', 'unmatched')->count(),
        ];

        $kodeBca = $this->accountingService->getMappedAccount('bank_bca')['kode'];
        $kodeBjb = $this->accountingService->getMappedAccount('bank_bjb')['kode'];
        $awalBca = (float) AkunPerkiraan::where('kode_perkiraan', $kodeBca)->sum('saldo_awal');
        $awalBjb = (float) AkunPerkiraan::where('kode_perkiraan', $kodeBjb)->sum('saldo_awal');
        $saldoBukuBca = $awalBca + (float) JurnalUmumDetail::whereHas('jurnal', fn ($qr) => $qr->where('status', 'posted'))
            ->where('kode_perkiraan', $kodeBca)
            ->selectRaw('COALESCE(SUM(debet - kredit), 0) as net')->value('net');
        $saldoBukuBjb = $awalBjb + (float) JurnalUmumDetail::whereHas('jurnal', fn ($qr) => $qr->where('status', 'posted'))
            ->where('kode_perkiraan', $kodeBjb)
            ->selectRaw('COALESCE(SUM(debet - kredit), 0) as net')->value('net');

        $pendingMutasiCount = $this->accountingService->kasMasukAktif()
            ->whereIn('kode_bagian', ['09', '14'])
            ->where(fn ($qr) => $qr->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'))
            ->count()
            + KasKeluar::where(fn ($qr) => $qr->where('status_void', false)->orWhereNull('status_void'))
                ->where('kategori_beban', 'setor_bank')
                ->where('metode_bayar', 'kas_fisik')
                ->where(fn ($qr) => $qr->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting'))
                ->count();

        return view('pages.accounting.beban.mutasi_bank', compact(
            'bulanPilihan',
            'mutasiMasuk',
            'mutasiKeluar',
            'totalMasuk',
            'totalKeluar',
            'saldoMutasi',
            'q',
            'rekening',
            'dari',
            'sampai',
            'rekonList',
            'rekonStats',
            'saldoBukuBca',
            'saldoBukuBjb',
            'pendingMutasiCount'
        ));
    }

    public function pullMutasiKasBankGl(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
        ]);

        $res = $this->accountingService->prosesHitungMutasiKasBankLainnya(
            $request->tanggal,
            auth()->id() ?? 1,
            false
        );

        return redirect()->back()->with($res['success'] ? 'success' : 'error', $res['message']);
    }

    public function storeRekonBank(Request $request)
    {
        $request->validate([
            'periode'           => 'required|date_format:Y-m',
            'rekening_bank'     => 'required|string|max:100',
            'tanggal_transaksi' => 'required|date',
            'uraian_bank'       => 'required|string|max:255',
            'tipe_mutasi'       => 'required|in:kredit_masuk,debet_keluar',
            'nominal'           => 'required|numeric|min:1',
            'referensi_bank'    => 'nullable|string|max:100',
        ]);

        $akunBank = $this->accountingService->resolveBankAccountByText($request->rekening_bank, 'bank_bca');
        $namaLower = strtolower((string) $akunBank['nama']);
        $shortBank = match (true) {
            str_contains($namaLower, 'bca')     => 'BCA',
            str_contains($namaLower, 'btn')     => 'BTN',
            str_contains($namaLower, 'bmi')     => 'BMI',
            str_contains($namaLower, 'bri')     => 'BRI SYARIAH',
            str_contains($namaLower, 'bjb'),
            str_contains($namaLower, 'jabar')   => 'BJB',
            default                             => mb_substr((string) $akunBank['nama'], 0, 30),
        };

        RekonsiliasiBank::create([
            'periode'             => $request->periode,
            'rekening_bank'       => $shortBank,
            'kode_perkiraan_bank' => $akunBank['kode'],
            'tanggal_transaksi'   => $request->tanggal_transaksi,
            'uraian_bank'         => $request->uraian_bank,
            'referensi_bank'      => $request->referensi_bank,
            'tipe_mutasi'         => $request->tipe_mutasi,
            'nominal'             => (float) $request->nominal,
            'status_match'        => 'unmatched',
            'user_id'             => auth()->id() ?? 1,
        ]);

        AuditLogAkuntansi::catat('REKON_TAMBAH', 'BANK', "Input mutasi rekening koran {$shortBank} ({$akunBank['kode']}): {$request->uraian_bank} (Rp " . number_format((float) $request->nominal, 0, ',', '.') . ")");

        return redirect()->back()->with('success', 'Baris mutasi rekening koran berhasil ditambahkan ke daftar rekonsiliasi.');
    }

    public function autoMatchRekonBank(Request $request)
    {
        $periode = $request->input('periode', Carbon::now()->format('Y-m'));
        $unmatched = RekonsiliasiBank::where('periode', $periode)
            ->where('status_match', 'unmatched')
            ->get();

        $matchedCount = 0;
        $alreadyMatchedKm = RekonsiliasiBank::where('matched_model', 'KasMasuk')->whereNotNull('matched_id')->pluck('matched_id')->all();
        $alreadyMatchedKk = RekonsiliasiBank::where('matched_model', 'KasKeluar')->whereNotNull('matched_id')->pluck('matched_id')->all();
        $alreadyMatchedVp = RekonsiliasiBank::where('matched_model', 'VendorPembayaran')->whereNotNull('matched_id')->pluck('matched_id')->all();

        foreach ($unmatched as $rek) {
            $start = Carbon::parse($rek->tanggal_transaksi)->subDays(3)->toDateString();
            $end = Carbon::parse($rek->tanggal_transaksi)->addDays(3)->toDateString();
            $nominal = (float) $rek->nominal;

            if ($rek->tipe_mutasi === 'kredit_masuk') {
                $km = $this->accountingService->kasMasukAktif()
                    ->when(!empty($alreadyMatchedKm), fn ($q) => $q->whereNotIn('id', $alreadyMatchedKm))
                    ->where('bank_tujuan', 'like', '%' . $rek->rekening_bank . '%')
                    ->where(function ($q) use ($start, $end) {
                        $q->whereBetween('tgl_transaksi', [$start, $end])
                          ->orWhereBetween('tanggal_terima', [$start, $end]);
                    })
                    ->where(function ($q) use ($nominal) {
                        $q->where('jumlah_dibayar', $nominal)->orWhere('jumlah_diterima', $nominal);
                    })
                    ->first();

                if ($km) {
                    $rek->update([
                        'status_match'  => 'matched',
                        'matched_model' => 'KasMasuk',
                        'matched_id'    => $km->id,
                    ]);
                    $alreadyMatchedKm[] = $km->id;
                    $matchedCount++;
                } else {
                    // Cocokkan juga dengan Setoran Kas ke Bank (KO-09) pada KasKeluar
                    $kkSetor = KasKeluar::where(fn ($q) => $q->where('status_void', false)->orWhereNull('status_void'))
                        ->when(!empty($alreadyMatchedKk), fn ($q) => $q->whereNotIn('id', $alreadyMatchedKk))
                        ->where('kategori_beban', 'setor_bank')
                        ->where(fn ($q) => $q->where('keterangan', 'like', "%{$rek->rekening_bank}%")->orWhere('nama_perkiraan', 'like', "%{$rek->rekening_bank}%"))
                        ->whereBetween('tanggal_keluar', [$start, $end])
                        ->where(function ($q) use ($nominal) {
                            $q->where('nominal_keluar', $nominal)->orWhere('jumlah_keluar', $nominal);
                        })
                        ->first();

                    if ($kkSetor) {
                        $rek->update([
                            'status_match'  => 'matched',
                            'matched_model' => 'KasKeluar',
                            'matched_id'    => $kkSetor->id,
                        ]);
                        $alreadyMatchedKk[] = $kkSetor->id;
                        $matchedCount++;
                    }
                }
            } else {
                $bankKeyword = $rek->rekening_bank;
                $kk = KasKeluar::where(fn ($q) => $q->where('status_void', false)->orWhereNull('status_void'))
                    ->when(!empty($alreadyMatchedKk), fn ($q) => $q->whereNotIn('id', $alreadyMatchedKk))
                    ->where('metode_bayar', 'transfer')
                    ->where(fn ($q) => $q->whereNull('kategori_beban')->orWhere('kategori_beban', '!=', 'setor_bank'))
                    ->where(fn ($q) => $q->where('keterangan', 'like', "%{$bankKeyword}%")->orWhere('nama_perkiraan', 'like', "%{$bankKeyword}%"))
                    ->whereBetween('tanggal_keluar', [$start, $end])
                    ->where(function ($q) use ($nominal) {
                        $q->where('nominal_keluar', $nominal)->orWhere('jumlah_keluar', $nominal);
                    })
                    ->first();

                if ($kk) {
                    $rek->update([
                        'status_match'  => 'matched',
                        'matched_model' => 'KasKeluar',
                        'matched_id'    => $kk->id,
                    ]);
                    $alreadyMatchedKk[] = $kk->id;
                    $matchedCount++;
                } elseif (class_exists(\App\Models\VendorPembayaran::class)) {
                    $kodeBankTarget = $rek->kode_perkiraan_bank
                        ?: $this->accountingService->resolveBankAccountByText($rek->rekening_bank, 'bank_bca')['kode'];

                    $vp = \App\Models\VendorPembayaran::query()
                        ->when(!empty($alreadyMatchedVp), fn ($q) => $q->whereNotIn('id', $alreadyMatchedVp))
                        ->where('kode_perkiraan_kas_bank', $kodeBankTarget)
                        ->whereBetween('tanggal_bayar', [$start, $end])
                        ->where('nominal_bayar', $nominal)
                        ->first();
                    if ($vp) {
                        $rek->update([
                            'status_match'  => 'matched',
                            'matched_model' => 'VendorPembayaran',
                            'matched_id'    => $vp->id,
                        ]);
                        $alreadyMatchedVp[] = $vp->id;
                        $matchedCount++;
                        continue;
                    }
                }

                // Cocokkan juga dengan KI-09 (Penarikan Cek/Tunai dari Bank ke Kas) pada KasMasuk
                $kmTarikBank = $this->accountingService->kasMasukAktif()
                    ->when(!empty($alreadyMatchedKm), fn ($q) => $q->whereNotIn('id', $alreadyMatchedKm))
                    ->where('kode_bagian', '09')
                    ->where(fn ($q) => $q->whereNull('metode_bayar')->orWhere('metode_bayar', '!=', 'transfer'))
                    ->where(function ($q) use ($bankKeyword) {
                        $q->where('bank_tujuan', 'like', "%{$bankKeyword}%")
                          ->orWhere('keterangan', 'like', "%{$bankKeyword}%");
                    })
                    ->whereBetween('tanggal_terima', [$start, $end])
                    ->where(function ($q) use ($nominal) {
                        $q->where('jumlah_dibayar', $nominal)->orWhere('jumlah_diterima', $nominal);
                    })
                    ->first();

                if ($kmTarikBank) {
                    $rek->update([
                        'status_match'  => 'matched',
                        'matched_model' => 'KasMasuk',
                        'matched_id'    => $kmTarikBank->id,
                    ]);
                    $alreadyMatchedKm[] = $kmTarikBank->id;
                    $matchedCount++;
                }
            }
        }

        return redirect()->back()->with('success', "Auto-matching rekonsiliasi selesai: {$matchedCount} transaksi rekening koran cocok dengan catatan sistem.");
    }

    public function adjustRekonBank(Request $request, int $id)
    {
        $rek = RekonsiliasiBank::findOrFail($id);
        if ($rek->status_match !== 'unmatched') {
            return redirect()->back()->with('error', 'Baris rekening koran ini sudah berstatus Matched / Adjusted.');
        }

        $tgl = $rek->tanggal_transaksi->toDateString();
        $periodeKey = Carbon::parse($tgl)->format('Y-m');
        if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->with('error', "Periode {$periodeKey} sudah terkunci.");
        }

        $nominal = (float) $rek->nominal;
        $akunBank = $this->accountingService->resolveBankAccountByText(
            $rek->kode_perkiraan_bank ?: $rek->rekening_bank,
            'bank_bca'
        );

        DB::transaction(function () use ($rek, $tgl, $nominal, $akunBank) {
            $isCreditBank = $rek->tipe_mutasi === 'kredit_masuk'; // Bunga / Jasa Giro masuk bank
            $refRekon = "REKON-{$rek->rekening_bank}-{$rek->id}";

            if ($isCreditBank) {
                $akunBunga = $this->accountingService->getMappedAccount('pendapatan_bunga_bank');
                $lines = [
                    [
                        'kode_perkiraan' => $akunBank['kode'],
                        'nama_perkiraan' => $akunBank['nama'],
                        'nomor_bukti'    => $refRekon,
                        'debet'          => $nominal,
                        'kredit'         => 0,
                    ],
                    [
                        'kode_perkiraan' => $akunBunga['kode'],
                        'nama_perkiraan' => $akunBunga['nama'],
                        'nomor_bukti'    => $refRekon,
                        'debet'          => 0,
                        'kredit'         => $nominal,
                    ],
                ];
            } else {
                $akunAdmin = $this->accountingService->getMappedAccount('beban_admin_bank');
                $lines = [
                    [
                        'kode_perkiraan' => $akunAdmin['kode'],
                        'nama_perkiraan' => $akunAdmin['nama'],
                        'nomor_bukti'    => $refRekon,
                        'debet'          => $nominal,
                        'kredit'         => 0,
                    ],
                    [
                        'kode_perkiraan' => $akunBank['kode'],
                        'nama_perkiraan' => $akunBank['nama'],
                        'nomor_bukti'    => $refRekon,
                        'debet'          => 0,
                        'kredit'         => $nominal,
                    ],
                ];
            }

            $jurnal = $this->accountingService->postJurnalUmum([
                'tanggal'     => $tgl,
                'tipe'        => 'auto',
                'sumber'      => 'akrual',
                'referensi'   => $refRekon,
                'keterangan'  => "Penyesuaian Rekonsiliasi {$rek->rekening_bank}: {$rek->uraian_bank}",
                'status'      => 'posted',
                'user_id'     => auth()->id() ?? 1,
                'approved_by' => auth()->id() ?? 1,
                'approved_at' => now(),
            ], $lines, true);

            $rek->update([
                'status_match'   => 'adjusted',
                'jurnal_umum_id' => $jurnal->id,
            ]);

            AuditLogAkuntansi::catat('REKON_ADJUST', 'BANK', "Jurnal penyesuaian rekonsiliasi bank {$jurnal->no_jurnal}: {$rek->uraian_bank} (Rp " . number_format($nominal, 0, ',', '.') . ")");
        });

        return redirect()->back()->with('success', 'Selisih rekening koran berhasil dijurnal ke GL (Jasa Giro / Biaya Admin Bank).');
    }

    public function destroyRekonBank(int $id)
    {
        $rek = RekonsiliasiBank::findOrFail($id);
        $periodeKey = $rek->periode ?: ($rek->tanggal_transaksi ? Carbon::parse($rek->tanggal_transaksi)->format('Y-m') : null);
        if ($periodeKey && PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
            return redirect()->back()->with('error', "Periode {$periodeKey} sudah terkunci.");
        }
        if ($rek->status_match === 'adjusted') {
            return redirect()->back()->with('error', 'Baris yang sudah dijurnal tidak boleh dihapus; gunakan Jurnal Pembalik.');
        }
        $rek->delete();
        return redirect()->back()->with('success', 'Baris mutasi rekening koran berhasil dihapus.');
    }

    public function bebanAkrual(Request $request)
    {
        $bulanPilihan = $request->input('bulan', Carbon::now()->format('Y-m'));
        $q = trim((string) $request->input('q', ''));
        $daftarAkun = AkunPerkiraan::aktif()->detailPostable()->orderBy('kode_perkiraan')->get();

        $query = JurnalUmum::with('details')
            ->whereIn('sumber', ['akrual', 'manual'])
            ->where('tanggal', 'like', "{$bulanPilihan}%");

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('no_jurnal', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%")
                    ->orWhere('referensi', 'like', "%{$q}%");
            });
        }

        $jurnalAkrual = $query->latest('tanggal')->get();

        $activeAkrual = $jurnalAkrual->where('status', '!=', 'void')->whereNull('reversed_by_jurnal_id');
        $stats = [
            'total_jurnal'  => $activeAkrual->count(),
            'total_nominal' => (float) $activeAkrual->sum('total_debet'),
        ];

        return view('pages.accounting.beban.akrual', compact('bulanPilihan', 'daftarAkun', 'jurnalAkrual', 'q', 'stats'));
    }

    public function bebanAsetTetap(Request $request)
    {
        $bulanPilihan = $request->input('bulan', Carbon::now()->format('Y-m'));
        $daftarAset = $this->accountingService->getDaftarAsetTetap();
        $endDate = Carbon::parse($bulanPilihan . '-01')->endOfMonth()->toDateString();

        $q = trim((string) $request->input('q', ''));
        $kategori = $request->input('kategori', 'all');

        $filteredAset = $daftarAset;
        if ($q !== '') {
            $filteredAset = array_filter($filteredAset, function ($item) use ($q) {
                return str_contains(strtolower($item['kode'] ?? ''), strtolower($q))
                    || str_contains(strtolower($item['nama'] ?? ''), strtolower($q));
            });
        }
        if ($kategori !== 'all') {
            $filteredAset = array_filter($filteredAset, fn ($item) => ($item['kategori'] ?? '') === $kategori);
        }
        $daftarAsetFiltered = array_values($filteredAset);

        $totalHargaBeli = array_sum(array_column($daftarAsetFiltered, 'harga_beli'));
        $totalSusutBulanan = array_sum(array_column($daftarAsetFiltered, 'susut_bulanan'));
        $akumulasiSusut = $this->accountingService->hitungAkumulasiSusutHingga($daftarAsetFiltered, $endDate);
        $totalNilaiBuku = max(0, $totalHargaBeli - $akumulasiSusut);

        $sudahSusutBulanIni = JurnalUmum::where('referensi', "SUSUT-{$bulanPilihan}")
            ->whereNull('reversed_by_jurnal_id')
            ->exists();
        $daftarKategori = array_unique(array_column($daftarAset, 'kategori'));

        return view('pages.accounting.beban.aset_tetap', [
            'bulanPilihan'       => $bulanPilihan,
            'daftarAset'         => $daftarAsetFiltered,
            'totalHargaBeli'     => $totalHargaBeli,
            'totalSusutBulanan'  => $totalSusutBulanan,
            'akumulasiSusut'     => $akumulasiSusut,
            'totalNilaiBuku'     => $totalNilaiBuku,
            'sudahSusutBulanIni' => $sudahSusutBulanIni,
            'daftarKategori'     => $daftarKategori,
            'q'                  => $q,
            'kategoriPilihan'    => $kategori,
        ]);
    }

    public function storeAsetTetap(Request $request)
    {
        $request->validate([
            'nama'               => 'required|string|max:120',
            'kategori'           => 'required|string|max:60',
            'tgl_perolehan'      => 'required|date',
            'harga_beli'         => 'required|numeric|min:1000',
            'tarif_susut'        => 'required|numeric|min:1|max:100',
            'posting_perolehan'  => 'nullable|boolean',
            'sumber_pembayaran'  => 'nullable|string|max:100',
        ]);

        $assets = $this->accountingService->getDaftarAsetTetap(true);
        $nextNum = count($assets) + 1;
        $existingCodes = array_column($assets, 'kode');
        do {
            $kode = 'AST-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            $nextNum++;
        } while (in_array($kode, $existingCodes, true));

        $harga = (float) $request->harga_beli;
        $tarif = (float) $request->tarif_susut;
        $susutTahunan = round($harga * ($tarif / 100));
        $susutBulanan = round($susutTahunan / 12);
        $akunAset = $this->accountingService->getMappedAccount('aset_tetap_default');

        if ($request->boolean('posting_perolehan')) {
            $periodeKey = Carbon::parse($request->tgl_perolehan)->format('Y-m');
            if (PeriodeAkuntansi::isPeriodeLocked($periodeKey)) {
                return redirect()->back()->withInput()->with('error', "Periode {$periodeKey} sudah ditutup (terkunci). Tidak dapat memposting jurnal perolehan aset.");
            }
        }

        DB::transaction(function () use ($request, $kode, $harga, $tarif, $susutTahunan, $susutBulanan, $akunAset, &$assets) {
            $jurnalId = null;

            if ($request->boolean('posting_perolehan')) {
                $tgl = $request->tgl_perolehan;
                $sumberKey = (string) $request->input('sumber_pembayaran', 'bank_bca');
                $akunKredit = in_array($sumberKey, ['kas_operasional', 'utang_usaha_ap', 'bank_bca', 'bank_bjb'], true)
                    ? $this->accountingService->getMappedAccount($sumberKey)
                    : $this->accountingService->resolveBankAccountByText($sumberKey, 'bank_bca');

                $jurnal = $this->accountingService->postJurnalUmum([
                    'tanggal'     => $tgl,
                    'tipe'        => 'auto',
                    'sumber'      => 'manual',
                    'referensi'   => $kode,
                    'keterangan'  => "Perolehan Aset Tetap {$kode}: {$request->nama}",
                    'status'      => 'posted',
                    'user_id'     => auth()->id() ?? 1,
                    'approved_by' => auth()->id() ?? 1,
                    'approved_at' => now(),
                ], [
                    [
                        'kode_perkiraan' => $akunAset['kode'],
                        'nama_perkiraan' => $akunAset['nama'],
                        'debet'          => $harga,
                        'kredit'         => 0,
                    ],
                    [
                        'kode_perkiraan' => $akunKredit['kode'],
                        'nama_perkiraan' => $akunKredit['nama'],
                        'debet'          => 0,
                        'kredit'         => $harga,
                    ],
                ], true);
                $jurnalId = $jurnal->id;

                if ($sumberKey === 'utang_usaha_ap' && class_exists(VendorTagihan::class)) {
                    VendorTagihan::create([
                        'no_tagihan'           => VendorTagihan::generateNoTagihan($tgl),
                        'nama_vendor'          => 'Supplier Aset: ' . trim((string) $request->nama),
                        'kategori_beban'       => 'Perolehan Aset Tetap',
                        'tanggal_tagihan'      => $tgl,
                        'jatuh_tempo'          => Carbon::parse($tgl)->addDays(30)->toDateString(),
                        'kode_perkiraan_beban' => $akunAset['kode'],
                        'kode_perkiraan_utang' => $akunKredit['kode'],
                        'dpp'                  => $harga,
                        'ppn'                  => 0,
                        'pph23'                => 0,
                        'total_tagihan'        => $harga,
                        'total_terbayar'       => 0,
                        'sisa_utang'           => $harga,
                        'status'               => 'tercatat',
                        'keterangan'           => "Kewajiban perolehan aset tetap {$kode}",
                        'jurnal_akui_id'       => $jurnalId,
                        'user_id'              => auth()->id() ?? 1,
                    ]);
                }
            }

            if (Schema::hasTable('aset_tetaps')) {
                $this->accountingService->ensureAsetTetapSeeded();
                AsetTetap::create([
                    'kode'                => $kode,
                    'nama'                => trim($request->nama),
                    'kategori'            => trim($request->kategori),
                    'tgl_perolehan'       => $request->tgl_perolehan,
                    'harga_beli'          => $harga,
                    'tarif_susut'         => $tarif,
                    'susut_tahunan'       => $susutTahunan,
                    'susut_bulanan'       => $susutBulanan,
                    'kode_perkiraan_aset' => $akunAset['kode'],
                    'status'              => 'aktif',
                    'jurnal_perolehan_id' => $jurnalId,
                ]);
            } else {
                $assets[] = [
                    'kode'          => $kode,
                    'nama'          => trim($request->nama),
                    'kategori'      => trim($request->kategori),
                    'tgl_perolehan' => $request->tgl_perolehan,
                    'harga_beli'    => $harga,
                    'tarif_susut'   => $tarif,
                    'susut_tahunan' => $susutTahunan,
                    'susut_bulanan' => $susutBulanan,
                ];
                $this->accountingService->saveDaftarAsetTetap($assets);
            }

            AuditLogAkuntansi::catat('TAMBAH_ASET', 'ASET_TETAP', "Registrasi aset {$kode} ({$request->nama}) senilai Rp " . number_format($harga, 0, ',', '.'));
        });

        return redirect()->back()->with('success', "Aset Tetap {$kode} berhasil ditambahkan ke register.");
    }

    public function destroyAsetTetap(Request $request, string $kode)
    {
        $request->validate([
            'tgl_disposal'      => 'nullable|date',
            'nilai_disposal'    => 'nullable|numeric|min:0',
            'rekening_disposal' => 'nullable|in:bank_bca,bank_bjb,kas_operasional',
        ]);

        $tglDisposal = $request->input('tgl_disposal') ?: Carbon::today()->toDateString();
        $nilaiDisposal = (float) $request->input('nilai_disposal', 0);
        $periodeDisposal = Carbon::parse($tglDisposal)->format('Y-m');

        if (Schema::hasTable('aset_tetaps')) {
            $aset = AsetTetap::where('kode', $kode)->where('status', 'aktif')->first();
            if (!$aset) {
                return redirect()->back()->with('error', "Aset aktif dengan kode {$kode} tidak ditemukan.");
            }

            if (PeriodeAkuntansi::isPeriodeLocked($periodeDisposal)) {
                return redirect()->back()->with('error', "Periode {$periodeDisposal} sudah ditutup (terkunci). Penghapusan / pelepasan aset ditolak.");
            }

            DB::transaction(function () use ($aset, $request, $tglDisposal, $nilaiDisposal, $kode) {
                $hargaBeli = (float) $aset->harga_beli;
                $hasDepreciationPosted = JurnalUmum::where('sumber', 'penyusutan')
                    ->where('status', 'posted')
                    ->whereNull('reversed_by_jurnal_id')
                    ->exists();
                $akumSusut = ($aset->jurnal_perolehan_id !== null || $hasDepreciationPosted)
                    ? $this->accountingService->hitungAkumulasiSusutHingga([[
                        'status'        => 'aktif',
                        'tgl_perolehan' => $aset->tgl_perolehan?->format('Y-m-d') ?? $tglDisposal,
                        'harga_beli'    => $hargaBeli,
                        'susut_bulanan' => (float) $aset->susut_bulanan,
                    ]], $tglDisposal)
                    : 0.0;
                $akumSusut = min($hargaBeli, max(0.0, round($akumSusut, 2)));
                $nilaiBuku = round($hargaBeli - $akumSusut, 2);

                $jurnalDisposalId = null;
                if ($aset->jurnal_perolehan_id !== null || $akumSusut > 0 || $nilaiDisposal > 0) {
                    $akunAset = [
                        'kode' => $aset->kode_perkiraan_aset ?: $this->accountingService->getMappedAccount('aset_tetap_default')['kode'],
                        'nama' => $this->accountingService->getMappedAccount('aset_tetap_default')['nama'],
                    ];
                    $akunAkum = $this->accountingService->getMappedAccount('akumulasi_penyusutan');
                    $akunLabaRugi = $this->accountingService->getMappedAccount('laba_rugi_disposal_aset');
                    $lines = [];

                    if ($nilaiDisposal > 0) {
                        $rekKey = $request->input('rekening_disposal', 'bank_bca');
                        $akunKasBank = $this->accountingService->getMappedAccount($rekKey);
                        $lines[] = [
                            'kode_perkiraan' => $akunKasBank['kode'],
                            'nama_perkiraan' => $akunKasBank['nama'],
                            'debet'          => $nilaiDisposal,
                            'kredit'         => 0,
                        ];
                    }

                    if ($akumSusut > 0) {
                        $lines[] = [
                            'kode_perkiraan' => $akunAkum['kode'],
                            'nama_perkiraan' => $akunAkum['nama'],
                            'debet'          => $akumSusut,
                            'kredit'         => 0,
                        ];
                    }

                    $selisih = round($nilaiDisposal - $nilaiBuku, 2);
                    if ($selisih < 0) {
                        $lines[] = [
                            'kode_perkiraan' => $akunLabaRugi['kode'],
                            'nama_perkiraan' => $akunLabaRugi['nama'] . ' (Rugi Pelepasan)',
                            'debet'          => abs($selisih),
                            'kredit'         => 0,
                        ];
                    } elseif ($selisih > 0) {
                        $lines[] = [
                            'kode_perkiraan' => $akunLabaRugi['kode'],
                            'nama_perkiraan' => $akunLabaRugi['nama'] . ' (Laba Pelepasan)',
                            'debet'          => 0,
                            'kredit'         => $selisih,
                        ];
                    }

                    $lines[] = [
                        'kode_perkiraan' => $akunAset['kode'],
                        'nama_perkiraan' => $akunAset['nama'],
                        'debet'          => 0,
                        'kredit'         => $hargaBeli,
                    ];

                    $jurnal = $this->accountingService->postJurnalUmum([
                        'tanggal'     => $tglDisposal,
                        'tipe'        => 'auto',
                        'sumber'      => 'manual',
                        'referensi'   => "DISP-{$kode}",
                        'keterangan'  => "Penghentian / Pelepasan Aset Tetap {$kode} ({$aset->nama})",
                        'status'      => 'posted',
                        'user_id'     => auth()->id() ?? 1,
                        'approved_by' => auth()->id() ?? 1,
                        'approved_at' => now(),
                    ], $lines, true);
                    $jurnalDisposalId = $jurnal->id;
                }

                $aset->update([
                    'status'             => 'disposed',
                    'tgl_disposal'       => $tglDisposal,
                    'nilai_disposal'     => $nilaiDisposal,
                    'jurnal_disposal_id' => $jurnalDisposalId,
                ]);
            });
        } else {
            $assets = $this->accountingService->getDaftarAsetTetap();
            $filtered = array_values(array_filter($assets, fn ($a) => ($a['kode'] ?? '') !== $kode));
            if (count($filtered) === count($assets)) {
                return redirect()->back()->with('error', "Aset dengan kode {$kode} tidak ditemukan.");
            }
            $this->accountingService->saveDaftarAsetTetap($filtered);
        }

        AuditLogAkuntansi::catat('DISPOSAL_ASET', 'ASET_TETAP', "Penghentian / penghapusan aset {$kode} (Tgl: {$tglDisposal}, Nilai Jual: Rp " . number_format($nilaiDisposal, 0, ',', '.') . ").");

        return redirect()->back()->with('success', "Aset {$kode} berhasil dihentikan/dilepas dari register aktif sesuai PSAK 16.");
    }

    public function postingPenyusutanAset(Request $request)
    {
        $request->validate(['bulan' => 'required|date_format:Y-m']);
        $bulan = $request->input('bulan');

        if (PeriodeAkuntansi::isPeriodeLocked($bulan)) {
            return redirect()->back()->with('error', "Periode {$bulan} sudah ditutup (terkunci). Posting penyusutan ditolak.");
        }

        $ref = "SUSUT-{$bulan}";
        if (JurnalUmum::where('referensi', $ref)->whereNull('reversed_by_jurnal_id')->exists()) {
            return redirect()->back()->with('error', "Penyusutan periode {$bulan} sudah diposting sebelumnya.");
        }

        $endOfMonth = Carbon::parse($bulan . '-01')->endOfMonth()->toDateString();
        $prevMonthEnd = Carbon::parse($bulan . '-01')->subMonth()->endOfMonth()->toDateString();
        $assets = $this->accountingService->getDaftarAsetTetap();
        $nominal = 0.0;
        foreach ($assets as $asset) {
            if (($asset['status'] ?? 'aktif') !== 'aktif') {
                continue;
            }
            $tglPerolehan = $asset['tgl_perolehan'] ?? null;
            if ($tglPerolehan && Carbon::parse($tglPerolehan)->toDateString() > $endOfMonth) {
                continue;
            }
            $hargaBeli = (float) ($asset['harga_beli'] ?? 0);
            $susutBulanan = (float) ($asset['susut_bulanan'] ?? 0);
            $akumPrev = $this->accountingService->hitungAkumulasiSusutHingga([$asset], $prevMonthEnd);
            $sisaSusut = max(0.0, $hargaBeli - $akumPrev);
            $nominal += min($susutBulanan, $sisaSusut);
        }
        $nominal = round($nominal, 2);
        if ($nominal <= 0) {
            return redirect()->back()->with('error', 'Nominal penyusutan bernilai Rp 0 (seluruh aset telah habis disusutkan atau belum diperoleh pada periode ini).');
        }

        $tglPosting = Carbon::parse($bulan . '-01')->endOfMonth()->toDateString();
        $akunBebanSusut = $this->accountingService->getMappedAccount('beban_penyusutan');
        $akunAkumSusut = $this->accountingService->getMappedAccount('akumulasi_penyusutan');

        $noJurnal = DB::transaction(function () use ($tglPosting, $ref, $bulan, $nominal, $akunBebanSusut, $akunAkumSusut) {
            $jurnal = $this->accountingService->postJurnalUmum([
                'tanggal'     => $tglPosting,
                'tipe'        => 'auto',
                'sumber'      => 'penyusutan',
                'referensi'   => $ref,
                'keterangan'  => "Beban Penyusutan Aset Tetap Periode {$bulan}",
                'status'      => 'posted',
                'user_id'     => auth()->id() ?? 1,
                'approved_by' => auth()->id() ?? 1,
                'approved_at' => now(),
            ], [
                [
                    'kode_perkiraan' => $akunBebanSusut['kode'],
                    'nama_perkiraan' => $akunBebanSusut['nama'],
                    'debet'          => $nominal,
                    'kredit'         => 0,
                ],
                [
                    'kode_perkiraan' => $akunAkumSusut['kode'],
                    'nama_perkiraan' => $akunAkumSusut['nama'],
                    'debet'          => 0,
                    'kredit'         => $nominal,
                ],
            ], true);

            AuditLogAkuntansi::catat(
                'POST_PENYUSUTAN',
                'GL',
                "Posting penyusutan bulanan {$bulan} sebesar Rp " . number_format($nominal, 0, ',', '.') . " (Jurnal: {$jurnal->no_jurnal})"
            );

            return $jurnal->no_jurnal;
        });

        return redirect()->back()->with('success', "Penyusutan Aset Tetap periode {$bulan} berhasil diposting ke GL ({$noJurnal}).");
    }

    public function bebanAnggaran(Request $request)
    {
        $bulanPilihan = $request->input('bulan', Carbon::now()->format('Y-m'));
        $q = trim((string) $request->input('q', ''));
        $divisi = $request->input('divisi', 'all');
        $status = $request->input('status', 'all');

        $query = PengajuanAnggaran::with('creator')
            ->where('tanggal_pengajuan', 'like', "{$bulanPilihan}%");

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('no_pengajuan', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%")
                    ->orWhere('divisi', 'like', "%{$q}%")
                    ->orWhereHas('creator', fn ($u) => $u->where('name', 'like', "%{$q}%"));
            });
        }

        if ($divisi !== 'all') {
            $query->where('divisi', $divisi);
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $daftarAnggaran = $query->latest('id')->get();

        $totalPagu = (float) $daftarAnggaran
            ->where('status', '!=', 'rejected')
            ->sum(function ($item) {
                $acc = (float) ($item->nominal_disetujui ?? 0);
                return $acc > 0 ? $acc : (float) ($item->nominal_diajukan ?? 0);
            });

        $kodeBagianFilter = match ($divisi) {
            'iklan'          => '01',
            'sirkulasi'      => '02',
            'sekum'          => '03',
            'akuntansi'      => '04',
            'keuangan'       => '05',
            'redaksi'        => '06',
            'pimpinan'       => '07',
            'teknik_redaksi' => '08',
            'online'         => '21',
            default          => null,
        };

        $totalPlafonRab = 0.0;
        $totalRealisasiGl = 0.0;
        $rekapBidangBudget = [];
        $glData = $this->accountingService->getGlExpenseActualByBidangAndCoa($bulanPilihan);
        $anggaranService = app(\App\Services\AnggaranPengajuanService::class);
        $master21 = BuktiPengeluaran::getMaster21Bidang();

        foreach ($master21 as $kode => $info) {
            if ($kodeBagianFilter !== null && $kodeBagianFilter !== $kode) {
                continue;
            }
            $summary = $anggaranService->computeBidangBudgetSummary($kode, $bulanPilihan);
            $plafonBid = (float) ($summary['plafon'] ?? 0);
            $bpKomitmen = (float) ($summary['realisasi'] ?? 0);
            $glAktual = (float) ($glData['by_bidang'][$kode] ?? 0);
            $totalPlafonRab += $plafonBid;
            $totalRealisasiGl += $glAktual;

            if ($plafonBid > 0 || $bpKomitmen > 0 || $glAktual > 0) {
                $serapanPct = $plafonBid > 0 ? round(($glAktual / $plafonBid) * 100, 1) : ($glAktual > 0 ? 100.0 : 0.0);
                $rekapBidangBudget[] = (object) [
                    'kode'       => $kode,
                    'nama'       => $info['nama_lengkap'] ?? ($kode . ' - ' . ($info['nama'] ?? '')),
                    'plafon'     => $plafonBid,
                    'komitmen'   => $bpKomitmen,
                    'gl_aktual'  => $glAktual,
                    'selisih'    => $plafonBid - $glAktual,
                    'serapan'    => $serapanPct,
                ];
            }
        }

        $totalRealisasi = (float) $this->accountingService->kasKeluarBebanAktif()
            ->where('tanggal_keluar', 'like', "{$bulanPilihan}%")
            ->when($kodeBagianFilter !== null, fn ($qr) => $qr->where('kode_bagian', $kodeBagianFilter))
            ->sum('nominal_keluar');
        $paguPembanding = $totalPlafonRab > 0 ? $totalPlafonRab : $totalPagu;
        $basisRealisasi = $totalRealisasiGl > 0 ? $totalRealisasiGl : $totalRealisasi;
        $sisaAnggaran = max(0, $paguPembanding - $basisRealisasi);

        return view('pages.accounting.beban.anggaran', compact(
            'bulanPilihan',
            'daftarAnggaran',
            'totalPagu',
            'totalPlafonRab',
            'totalRealisasi',
            'totalRealisasiGl',
            'sisaAnggaran',
            'rekapBidangBudget',
            'q',
            'divisi',
            'status'
        ));
    }
}
