<?php

namespace App\Http\Controllers;

use App\Http\Requests\Kasir\StorePenerimaanSirkulasiRequest;
use App\Models\Agen;
use App\Models\AuditLogAkuntansi;
use App\Models\BuktiPengeluaran;
use App\Models\Faktur;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\KasTransaksi;
use App\Models\Kasbon;
use App\Models\MemoUnlock;
use App\Models\PembayaranFaktur;
use App\Models\PengajuanAnggaran;
use App\Models\PenugasanInkaso;
use App\Models\PeriodeAkuntansi;
use App\Models\SetoranInkasoLapangan;
use App\Models\ShiftKasir;
use App\Models\SirkulasiFakturBulanan;
use App\Models\TransaksiKoran;
use App\Models\TransaksiOnline;
use App\Models\TransaksiPriangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class KasirController extends Controller
{
    /**
     * Generator Kalimat Terbilang Rupiah Resmi (Sistem KAS)
     * Contoh: 2500000 -> "Dua Juta Lima Ratus Ribu Rupiah"
     */
    public static function terbilang(float|int $angka): string
    {
        $bilang = function ($n) use (&$bilang) {
            $n = abs((float) $n);
            $baca = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
            if ($n < 12) {
                return ' ' . $baca[(int) $n];
            } elseif ($n < 20) {
                return $bilang($n - 10) . ' Belas';
            } elseif ($n < 100) {
                return $bilang((int) ($n / 10)) . ' Puluh' . $bilang($n % 10);
            } elseif ($n < 200) {
                return ' Seratus' . $bilang($n - 100);
            } elseif ($n < 1000) {
                return $bilang((int) ($n / 100)) . ' Ratus' . $bilang($n % 100);
            } elseif ($n < 2000) {
                return ' Seribu' . $bilang($n - 1000);
            } elseif ($n < 1000000) {
                return $bilang((int) ($n / 1000)) . ' Ribu' . $bilang(fmod($n, 1000));
            } elseif ($n < 1000000000) {
                return $bilang((int) ($n / 1000000)) . ' Juta' . $bilang(fmod($n, 1000000));
            } elseif ($n < 1000000000000) {
                return $bilang((int) ($n / 1000000000)) . ' Miliar' . $bilang(fmod($n, 1000000000));
            } else {
                return $bilang((int) ($n / 1000000000000)) . ' Triliun' . $bilang(fmod($n, 1000000000000));
            }
        };

        $teks = trim(preg_replace('/\s+/', ' ', $bilang($angka)));
        return $teks ? $teks . ' Rupiah' : 'Nol Rupiah';
    }

    /**
     * Label unit pelaksana (Divisi Kasir / Manager Keuangan) sesuai user yang sedang login.
     */
    private function currentUnitLabel(): string
    {
        return Auth::user()?->kasirReportUnitLabel() ?? 'Divisi Kasir';
    }

    /**
     * Resolusi parameter filter periode seragam (hari / bulan / tahun) untuk modul laporan kasir.
     */
    private function resolvePeriodFilter(Request $request, string $defaultTipe = 'bulan'): array
    {
        $periodeTipe = $request->input('periode_tipe');
        if (!in_array($periodeTipe, ['hari', 'bulan', 'tahun'], true)) {
            if ($request->filled('tanggal') && !$request->filled('bulan') && !$request->filled('tahun')) {
                $periodeTipe = 'hari';
            } elseif ($request->filled('bulan')) {
                $periodeTipe = 'bulan';
            } elseif ($request->filled('tahun')) {
                $periodeTipe = 'tahun';
            } else {
                $periodeTipe = $defaultTipe;
            }
        }

        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $bulan = max(1, min(12, (int) $request->input('bulan', Carbon::now()->month)));
        $tahun = max(2000, min(2100, (int) $request->input('tahun', Carbon::now()->year)));

        $labelPeriode = match ($periodeTipe) {
            'hari'  => 'Tanggal ' . Carbon::parse($tanggal)->translatedFormat('d F Y'),
            'tahun' => 'Tahun ' . $tahun,
            default => 'Bulan ' . Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y'),
        };

        return [
            'periode_tipe' => $periodeTipe,
            'tanggal'      => $tanggal,
            'bulan'        => $bulan,
            'tahun'        => $tahun,
            'label'        => $labelPeriode,
        ];
    }

    /**
     * Terapkan filter periode (hari / bulan / tahun) ke query Eloquent pada kolom tanggal tertentu.
     */
    private function applyPeriodDateFilter($query, string $column, array $period)
    {
        return match ($period['periode_tipe']) {
            'hari'  => $query->whereDate($column, $period['tanggal']),
            'tahun' => $query->whereYear($column, $period['tahun']),
            default => $query->whereMonth($column, $period['bulan'])->whereYear($column, $period['tahun']),
        };
    }

    /**
     * Ambil saldo awal & referensi shift berdasarkan periode terpilih (hari / bulan / tahun).
     */
    private function resolveShiftForPeriod(array $period, ShiftKasir $activeShift): array
    {
        $todayStr = Carbon::today()->toDateString();

        if ($period['periode_tipe'] === 'hari') {
            $tanggal = $period['tanggal'];
            $shift = ShiftKasir::whereDate('tanggal_shift', $tanggal)
                ->orWhereDate('tgl_shift', $tanggal)
                ->latest('id')
                ->first();

            $saldoAwal = $shift
                ? (float) $shift->saldo_awal_fisik
                : ($tanggal === $todayStr ? (float) $activeShift->saldo_awal_fisik : 0.0);

            return ['saldo_awal' => $saldoAwal, 'shift' => $shift];
        }

        if ($period['periode_tipe'] === 'bulan') {
            $bulan = $period['bulan'];
            $tahun = $period['tahun'];
            $matcher = function ($q) use ($bulan, $tahun) {
                $q->where(fn($s) => $s->whereMonth('tanggal_shift', $bulan)->whereYear('tanggal_shift', $tahun))
                  ->orWhere(fn($s) => $s->whereMonth('tgl_shift', $bulan)->whereYear('tgl_shift', $tahun));
            };
        } else {
            $tahun = $period['tahun'];
            $matcher = function ($q) use ($tahun) {
                $q->whereYear('tanggal_shift', $tahun)->orWhereYear('tgl_shift', $tahun);
            };
        }

        $firstShift = ShiftKasir::where($matcher)->orderBy('id', 'asc')->first();
        $lastShift = ShiftKasir::where($matcher)->latest('id')->first();

        return [
            'saldo_awal' => $firstShift ? (float) $firstShift->saldo_awal_fisik : 0.0,
            'shift'      => $lastShift,
        ];
    }

    /**
     * Helper: Mendapatkan atau menginisialisasi Shift Kasir yang aktif saat ini (DOS KAS.EXE).
     * Aturan Operasional:
     * 1. Jika ada shift yang sedang dibuka kembali atas persetujuan (ACC) resmi Accounting (status = open & reopen_status = approved), gunakan shift tersebut.
     * 2. Jika ada shift gantung hari sebelumnya yang belum ditutup, prioritaskan agar ditutup terlebih dahulu.
     * 3. Jika shift hari ini sedang terbuka (open/aktif), gunakan shift hari ini.
     * 4. Jika shift hari ini SUDAH DITUTUP (closed/ditutup), kembalikan shift closed tersebut (JANGAN membuat shift baru di hari yang sama sebelum ada ACC Accounting).
     * 5. Jika pergantian hari (misal besok tanggal 7) dan belum ada shift sama sekali untuk tanggal baru tersebut, otomatis buat shift baru berstatus 'open'.
     */
    private function getActiveShift(): ShiftKasir
    {
        $userId = Auth::id() ?? 1;
        $todayStr = Carbon::today()->toDateString();

        // 1. Prioritaskan shift yang sedang dibuka kembali secara sah atas persetujuan (ACC) Accounting
        $shift = ShiftKasir::whereIn('status', ['open', 'aktif'])
            ->where('reopen_status', 'approved')
            ->where(function ($q) use ($userId, $todayStr) {
                $q->where('kasir_id', $userId)
                  ->orWhereDate('tanggal_shift', $todayStr)
                  ->orWhereDate('tgl_shift', $todayStr);
            })
            ->latest('id')
            ->first();

        // 2. Prioritaskan shift gantung hari sebelumnya yang masih open/aktif (jika ada)
        if (!$shift) {
            $shift = ShiftKasir::where('kasir_id', $userId)
                ->whereIn('status', ['open', 'aktif'])
                ->where(function ($q) use ($todayStr) {
                    $q->whereDate('tanggal_shift', '<', $todayStr)
                      ->orWhereDate('tgl_shift', '<', $todayStr);
                })
                ->orderBy('id', 'asc')
                ->first();
        }

        // 3. Cari shift hari ini yang masih open/aktif
        if (!$shift) {
            $shift = ShiftKasir::whereIn('status', ['open', 'aktif'])
                ->where(function ($q) use ($todayStr) {
                    $q->whereDate('tanggal_shift', $todayStr)
                      ->orWhereDate('tgl_shift', $todayStr);
                })
                ->latest('id')
                ->first();
        }

        // 4. Jika kas hari ini SUDAH DITUTUP (closed/ditutup), kembalikan shift closed hari ini!
        //    Jangan membuat shift open baru di tanggal yang sama tanpa persetujuan (ACC) Accounting.
        if (!$shift) {
            $shift = ShiftKasir::whereIn('status', ['closed', 'ditutup'])
                ->where(function ($q) use ($todayStr) {
                    $q->whereDate('tanggal_shift', $todayStr)
                      ->orWhereDate('tgl_shift', $todayStr);
                })
                ->latest('id')
                ->first();
        }

        // 5. Saat pergantian ke hari berikutnya (belum ada record shift sama sekali untuk hari ini),
        //    otomatis buat dan buka shift baru untuk tanggal hari ini!
        if (!$shift) {
            $lastShift = ShiftKasir::whereIn('status', ['closed', 'ditutup'])
                ->latest('id')
                ->first();

            $saldoAwal = $lastShift ? (float) $lastShift->saldo_akhir_fisik : 1000000.00;

            $shift = ShiftKasir::create([
                'kasir_id'             => $userId,
                'tanggal_shift'        => Carbon::today(),
                'tgl_shift'            => Carbon::today(),
                'saldo_awal_fisik'     => $saldoAwal,
                'total_ki'             => 0,
                'total_ko'             => 0,
                'total_masuk'          => 0,
                'total_keluar'         => 0,
                'saldo_akhir_teoritis' => $saldoAwal,
                'saldo_akhir_fisik'    => $saldoAwal,
                'selisih'              => 0,
                'selisih_kas'          => 0,
                'status'               => 'open',
                'reopen_status'        => 'none',
                'reopen_requested'     => false,
            ]);
        }

        return $shift;
    }

    /**
     * Helper: Validasi sistem KAS.EXE jika shift hari sebelumnya belum ditutup
     * ATAU jika kas hari ini sudah ditutup (closed) dan belum mendapat ACC Re-open dari Accounting.
     */
    private function checkPreviousShiftClosed(): ?string
    {
        $userId = Auth::id() ?? 1;
        $todayStr = Carbon::today()->toDateString();

        // 1. Jika ada shift yang sedang dibuka kembali secara sah atas ACC Accounting, izinkan transaksi
        $reopened = ShiftKasir::whereIn('status', ['open', 'aktif'])
            ->where('reopen_status', 'approved')
            ->where(function ($q) use ($userId, $todayStr) {
                $q->where('kasir_id', $userId)
                  ->orWhereDate('tanggal_shift', $todayStr)
                  ->orWhereDate('tgl_shift', $todayStr);
            })
            ->latest('id')
            ->first();

        if ($reopened) {
            return null;
        }

        // 2. Cek shift gantung hari sebelumnya yang belum ditutup
        $unclosed = ShiftKasir::where('kasir_id', $userId)
            ->whereIn('status', ['open', 'aktif'])
            ->where(function ($q) {
                $q->whereNull('reopen_status')
                  ->orWhere('reopen_status', '!=', 'approved');
            })
            ->where(function ($q) use ($todayStr) {
                $q->whereDate('tanggal_shift', '<', $todayStr)
                  ->orWhereDate('tgl_shift', '<', $todayStr);
            })
            ->first();

        if ($unclosed) {
            $tgl = Carbon::parse($unclosed->tanggal_shift ?? $unclosed->tgl_shift)->format('d/m/Y');
            return "Peringatan Sistem KAS: Shift Kasir tanggal {$tgl} belum ditutup (Closing Shift)! Form transaksi terkunci. Harap lakukan Tutup Kas Harian hari sebelumnya terlebih dahulu.";
        }

        // 3. Cek apakah kas HARI INI sudah ditutup (Closed)
        $openToday = ShiftKasir::whereIn('status', ['open', 'aktif'])
            ->where(function ($q) use ($todayStr) {
                $q->whereDate('tanggal_shift', $todayStr)
                  ->orWhereDate('tgl_shift', $todayStr);
            })
            ->first();

        if (!$openToday) {
            $closedToday = ShiftKasir::whereIn('status', ['closed', 'ditutup'])
                ->where(function ($q) use ($todayStr) {
                    $q->whereDate('tanggal_shift', $todayStr)
                      ->orWhereDate('tgl_shift', $todayStr);
                })
                ->latest('id')
                ->first();

            if ($closedToday) {
                $tgl = Carbon::parse($closedToday->tanggal_shift ?? $closedToday->tgl_shift ?? $todayStr)->format('d/m/Y');
                return "Penguncian Kas Harian: Kas tanggal {$tgl} telah ditutup (Closed). Anda tidak dapat menginput transaksi lagi untuk tanggal {$tgl} kecuali meminta persetujuan (ACC) dari Accounting pada menu Buka Kembali Kas.";
            }
        }

        return null;
    }

    /**
     * Buka Shift Kasir (Inisialisasi / Update Modal Saldo Awal Fisik Laci)
     */
    public function bukaShift(Request $request)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        $request->validate([
            'saldo_awal_fisik' => 'required|numeric|min:0',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            if (in_array($shift->status, ['closed', 'ditutup'])) {
                $tgl = Carbon::parse($shift->tanggal_shift ?? $shift->tgl_shift ?? Carbon::today())->format('d/m/Y');
                return redirect()->route('kasir.utilitas.buka-kas')
                    ->with('error', "Kas Harian tanggal {$tgl} telah ditutup (Closed). Pembukaan kembali kas wajib melalui persetujuan (ACC) dari Accounting!");
            }

            $saldoAwal = (float) $request->input('saldo_awal_fisik');

            $shift->saldo_awal_fisik = $saldoAwal;
            $shift->saldo_akhir_teoritis = $saldoAwal + (float) $shift->total_ki - (float) $shift->total_ko;
            $shift->saldo_akhir_fisik = max(0, $shift->saldo_akhir_teoritis);
            $shift->status = 'open';
            $shift->save();

            return redirect()->back()->with('success', 'Shift Kasir berhasil dibuka dengan modal awal Rp ' . number_format($saldoAwal, 0, ',', '.'));
        });
    }

    /**
     * Overview / Dashboard Kasir
     * Perhitungan kartu metrik:
     * Estimasi Kas Fisik Laci = Saldo Awal + Total KI Tunai - Total KO Fisik - Kasbon Gantung Aktif
     */
    public function dashboard(Request $request)
    {
        $today = Carbon::today()->toDateString();
        $thisMonth = Carbon::now()->month;

        $bayarHariIni = (int) (
            KasMasuk::where('status_void', false)->whereDate('tgl_transaksi', $today)->sum('jumlah_dibayar')
        );

        $keluarHariIni = (int) (
            KasKeluar::where('status_void', false)->whereDate('tgl_transaksi', $today)->sum('nominal_keluar')
        );

        $txHariIni = (int) (
            KasMasuk::where('status_void', false)->whereDate('tgl_transaksi', $today)->count() +
            KasKeluar::where('status_void', false)->whereDate('tgl_transaksi', $today)->count()
        );

        $totalPenerimaanBulan = (int) (
            KasMasuk::where('status_void', false)->whereMonth('tgl_transaksi', $thisMonth)->sum('jumlah_dibayar')
        );

        // Kasbon gantung & status rekonsiliasi kas fisik
        $totalKasbonGantung = (float) (Kasbon::where('status', 'pending')->sum('nominal') ?? 0);
        $countKasbonGantung = (int) Kasbon::where('status', 'pending')->count();
        $countMenungguAcc = (int) Kasbon::where('status', 'menunggu_acc')->count();

        $activeShift = $this->getActiveShift();
        $saldoAwalShift = (float) ($activeShift->saldo_awal_fisik ?? 0);

        // Total KI Tunai (fisik uang masuk laci) & Total KO Fisik (fisik uang keluar laci)
        $totalKiTunaiShift = (float) (KasMasuk::where('shift_id', $activeShift->id)
            ->where('status_void', false)
            ->where('metode_bayar', 'tunai')
            ->sum('jumlah_diterima') ?? 0);

        $totalKoFisikShift = (float) (KasKeluar::where('shift_id', $activeShift->id)
            ->where('status_void', false)
            ->where('metode_bayar', 'kas_fisik')
            ->where('is_tax_offset', false)
            ->sum('nominal_keluar') ?? 0);

        $totalMasukShift = (float) (KasMasuk::where('shift_id', $activeShift->id)->where('status_void', false)->sum('jumlah_dibayar') ?? 0);
        $totalKeluarShift = (float) (KasKeluar::where('shift_id', $activeShift->id)->where('status_void', false)->sum('nominal_keluar') ?? 0);
        $saldoTeoritisShift = (float) ($saldoAwalShift + $totalMasukShift - $totalKeluarShift);
        $saldoFisikLaci = (float) max(0, $saldoAwalShift + $totalKiTunaiShift - $totalKoFisikShift);

        // Transaksi kas masuk terkini
        $recentKasir = KasMasuk::with('kasir')
            ->where('status_void', false)
            ->latest('id')
            ->take(6)
            ->get()
            ->map(function ($item) {
                return (object)[
                    'faktur'   => $item->no_bkm ?? $item->no_kuitansi ?? '-',
                    'media'    => ucfirst($item->tipe_transaksi ?? 'Tunai'),
                    'customer' => $item->nama_pembayar ?? $item->terima_dari ?? '-',
                    'bayar'    => (int) ($item->jumlah_dibayar ?? 0),
                    'sisa'     => (int) ($item->sisa_piutang ?? 0),
                    'tanggal'  => $item->tgl_transaksi ? $item->tgl_transaksi->toDateString() : Carbon::today()->toDateString(),
                ];
            });

        return view('pages.kasir.dashboard', compact(
            'bayarHariIni',
            'keluarHariIni',
            'txHariIni',
            'totalPenerimaanBulan',
            'recentKasir',
            'totalKasbonGantung',
            'countKasbonGantung',
            'countMenungguAcc',
            'saldoTeoritisShift',
            'saldoFisikLaci',
            'activeShift'
        ));
    }

    /**
     * Setoran Iklan (Penerimaan Pelunasan / DP Faktur Iklan)
     */
    public function penerimaanIklan(Request $request)
    {
        // 1. Parameter Request Filter (Mendukung pager bulan_periode seperti Sirkulasi & filter periode_tipe)
        $statusPiutang = $request->input('status_piutang', 'belum_lunas'); // belum_lunas, lunas, semua
        $periodeTipe   = $request->input('periode_tipe', 'semua');        // semua, hari, bulan, tahun
        $tanggalFilter = $request->input('tanggal', Carbon::today()->toDateString());
        $bulanFilter   = $request->input('bulan', date('m'));
        $tahunFilter   = $request->input('tahun', date('Y'));
        if ($request->filled('bulan_periode')) {
            try {
                $parsedPager = Carbon::parse($request->input('bulan_periode') . '-01');
                $periodeTipe = 'bulan';
                $bulanFilter = $parsedPager->format('m');
                $tahunFilter = $parsedPager->format('Y');
            } catch (\Exception $e) {
            }
        }
        try {
            $carbonBulan = Carbon::parse(sprintf('%04d-%02d-01', (int) $tahunFilter, (int) $bulanFilter));
        } catch (\Exception $e) {
            $carbonBulan = Carbon::now()->startOfMonth();
        }
        $bulanPilihan   = $carbonBulan->format('Y-m');
        $periodeLabel   = $periodeTipe === 'bulan' ? $carbonBulan->translatedFormat('F Y') : ($periodeTipe === 'tahun' ? 'Tahun ' . $tahunFilter : ($periodeTipe === 'hari' ? Carbon::parse($tanggalFilter)->translatedFormat('d M Y') : 'Semua Periode'));
        $prevMonth      = $carbonBulan->copy()->subMonth()->format('Y-m');
        $nextMonth      = $carbonBulan->copy()->addMonth()->format('Y-m');
        $saluranMedia   = $request->input('saluran_media', $request->input('media', 'semua'));
        $search         = $request->input('search');

        $fakturList = new Collection();
        $coveredFakturNos = [];
        $childFakturNos = [];
        $kodePiutangIklan = app(\App\Services\AccountingService::class)->getMappedAccount('piutang_iklan')['kode'];

        // Preload Faktur master kategori iklan yang sudah resmi diposting ke Jurnal Umum (JP_I)
        $fakturMasterAll = \App\Models\JurnalUmum::applyPostedGlFilter(
            Faktur::with(['customer', 'pembayaran.penerima'])
                ->where('kategori', 'iklan')
                ->where('is_pulled_akuntansi', true),
            'faktur.no_faktur',
            'JP_I'
        )->get();
        $fakturMasterMap = $fakturMasterAll->keyBy(fn ($f) => strtoupper(trim((string) $f->no_faktur)));

        $kasMasukIklanAll = KasMasuk::with('kasir')
            ->where(function ($q) {
                $q->where('tipe_transaksi', 'iklan')->orWhere('kode_bagian', '01');
            })
            ->where(function ($q) {
                $q->where('status_void', false)->orWhereNull('status_void');
            })
            ->orderByDesc('id')
            ->get();

        $kasMasukByFaktur = $kasMasukIklanAll
            ->filter(fn ($km) => !empty($km->no_faktur_ref))
            ->groupBy(fn ($km) => strtoupper(trim((string) $km->no_faktur_ref)));

        $totalBelumDitarikCount = $kasMasukIklanAll->filter(fn ($km) => !$km->is_pulled_accounting)->count();
        $totalBelumDitarikNominal = (float) $kasMasukIklanAll
            ->filter(fn ($km) => !$km->is_pulled_accounting)
            ->sum(fn ($km) => $km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima);
        $totalSudahDitarikCount = $kasMasukIklanAll->filter(fn ($km) => (bool) $km->is_pulled_accounting)->count();
        $totalSudahDitarikNominal = (float) $kasMasukIklanAll
            ->filter(fn ($km) => (bool) $km->is_pulled_accounting)
            ->sum(fn ($km) => $km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima);

        $buildHistory = static function (string $noFaktur, $fakturMaster, $kmGroup): array {
            $rows = [];
            foreach ($kmGroup as $km) {
                $rows[] = [
                    'tanggal'    => $km->tgl_transaksi ? Carbon::parse($km->tgl_transaksi)->format('d/m/Y') : ($km->tanggal_terima ? Carbon::parse($km->tanggal_terima)->format('d/m/Y') : '-'),
                    'no_bukti'   => $km->no_kuitansi ?? $km->no_bkm ?? '-',
                    'metode'     => strtoupper((string) ($km->metode_bayar ?? 'TUNAI')),
                    'nominal'    => (float) ($km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima),
                    'petugas'    => $km->penagih_inkaso ?: ($km->kasir->name ?? '-'),
                    'is_pulled'  => (bool) $km->is_pulled_accounting,
                ];
            }
            if ($fakturMaster && $fakturMaster->pembayaran->isNotEmpty() && empty($rows)) {
                foreach ($fakturMaster->pembayaran as $p) {
                    $rows[] = [
                        'tanggal'   => $p->tanggal_bayar ? Carbon::parse($p->tanggal_bayar)->format('d/m/Y') : '-',
                        'no_bukti'  => $p->no_kwitansi ?? '-',
                        'metode'    => strtoupper((string) ($p->metode_bayar ?? 'TUNAI')),
                        'nominal'   => (float) $p->nominal_bayar,
                        'petugas'   => $p->penerima->name ?? '-',
                        'is_pulled' => (bool) $fakturMaster->is_pulled_akuntansi,
                    ];
                }
            }
            return $rows;
        };

        // 1. Koran Cetak (hanya yang sudah resmi diposting ke Jurnal Umum JP_I)
        if (in_array($saluranMedia, ['semua', 'all', 'koran'])) {
            $koranQ = \App\Models\JurnalUmum::applyPostedGlFilter(
                TransaksiKoran::with('pelanggan')
                    ->where('status_order', '!=', 'Batal')
                    ->where('is_pulled_akuntansi', true),
                'transaksikoran.nofakturkoran',
                'JP_I'
            );

            // Filter Status Piutang
            if ($statusPiutang === 'belum_lunas') {
                $koranQ->where('piutang_transaksikoran', '>', 0);
            } elseif ($statusPiutang === 'lunas') {
                $koranQ->where('piutang_transaksikoran', '<=', 0);
            }

            // Filter Periode Tanggal Muat
            if ($periodeTipe === 'hari' && !empty($tanggalFilter)) {
                $koranQ->where(function ($q) use ($tanggalFilter) {
                    $q->whereDate('tanggal_muatkoran', $tanggalFilter)
                      ->orWhere(function ($sub) use ($tanggalFilter) {
                          $sub->whereNull('tanggal_muatkoran')
                              ->whereDate('tanggal_transaksikoran', $tanggalFilter);
                      });
                });
            } elseif ($periodeTipe === 'bulan' && !empty($bulanFilter) && !empty($tahunFilter)) {
                $koranQ->where(function ($q) use ($bulanFilter, $tahunFilter) {
                    $q->where(function ($sub) use ($bulanFilter, $tahunFilter) {
                        $sub->whereYear('tanggal_muatkoran', $tahunFilter)
                            ->whereMonth('tanggal_muatkoran', $bulanFilter);
                    })->orWhere(function ($sub) use ($bulanFilter, $tahunFilter) {
                        $sub->whereNull('tanggal_muatkoran')
                            ->whereYear('tanggal_transaksikoran', $tahunFilter)
                            ->whereMonth('tanggal_transaksikoran', $bulanFilter);
                    });
                });
            } elseif ($periodeTipe === 'tahun' && !empty($tahunFilter)) {
                $koranQ->where(function ($q) use ($tahunFilter) {
                    $q->whereYear('tanggal_muatkoran', $tahunFilter)
                      ->orWhere(function ($sub) use ($tahunFilter) {
                          $sub->whereNull('tanggal_muatkoran')
                              ->whereYear('tanggal_transaksikoran', $tahunFilter);
                      });
                });
            }

            // Quick Search
            if (!empty($search)) {
                $koranQ->where(function ($q) use ($search) {
                    $q->where('nofakturkoran', 'like', "%{$search}%")
                      ->orWhere('nama_pemasangkoran', 'like', "%{$search}%")
                      ->orWhere('tanggal_muatkoran', 'like', "%{$search}%")
                      ->orWhere('tanggal_transaksikoran', 'like', "%{$search}%")
                      ->orWhereHas('pelanggan', function ($sub) use ($search) {
                          $sub->where('nama_instansi', 'like', "%{$search}%")
                              ->orWhere('kode_pelanggan', 'like', "%{$search}%");
                      });
                });
            }

            foreach ($koranQ->latest('id')->get() as $item) {
                $tglMuat = $item->tanggal_muatkoran 
                    ? Carbon::parse($item->tanggal_muatkoran)->toDateString() 
                    : ($item->tanggal_transaksikoran ? Carbon::parse($item->tanggal_transaksikoran)->toDateString() : Carbon::today()->toDateString());
                $kodeRekening = $item->pelanggan->kode_pelanggan ?? $kodePiutangIklan;
                $deskripsiTayang = 'Muat ' . ($item->total_muatkoran ?? 1) . ' Edisi (' . Carbon::parse($tglMuat)->format('d/m/Y') . ')' . ($item->produk_jasa ? ' • ' . $item->produk_jasa : ($item->ukuran_iklan ? ' • ' . $item->ukuran_iklan : ''));
                $noFakUpper = strtoupper(trim((string) $item->nofakturkoran));
                $coveredFakturNos[$noFakUpper] = true;
                $fMaster = $fakturMasterMap->get($noFakUpper);
                $kmGroup = $kasMasukByFaktur->get($noFakUpper, collect());
                $belumDitarik = (float) $kmGroup->filter(fn ($k) => !$k->is_pulled_accounting)->sum(fn ($k) => $k->jumlah_dibayar > 0 ? $k->jumlah_dibayar : $k->jumlah_diterima);
                $sudahDitarikKm = (float) $kmGroup->filter(fn ($k) => (bool) $k->is_pulled_accounting)->sum(fn ($k) => $k->jumlah_dibayar > 0 ? $k->jumlah_dibayar : $k->jumlah_diterima);
                $isPulledAk = (bool) (($item->is_pulled_akuntansi ?? false) || ($fMaster?->is_pulled_akuntansi ?? false) || $sudahDitarikKm > 0);
                $dibayarResmi = (int) round((float) $item->jumlahbayar_transaksikoran);

                $fakturList->push((object)[
                    'id'                  => $item->id,
                    'type'                => 'koran',
                    'no_faktur'           => $item->nofakturkoran,
                    'faktur'              => $item->nofakturkoran,
                    'media'               => 'Koran Cetak',
                    'nama_klien'          => $item->nama_pemasangkoran,
                    'customer'            => $item->nama_pemasangkoran,
                    'kode_rekening'       => $kodeRekening,
                    'kode_perkiraan'      => $kodeRekening,
                    'tanggal_muat'        => $tglMuat,
                    'deskripsi_tayang'    => $deskripsiTayang,
                    'sales'               => $item->sales_iklankoran ?? '-',
                    'total_tagihan'       => (int) $item->totaltagihan_transaksikoran,
                    'totaltagihan'        => (int) $item->totaltagihan_transaksikoran,
                    'sudah_dibayar'       => $dibayarResmi,
                    'jumlahbayar'         => $dibayarResmi,
                    'belum_ditarik'       => (int) round($belumDitarik),
                    'sisa_piutang'        => (int) $item->piutang_transaksikoran,
                    'piutang'             => (int) $item->piutang_transaksikoran,
                    'status_order'        => $item->status_order ?? ($item->piutang_transaksikoran <= 0 ? 'Lunas' : 'Belum Lunas'),
                    'siap_cair'           => (bool) ($item->siap_cair_kh_insentif || $item->piutang_transaksikoran <= 0),
                    'is_pulled_akuntansi' => $isPulledAk,
                    'riwayat_bayar'       => $buildHistory($item->nofakturkoran, $fMaster, $kmGroup),
                ]);
            }
        }

        // 2. Media Online (hanya yang sudah resmi diposting ke Jurnal Umum JP_I)
        if (in_array($saluranMedia, ['semua', 'all', 'online'])) {
            $onlineQ = \App\Models\JurnalUmum::applyPostedGlFilter(
                TransaksiOnline::query()
                    ->where('is_pulled_akuntansi', true)
                    ->where(fn ($q) => $q->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal')),
                'transaksionline.nofakturonline',
                'JP_I'
            );

            // Filter Status Piutang
            if ($statusPiutang === 'belum_lunas') {
                $onlineQ->where('piutang_transaksionline', '>', 0);
            } elseif ($statusPiutang === 'lunas') {
                $onlineQ->where('piutang_transaksionline', '<=', 0);
            }

            // Filter Periode Tanggal Muat / Tayang
            if ($periodeTipe === 'hari' && !empty($tanggalFilter)) {
                $onlineQ->where(function ($q) use ($tanggalFilter) {
                    $q->whereDate('tanggal_muatiklanonline', $tanggalFilter)
                      ->orWhere(function ($sub) use ($tanggalFilter) {
                          $sub->whereNull('tanggal_muatiklanonline')
                              ->whereDate('tanggal_transaksionline', $tanggalFilter);
                      });
                });
            } elseif ($periodeTipe === 'bulan' && !empty($bulanFilter) && !empty($tahunFilter)) {
                $onlineQ->where(function ($q) use ($bulanFilter, $tahunFilter) {
                    $q->where(function ($sub) use ($bulanFilter, $tahunFilter) {
                        $sub->whereYear('tanggal_muatiklanonline', $tahunFilter)
                            ->whereMonth('tanggal_muatiklanonline', $bulanFilter);
                    })->orWhere(function ($sub) use ($bulanFilter, $tahunFilter) {
                        $sub->whereNull('tanggal_muatiklanonline')
                            ->whereYear('tanggal_transaksionline', $tahunFilter)
                            ->whereMonth('tanggal_transaksionline', $bulanFilter);
                    });
                });
            } elseif ($periodeTipe === 'tahun' && !empty($tahunFilter)) {
                $onlineQ->where(function ($q) use ($tahunFilter) {
                    $q->whereYear('tanggal_muatiklanonline', $tahunFilter)
                      ->orWhere(function ($sub) use ($tahunFilter) {
                          $sub->whereNull('tanggal_muatiklanonline')
                              ->whereYear('tanggal_transaksionline', $tahunFilter);
                      });
                });
            }

            // Quick Search
            if (!empty($search)) {
                $onlineQ->where(function ($q) use ($search) {
                    $q->where('nofakturonline', 'like', "%{$search}%")
                      ->orWhere('nama_pemasangonline', 'like', "%{$search}%")
                      ->orWhere('tanggal_muatiklanonline', 'like', "%{$search}%")
                      ->orWhere('tanggal_transaksionline', 'like', "%{$search}%")
                      ->orWhere('portal_iklanonline', 'like', "%{$search}%");
                });
            }

            foreach ($onlineQ->latest('id')->get() as $item) {
                $tglMuat = $item->tanggal_muatiklanonline 
                    ? Carbon::parse($item->tanggal_muatiklanonline)->toDateString() 
                    : ($item->tanggal_transaksionline ? Carbon::parse($item->tanggal_transaksionline)->toDateString() : Carbon::today()->toDateString());
                $deskripsiTayang = 'Tayang Online (' . Carbon::parse($tglMuat)->format('d/m/Y') . ')' . ($item->portal_iklanonline ? ' • ' . $item->portal_iklanonline : '');
                $noFakUpper = strtoupper(trim((string) $item->nofakturonline));
                $coveredFakturNos[$noFakUpper] = true;
                $fMaster = $fakturMasterMap->get($noFakUpper);
                $kmGroup = $kasMasukByFaktur->get($noFakUpper, collect());
                $belumDitarik = (float) $kmGroup->filter(fn ($k) => !$k->is_pulled_accounting)->sum(fn ($k) => $k->jumlah_dibayar > 0 ? $k->jumlah_dibayar : $k->jumlah_diterima);
                $sudahDitarikKm = (float) $kmGroup->filter(fn ($k) => (bool) $k->is_pulled_accounting)->sum(fn ($k) => $k->jumlah_dibayar > 0 ? $k->jumlah_dibayar : $k->jumlah_diterima);
                $isPulledAk = (bool) (($item->is_pulled_akuntansi ?? false) || ($fMaster?->is_pulled_akuntansi ?? false) || $sudahDitarikKm > 0);
                $dibayarResmi = (int) round((float) $item->jumlahbayar_transaksionline);

                $fakturList->push((object)[
                    'id'                  => $item->id,
                    'type'                => 'online',
                    'no_faktur'           => $item->nofakturonline,
                    'faktur'              => $item->nofakturonline,
                    'media'               => 'Media Online',
                    'nama_klien'          => $item->nama_pemasangonline,
                    'customer'            => $item->nama_pemasangonline,
                    'kode_rekening'       => $kodePiutangIklan,
                    'kode_perkiraan'      => $kodePiutangIklan,
                    'tanggal_muat'        => $tglMuat,
                    'deskripsi_tayang'    => $deskripsiTayang,
                    'sales'               => $item->sales_iklanonline ?? '-',
                    'total_tagihan'       => (int) $item->totaltagihan_transaksionline,
                    'totaltagihan'        => (int) $item->totaltagihan_transaksionline,
                    'sudah_dibayar'       => $dibayarResmi,
                    'jumlahbayar'         => $dibayarResmi,
                    'belum_ditarik'       => (int) round($belumDitarik),
                    'sisa_piutang'        => (int) $item->piutang_transaksionline,
                    'piutang'             => (int) $item->piutang_transaksionline,
                    'status_order'        => $item->piutang_transaksionline <= 0 ? 'Lunas' : 'Belum Lunas',
                    'siap_cair'           => (bool) ($item->piutang_transaksionline <= 0),
                    'is_pulled_akuntansi' => $isPulledAk,
                    'riwayat_bayar'       => $buildHistory($item->nofakturonline, $fMaster, $kmGroup),
                ]);
            }
        }

        // 3. Priangan TV (hanya yang sudah resmi diposting ke Jurnal Umum JP_I)
        if (in_array($saluranMedia, ['semua', 'all', 'tv'])) {
            $tvQ = \App\Models\JurnalUmum::applyPostedGlFilter(
                TransaksiPriangan::query()
                    ->where('is_pulled_akuntansi', true)
                    ->where(fn ($q) => $q->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal')),
                'transaksipriangan.nofakturpriangan',
                'JP_I'
            );

            // Filter Status Piutang
            if ($statusPiutang === 'belum_lunas') {
                $tvQ->where('piutang_transaksipriangan', '>', 0);
            } elseif ($statusPiutang === 'lunas') {
                $tvQ->where('piutang_transaksipriangan', '<=', 0);
            }

            // Filter Periode Tanggal Muat / Tayang
            if ($periodeTipe === 'hari' && !empty($tanggalFilter)) {
                $tvQ->where(function ($q) use ($tanggalFilter) {
                    $q->whereDate('tanggal_muatiklanpriangan', $tanggalFilter)
                      ->orWhere(function ($sub) use ($tanggalFilter) {
                          $sub->whereNull('tanggal_muatiklanpriangan')
                              ->whereDate('tanggal_transaksipriangan', $tanggalFilter);
                      });
                });
            } elseif ($periodeTipe === 'bulan' && !empty($bulanFilter) && !empty($tahunFilter)) {
                $tvQ->where(function ($q) use ($bulanFilter, $tahunFilter) {
                    $q->where(function ($sub) use ($bulanFilter, $tahunFilter) {
                        $sub->whereYear('tanggal_muatiklanpriangan', $tahunFilter)
                            ->whereMonth('tanggal_muatiklanpriangan', $bulanFilter);
                    })->orWhere(function ($sub) use ($bulanFilter, $tahunFilter) {
                        $sub->whereNull('tanggal_muatiklanpriangan')
                            ->whereYear('tanggal_transaksipriangan', $tahunFilter)
                            ->whereMonth('tanggal_transaksipriangan', $bulanFilter);
                    });
                });
            } elseif ($periodeTipe === 'tahun' && !empty($tahunFilter)) {
                $tvQ->where(function ($q) use ($tahunFilter) {
                    $q->whereYear('tanggal_muatiklanpriangan', $tahunFilter)
                      ->orWhere(function ($sub) use ($tahunFilter) {
                          $sub->whereNull('tanggal_muatiklanpriangan')
                              ->whereYear('tanggal_transaksipriangan', $tahunFilter);
                      });
                });
            }

            // Quick Search
            if (!empty($search)) {
                $tvQ->where(function ($q) use ($search) {
                    $q->where('nofakturpriangan', 'like', "%{$search}%")
                      ->orWhere('nama_pemasangpriangan', 'like', "%{$search}%")
                      ->orWhere('tanggal_muatiklanpriangan', 'like', "%{$search}%")
                      ->orWhere('tanggal_transaksipriangan', 'like', "%{$search}%");
                });
            }

            foreach ($tvQ->latest('id')->get() as $item) {
                $tglMuat = $item->tanggal_muatiklanpriangan 
                    ? Carbon::parse($item->tanggal_muatiklanpriangan)->toDateString() 
                    : ($item->tanggal_transaksipriangan ? Carbon::parse($item->tanggal_transaksipriangan)->toDateString() : Carbon::today()->toDateString());
                $deskripsiTayang = 'Tayang TV (' . Carbon::parse($tglMuat)->format('d/m/Y') . ') • Priangan TV';
                $noFakUpper = strtoupper(trim((string) $item->nofakturpriangan));
                $coveredFakturNos[$noFakUpper] = true;
                $fMaster = $fakturMasterMap->get($noFakUpper);
                $kmGroup = $kasMasukByFaktur->get($noFakUpper, collect());
                $belumDitarik = (float) $kmGroup->filter(fn ($k) => !$k->is_pulled_accounting)->sum(fn ($k) => $k->jumlah_dibayar > 0 ? $k->jumlah_dibayar : $k->jumlah_diterima);
                $sudahDitarikKm = (float) $kmGroup->filter(fn ($k) => (bool) $k->is_pulled_accounting)->sum(fn ($k) => $k->jumlah_dibayar > 0 ? $k->jumlah_dibayar : $k->jumlah_diterima);
                $isPulledAk = (bool) (($item->is_pulled_akuntansi ?? false) || ($fMaster?->is_pulled_akuntansi ?? false) || $sudahDitarikKm > 0);
                $dibayarResmi = (int) round((float) $item->jumlahbayar_transaksipriangan);

                $fakturList->push((object)[
                    'id'                  => $item->id,
                    'type'                => 'tv',
                    'no_faktur'           => $item->nofakturpriangan,
                    'faktur'              => $item->nofakturpriangan,
                    'media'               => 'Priangan TV',
                    'nama_klien'          => $item->nama_pemasangpriangan,
                    'customer'            => $item->nama_pemasangpriangan,
                    'kode_rekening'       => $kodePiutangIklan,
                    'kode_perkiraan'      => $kodePiutangIklan,
                    'tanggal_muat'        => $tglMuat,
                    'deskripsi_tayang'    => $deskripsiTayang,
                    'sales'               => $item->sales_iklanpriangan ?? '-',
                    'total_tagihan'       => (int) $item->totaltagihan_transaksipriangan,
                    'totaltagihan'        => (int) $item->totaltagihan_transaksipriangan,
                    'sudah_dibayar'       => $dibayarResmi,
                    'jumlahbayar'         => $dibayarResmi,
                    'belum_ditarik'       => (int) round($belumDitarik),
                    'sisa_piutang'        => (int) $item->piutang_transaksipriangan,
                    'piutang'             => (int) $item->piutang_transaksipriangan,
                    'status_order'        => $item->piutang_transaksipriangan <= 0 ? 'Lunas' : 'Belum Lunas',
                    'siap_cair'           => (bool) ($item->piutang_transaksipriangan <= 0),
                    'is_pulled_akuntansi' => $isPulledAk,
                    'riwayat_bayar'       => $buildHistory($item->nofakturpriangan, $fMaster, $kmGroup),
                ]);
            }
        }

        // 4. Paket Iklan Multi-Kanal (1 Faktur Paket menampung Koran + Online + TV)
        if (in_array($saluranMedia, ['semua', 'all', 'paket']) && \Illuminate\Support\Facades\Schema::hasTable('paket_iklan')) {
            $paketQ = \App\Models\PaketIklan::with(['pelanggan', 'transaksiCetak', 'transaksiOnline', 'transaksiTv'])
                ->where('is_pulled_akuntansi', true)
                ->where(fn ($q) => $q->whereNull('status_order')->orWhere('status_order', '!=', 'Batal'));

            if ($statusPiutang === 'belum_lunas') {
                $paketQ->where('piutang', '>', 0);
            } elseif ($statusPiutang === 'lunas') {
                $paketQ->where('piutang', '<=', 0);
            }

            if ($periodeTipe === 'hari' && !empty($tanggalFilter)) {
                $paketQ->whereDate('tanggal_transaksi', $tanggalFilter);
            } elseif ($periodeTipe === 'bulan' && !empty($bulanFilter) && !empty($tahunFilter)) {
                $paketQ->whereYear('tanggal_transaksi', $tahunFilter)->whereMonth('tanggal_transaksi', $bulanFilter);
            } elseif ($periodeTipe === 'tahun' && !empty($tahunFilter)) {
                $paketQ->whereYear('tanggal_transaksi', $tahunFilter);
            }

            if (!empty($search)) {
                $paketQ->where(function ($q) use ($search) {
                    $q->where('nofaktur_paket', 'like', "%{$search}%")
                      ->orWhere('nama_pemasang', 'like', "%{$search}%")
                      ->orWhere('nama_paket', 'like', "%{$search}%");
                });
            }

            foreach ($paketQ->latest('id')->get() as $pkt) {
                $tglPkt = $pkt->tanggal_transaksi ? Carbon::parse($pkt->tanggal_transaksi)->toDateString() : Carbon::today()->toDateString();
                $kodeRek = $pkt->pelanggan->kode_pelanggan ?? $kodePiutangIklan;
                $kanalLabels = [];
                if ($pkt->transaksiCetak) {
                    $childFakturNos[strtoupper(trim((string) $pkt->transaksiCetak->nofakturkoran))] = true;
                    $qtyC = max(1, (int) ($pkt->transaksiCetak->total_muatkoran ?? 1));
                    $kanalLabels[] = $qtyC > 1 ? "Cetak ({$qtyC}x: 1 Bernilai+" . ($qtyC - 1) . " Bonus)" : "Cetak";
                }
                if ($pkt->transaksiOnline) {
                    $childFakturNos[strtoupper(trim((string) $pkt->transaksiOnline->nofakturonline))] = true;
                    $kanalLabels[] = 'Online';
                }
                if ($pkt->transaksiTv) {
                    $childFakturNos[strtoupper(trim((string) $pkt->transaksiTv->nofakturpriangan))] = true;
                    $kanalLabels[] = 'TV';
                }
                $deskripsiPkt = 'Paket (' . (implode(' + ', $kanalLabels) ?: 'Lintas Media') . ') • ' . ($pkt->nama_paket ?: 'Bundling');
                $noFakUpper = strtoupper(trim((string) $pkt->nofaktur_paket));
                $coveredFakturNos[$noFakUpper] = true;
                $fMaster = $fakturMasterMap->get($noFakUpper);
                $kmGroup = $kasMasukByFaktur->get($noFakUpper, collect());
                $belumDitarik = (float) $kmGroup->filter(fn ($k) => !$k->is_pulled_accounting)->sum(fn ($k) => $k->jumlah_dibayar > 0 ? $k->jumlah_dibayar : $k->jumlah_diterima);
                $sudahDitarikKm = (float) $kmGroup->filter(fn ($k) => (bool) $k->is_pulled_accounting)->sum(fn ($k) => $k->jumlah_dibayar > 0 ? $k->jumlah_dibayar : $k->jumlah_diterima);
                $isPulledAk = (bool) (($fMaster?->is_pulled_akuntansi ?? false) || $sudahDitarikKm > 0);
                $dibayarResmi = (int) round((float) $pkt->jumlah_bayar);

                $fakturList->push((object)[
                    'id'                  => $pkt->id,
                    'type'                => 'paket',
                    'no_faktur'           => $pkt->nofaktur_paket,
                    'faktur'              => $pkt->nofaktur_paket,
                    'media'               => 'Paket Media',
                    'nama_klien'          => $pkt->nama_pemasang,
                    'customer'            => $pkt->nama_pemasang,
                    'kode_rekening'       => $kodeRek,
                    'kode_perkiraan'      => $kodeRek,
                    'tanggal_muat'        => $tglPkt,
                    'deskripsi_tayang'    => $deskripsiPkt,
                    'sales'               => $pkt->sales_nama ?? '-',
                    'total_tagihan'       => (int) $pkt->total_tagihan,
                    'totaltagihan'        => (int) $pkt->total_tagihan,
                    'sudah_dibayar'       => $dibayarResmi,
                    'jumlahbayar'         => $dibayarResmi,
                    'belum_ditarik'       => (int) round($belumDitarik),
                    'sisa_piutang'        => (int) $pkt->piutang,
                    'piutang'             => (int) $pkt->piutang,
                    'status_order'        => $pkt->piutang <= 0 ? 'Lunas' : 'Belum Lunas',
                    'siap_cair'           => (bool) ($pkt->piutang <= 0),
                    'is_pulled_akuntansi' => $isPulledAk,
                    'riwayat_bayar'       => $buildHistory($pkt->nofaktur_paket, $fMaster, $kmGroup),
                ]);
            }
        }

        // 5. Faktur Iklan Master (untuk faktur piutang / arsip dari modul Keuangan/Akuntansi yang tidak ada di order Koran/Online/TV/Paket)
        if (in_array($saluranMedia, ['semua', 'all', 'faktur', 'iklan'])) {
            $excludedFakturNos = array_unique(array_merge(
                array_keys($coveredFakturNos),
                array_keys($childFakturNos),
                TransaksiKoran::whereNotNull('paket_id')->pluck('nofakturkoran')->map(fn ($v) => strtoupper(trim((string) $v)))->all(),
                TransaksiOnline::whereNotNull('paket_id')->pluck('nofakturonline')->map(fn ($v) => strtoupper(trim((string) $v)))->all(),
                TransaksiPriangan::whereNotNull('paket_id')->pluck('nofakturpriangan')->map(fn ($v) => strtoupper(trim((string) $v)))->all()
            ));

            foreach ($fakturMasterAll as $fItem) {
                $noFakUpper = strtoupper(trim((string) $fItem->no_faktur));
                if ($noFakUpper === '' || in_array($noFakUpper, $excludedFakturNos, true)) {
                    continue;
                }
                if (in_array(strtolower((string) $fItem->status), ['batal', 'dibatalkan'], true)) {
                    continue;
                }
                if ($statusPiutang === 'belum_lunas' && (float) $fItem->sisa_piutang <= 0) {
                    continue;
                }
                if ($statusPiutang === 'lunas' && (float) $fItem->sisa_piutang > 0) {
                    continue;
                }

                $tglFak = $fItem->tanggal_faktur ? Carbon::parse($fItem->tanggal_faktur)->toDateString() : Carbon::today()->toDateString();
                if ($periodeTipe === 'hari' && !empty($tanggalFilter) && $tglFak !== $tanggalFilter) {
                    continue;
                }
                if ($periodeTipe === 'bulan' && !empty($bulanFilter) && !empty($tahunFilter)) {
                    if ((int) Carbon::parse($tglFak)->year !== (int) $tahunFilter || (int) Carbon::parse($tglFak)->month !== (int) $bulanFilter) {
                        continue;
                    }
                }
                if ($periodeTipe === 'tahun' && !empty($tahunFilter)) {
                    if ((int) Carbon::parse($tglFak)->year !== (int) $tahunFilter) {
                        continue;
                    }
                }

                $namaKlienF = $fItem->customer->nama_customer ?? 'Klien Faktur Iklan';
                if (!empty($search)) {
                    $qL = strtolower(trim((string) $search));
                    $hay = strtolower($fItem->no_faktur . ' ' . $namaKlienF . ' ' . $tglFak . ' ' . ($fItem->catatan ?? ''));
                    if (!str_contains($hay, $qL)) {
                        continue;
                    }
                }

                $kmGroup = $kasMasukByFaktur->get($noFakUpper, collect());
                $belumDitarik = (float) $kmGroup->filter(fn ($k) => !$k->is_pulled_accounting)->sum(fn ($k) => $k->jumlah_dibayar > 0 ? $k->jumlah_dibayar : $k->jumlah_diterima);
                $sudahDitarikKm = (float) $kmGroup->filter(fn ($k) => (bool) $k->is_pulled_accounting)->sum(fn ($k) => $k->jumlah_dibayar > 0 ? $k->jumlah_dibayar : $k->jumlah_diterima);
                $isPulledAk = (bool) ($fItem->is_pulled_akuntansi || $sudahDitarikKm > 0);
                $dibayarResmi = (int) round((float) $fItem->total_terbayar);
                $kodeRek = $fItem->customer->kode_customer ?? $kodePiutangIklan;

                $fakturList->push((object)[
                    'id'                  => $fItem->id,
                    'type'                => 'faktur',
                    'no_faktur'           => $fItem->no_faktur,
                    'faktur'              => $fItem->no_faktur,
                    'media'               => 'Faktur Iklan',
                    'nama_klien'          => $namaKlienF,
                    'customer'            => $namaKlienF,
                    'kode_rekening'       => $kodeRek,
                    'kode_perkiraan'      => $kodeRek,
                    'tanggal_muat'        => $tglFak,
                    'deskripsi_tayang'    => $fItem->catatan ?: ('Faktur Piutang Iklan • ' . ucfirst((string) ($fItem->tipe_faktur ?? 'reguler'))),
                    'sales'               => '-',
                    'total_tagihan'       => (int) round((float) $fItem->total_tagihan),
                    'totaltagihan'        => (int) round((float) $fItem->total_tagihan),
                    'sudah_dibayar'       => $dibayarResmi,
                    'jumlahbayar'         => $dibayarResmi,
                    'belum_ditarik'       => (int) round($belumDitarik),
                    'sisa_piutang'        => (int) round((float) $fItem->sisa_piutang),
                    'piutang'             => (int) round((float) $fItem->sisa_piutang),
                    'status_order'        => $fItem->sisa_piutang <= 0 ? 'Lunas' : 'Belum Lunas',
                    'siap_cair'           => (bool) ($fItem->sisa_piutang <= 0),
                    'is_pulled_akuntansi' => $isPulledAk,
                    'riwayat_bayar'       => $buildHistory($fItem->no_faktur, $fItem, $kmGroup),
                ]);
            }
        }

        // Daftar pilihan faktur belum lunas untuk tombol "+ Input Kas Masuk" di header
        $unpaidIklanOptions = new Collection();
        foreach (\App\Models\JurnalUmum::applyPostedGlFilter(TransaksiKoran::where('status_order', '!=', 'Batal')->where('is_pulled_akuntansi', true)->where('piutang_transaksikoran', '>', 0), 'transaksikoran.nofakturkoran', 'JP_I')->get() as $k) {
            $unpaidIklanOptions->put(strtoupper(trim((string) $k->nofakturkoran)), [
                'key' => 'koran_' . $k->id, 'type' => 'koran', 'id' => $k->id, 'no_faktur' => $k->nofakturkoran,
                'customer' => $k->nama_pemasangkoran,
                'tanggal_muat' => $k->tanggal_muatkoran ? Carbon::parse($k->tanggal_muatkoran)->format('d/m/Y') : '-',
                'total_tagihan' => (int) $k->totaltagihan_transaksikoran, 'sisa_piutang' => (int) $k->piutang_transaksikoran,
            ]);
        }
        foreach (\App\Models\JurnalUmum::applyPostedGlFilter(TransaksiOnline::where('is_pulled_akuntansi', true)->where(fn ($q) => $q->whereNull('status_produksi')->orWhere('status_produksi', '!=', 'batal'))->where('piutang_transaksionline', '>', 0), 'transaksionline.nofakturonline', 'JP_I')->get() as $o) {
            $unpaidIklanOptions->put(strtoupper(trim((string) $o->nofakturonline)), [
                'key' => 'online_' . $o->id, 'type' => 'online', 'id' => $o->id, 'no_faktur' => $o->nofakturonline,
                'customer' => $o->nama_pemasangonline,
                'tanggal_muat' => $o->tanggal_muatiklanonline ? Carbon::parse($o->tanggal_muatiklanonline)->format('d/m/Y') : '-',
                'total_tagihan' => (int) $o->totaltagihan_transaksionline, 'sisa_piutang' => (int) $o->piutang_transaksionline,
            ]);
        }
        foreach (\App\Models\JurnalUmum::applyPostedGlFilter(TransaksiPriangan::where('is_pulled_akuntansi', true)->where(fn ($q) => $q->whereNull('status_tayang')->orWhere('status_tayang', '!=', 'batal'))->where('piutang_transaksipriangan', '>', 0), 'transaksipriangan.nofakturpriangan', 'JP_I')->get() as $t) {
            $unpaidIklanOptions->put(strtoupper(trim((string) $t->nofakturpriangan)), [
                'key' => 'tv_' . $t->id, 'type' => 'tv', 'id' => $t->id, 'no_faktur' => $t->nofakturpriangan,
                'customer' => $t->nama_pemasangpriangan,
                'tanggal_muat' => $t->tanggal_muatiklanpriangan ? Carbon::parse($t->tanggal_muatiklanpriangan)->format('d/m/Y') : '-',
                'total_tagihan' => (int) $t->totaltagihan_transaksipriangan, 'sisa_piutang' => (int) $t->piutang_transaksipriangan,
            ]);
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('paket_iklan')) {
            foreach (\App\Models\PaketIklan::where('is_pulled_akuntansi', true)->where(fn ($q) => $q->whereNull('status_order')->orWhere('status_order', '!=', 'Batal'))->where('piutang', '>', 0)->get() as $p) {
                $unpaidIklanOptions->put(strtoupper(trim((string) $p->nofaktur_paket)), [
                    'key' => 'paket_' . $p->id, 'type' => 'paket', 'id' => $p->id, 'no_faktur' => $p->nofaktur_paket,
                    'customer' => $p->nama_pemasang,
                    'tanggal_muat' => $p->tanggal_transaksi ? Carbon::parse($p->tanggal_transaksi)->format('d/m/Y') : '-',
                    'total_tagihan' => (int) $p->total_tagihan, 'sisa_piutang' => (int) $p->piutang,
                ]);
            }
        }
        foreach ($fakturMasterAll->where('sisa_piutang', '>', 0) as $fU) {
            $uKey = strtoupper(trim((string) $fU->no_faktur));
            if (!$unpaidIklanOptions->has($uKey) && !in_array(strtolower((string) $fU->status), ['batal', 'dibatalkan'], true)) {
                $unpaidIklanOptions->put($uKey, [
                    'key' => 'faktur_' . $fU->id, 'type' => 'faktur', 'id' => $fU->id, 'no_faktur' => $fU->no_faktur,
                    'customer' => $fU->customer->nama_customer ?? 'Klien Faktur Iklan',
                    'tanggal_muat' => $fU->tanggal_faktur ? Carbon::parse($fU->tanggal_faktur)->format('d/m/Y') : '-',
                    'total_tagihan' => (int) round((float) $fU->total_tagihan), 'sisa_piutang' => (int) round((float) $fU->sisa_piutang),
                ]);
            }
        }
        $unpaidIklanSelect = $unpaidIklanOptions
            ->map(function (array $opt, string $fKey) use ($kasMasukByFaktur) {
                $pending = (float) $kasMasukByFaktur->get($fKey, collect())
                    ->filter(fn ($k) => !$k->is_pulled_accounting)
                    ->sum(fn ($k) => $k->jumlah_dibayar > 0 ? $k->jumlah_dibayar : $k->jumlah_diterima);
                $opt['sisa_piutang'] = max(0, (int) round($opt['sisa_piutang'] - $pending));
                return $opt;
            })
            ->filter(fn (array $opt) => $opt['sisa_piutang'] > 0)
            ->sortBy('no_faktur')
            ->values();

        // Urutkan berdasarkan tanggal_muat terbaru
        $fakturList = $fakturList->sortByDesc('tanggal_muat')->values();

        // Ringkasan Statistik Hasil Filter
        $stats = [
            'total_faktur'   => $fakturList->count(),
            'total_tagihan'  => $fakturList->sum('total_tagihan'),
            'total_dibayar'  => $fakturList->sum('sudah_dibayar'),
            'total_piutang'  => $fakturList->sum('sisa_piutang'),
            'faktur_piutang' => $fakturList->where('sisa_piutang', '>', 0)->count(),
            'faktur_lunas'   => $fakturList->where('sisa_piutang', '<=', 0)->count(),
        ];

        // 4. Daftar Petugas Inkaso untuk Dropdown
        $petugasInkasoList = User::whereIn('role', ['petugas_inkaso', 'penagih', 'kasir', 'admin_keuangan'])
            ->orderBy('name')
            ->get();

        if ($petugasInkasoList->isEmpty() && Auth::check()) {
            $petugasInkasoList = collect([Auth::user()]);
        }

        $pendingInkasoIklanCount = SetoranInkasoLapangan::where('status_approval', 'pending')
            ->whereNotNull('scanned_at')
            ->whereHas('faktur', fn ($q) => $q->where('kategori', 'iklan'))
            ->count();

        $approvedInkasoIklanCount = SetoranInkasoLapangan::where('status_approval', 'approved')
            ->whereHas('faktur', fn ($q) => $q->where('kategori', 'iklan'))
            ->count();

        $scannedPendingBsk = SetoranInkasoLapangan::with(['faktur.customer', 'petugas', 'penugasan', 'kasir'])
            ->where('status_approval', 'pending')
            ->whereNotNull('scanned_at')
            ->whereHas('faktur', fn ($q) => $q->where('kategori', 'iklan'))
            ->orderByDesc('scanned_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($s) => $this->formatSetoranInkasoPayload($s))
            ->values();

        $mediaFilter = $saluranMedia;

        return view('pages.kasir.penerimaan.iklan', compact(
            'fakturList',
            'unpaidIklanSelect',
            'search',
            'statusPiutang',
            'periodeTipe',
            'tanggalFilter',
            'bulanFilter',
            'tahunFilter',
            'bulanPilihan',
            'periodeLabel',
            'prevMonth',
            'nextMonth',
            'saluranMedia',
            'mediaFilter',
            'petugasInkasoList',
            'stats',
            'totalBelumDitarikCount',
            'totalBelumDitarikNominal',
            'totalSudahDitarikCount',
            'totalSudahDitarikNominal',
            'scannedPendingBsk',
            'pendingInkasoIklanCount',
            'approvedInkasoIklanCount'
        ));
    }

    /**
     * Process Payment for Iklan dengan Integrasi Database Transaction
     * Realisasi Setoran Iklan:
     * - Simpan ke kas_masuks
     * - Kurangi sisa_piutang & update status_bayar ('lunas'/'uang_muka')
     * - JIKA LUNAS: Update siap_cair_kh_insentif = true di modul Iklan/Anggaran
     */
    public function storePenerimaanIklan(Request $request)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        $request->validate([
            'type'                  => 'required|in:koran,online,tv,paket,faktur',
            'id'                    => 'required|integer',
            'nominal_bayar'         => 'required|numeric|min:1',
            'metode_pembayaran'     => 'required|string|in:tunai,transfer,qris',
            'petugas_inkaso'        => 'nullable|string',
            'bank_tujuan'           => 'nullable|string',
            'no_referensi_transfer' => 'nullable|string',
            'no_blanko'             => 'nullable|string',
            'kode_perkiraan'        => 'nullable|string',
            'is_instansi_tax'       => 'nullable|boolean',
            'potongan_pajak'        => 'nullable|numeric|min:0',
            'keterangan'            => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            $nominalGross = (float) $request->input('nominal_bayar');
            $isInstansiTax = $request->boolean('is_instansi_tax')
                || $request->boolean('is_wapu')
                || $request->input('is_instansi_tax') === '1'
                || $request->input('is_instansi_tax') === 'true';
            $userId = Auth::id() ?? 1;

            // Logika Bisnis Pajak Instansi Pemerintah (WAPU): dihitung berdasar tarif PPN faktur aktual (atau fallback 11% jika 0)
            $nilaiDpp = 0;
            $potonganPpn = 0;
            $potonganPph23 = 0;
            $totalPotonganPajak = (float) ($request->input('potongan_pajak') ?? 0);
            $uangFisikDiterima = $nominalGross;

            // Tagihan faktur dilunasi secara bulat (gross) oleh kasir
            $totalPengurangFaktur = $nominalGross;

            $namaPembayar = 'Pelanggan Iklan';
            $fakturNo = '-';
            $totalTagihan = 0;
            $trxPpnNominal = 0;
            $sisaPiutang = 0;
            $mediaType = $request->type;
            $fakturOriginDate = Carbon::today();

            // 1. Validasi Tagihan & Saldo Efektif Modul Iklan (Piutang resmi baru berubah saat ditarik Akuntansi)
            $isAlreadyLunas = false;
            $piutangSaatIni = 0.0;

            if ($request->type === 'koran') {
                $trx = TransaksiKoran::lockForUpdate()->findOrFail($request->id);
                $piutangSaatIni = (float) $trx->piutang_transaksikoran;
                $isAlreadyLunas = $piutangSaatIni <= 0 || strtolower((string) $trx->status_order) === 'lunas';
                $fakturNo = $trx->nofakturkoran;
                $namaPembayar = $trx->nama_pemasangkoran;
                $totalTagihan = (float) $trx->totaltagihan_transaksikoran;
                $trxPpnNominal = (float) ($trx->ppn_transaksikoran ?? 0);
                $rawDate = $trx->tanggal_transaksikoran ?? $trx->tanggal_muatkoran ?? $trx->created_at;
                if ($rawDate) {
                    $fakturOriginDate = Carbon::parse($rawDate);
                }
            } elseif ($request->type === 'online') {
                $trx = TransaksiOnline::lockForUpdate()->findOrFail($request->id);
                $piutangSaatIni = (float) $trx->piutang_transaksionline;
                $isAlreadyLunas = $piutangSaatIni <= 0;
                $fakturNo = $trx->nofakturonline;
                $namaPembayar = $trx->nama_pemasangonline;
                $totalTagihan = (float) $trx->totaltagihan_transaksionline;
                $trxPpnNominal = (float) ($trx->ppn_transaksionline ?? 0);
                $rawDate = $trx->tanggal_transaksionline ?? $trx->tanggal_muatiklanonline ?? $trx->created_at;
                if ($rawDate) {
                    $fakturOriginDate = Carbon::parse($rawDate);
                }
            } elseif ($request->type === 'tv') {
                $trx = TransaksiPriangan::lockForUpdate()->findOrFail($request->id);
                $piutangSaatIni = (float) $trx->piutang_transaksipriangan;
                $isAlreadyLunas = $piutangSaatIni <= 0;
                $fakturNo = $trx->nofakturpriangan;
                $namaPembayar = $trx->nama_pemasangpriangan;
                $totalTagihan = (float) $trx->totaltagihan_transaksipriangan;
                $trxPpnNominal = (float) ($trx->ppn_transaksipriangan ?? 0);
                $rawDate = $trx->tanggal_transaksipriangan ?? $trx->tanggal_muatiklanpriangan ?? $trx->created_at;
                if ($rawDate) {
                    $fakturOriginDate = Carbon::parse($rawDate);
                }
            } elseif ($request->type === 'paket') {
                $pkt = \App\Models\PaketIklan::lockForUpdate()->findOrFail($request->id);
                $piutangSaatIni = (float) $pkt->piutang;
                $isAlreadyLunas = $piutangSaatIni <= 0 || strtolower((string) $pkt->status_order) === 'lunas';
                $fakturNo = $pkt->nofaktur_paket;
                $namaPembayar = $pkt->nama_pemasang;
                $totalTagihan = (float) $pkt->total_tagihan;
                $trxPpnNominal = (float) ($pkt->nilai_ppn ?? 0);
                if ($pkt->tanggal_transaksi) {
                    $fakturOriginDate = Carbon::parse($pkt->tanggal_transaksi);
                }
            } else {
                $faktur = Faktur::lockForUpdate()->findOrFail($request->id);
                $piutangSaatIni = (float) $faktur->sisa_piutang;
                $isAlreadyLunas = $piutangSaatIni <= 0 || strtolower((string) $faktur->status) === 'lunas';
                $fakturNo = $faktur->no_faktur;
                $namaPembayar = $faktur->customer->nama_customer ?? 'Klien Faktur';
                $totalTagihan = (float) $faktur->total_tagihan;
                $trxPpnNominal = (float) ($faktur->ppn_nominal ?? 0);
                if ($faktur->tanggal_faktur) {
                    $fakturOriginDate = Carbon::parse($faktur->tanggal_faktur);
                }
            }

            if ($isAlreadyLunas) {
                return redirect()->back()->with('error', "Penolakan Sistem: Faktur {$fakturNo} sudah berstatus LUNAS dan tidak dapat dibayar ulang!");
            }

            $pendingUnpulledBefore = $this->getPendingUnpulledIklanTotal((string) $fakturNo);

            $piutangTersedia = max(0.0, $piutangSaatIni - $pendingUnpulledBefore);
            if ($piutangTersedia <= 0.01) {
                return redirect()->back()->with('error', "Penolakan Sistem: Faktur {$fakturNo} sudah memiliki setoran kasir yang menunggu tarikan Akuntansi hingga lunas.");
            }
            if ($totalPengurangFaktur > $piutangTersedia + 0.01) {
                return redirect()->back()->with('error', "Penolakan Sistem: Nominal bayar (Rp " . number_format($totalPengurangFaktur, 0, ',', '.') . ") melebihi sisa piutang efektif faktur (Rp " . number_format($piutangTersedia, 0, ',', '.') . ")!");
            }

            // Proyeksi sisa piutang untuk metadata KasMasuk & BKM; faktur resmi tetap utuh hingga ditarik Akuntansi
            $sisaPiutang = max(0.0, $piutangTersedia - $totalPengurangFaktur);

            $ppnPctConfig = (float) \App\Models\SistemConfig::getPpnPersen();
            if ($isInstansiTax) {
                if ($trxPpnNominal > 0 && $totalTagihan > 0) {
                    $ppnRatio = min(0.25, max(0.0, $trxPpnNominal / $totalTagihan));
                    $potonganPpn = round($nominalGross * $ppnRatio, 2);
                    $nilaiDpp = round($nominalGross - $potonganPpn, 2);
                } else {
                    $nilaiDpp = round(($nominalGross * 100) / (100 + $ppnPctConfig), 2);
                    $potonganPpn = round($nilaiDpp * ($ppnPctConfig / 100), 2);
                }
                $potonganPph23 = round($nilaiDpp * 0.02, 2);
                $totalPotonganPajak = round($potonganPpn + $potonganPph23, 2);
                $uangFisikDiterima = round($nominalGross - $totalPotonganPajak, 2);
            }

            // 2. Terbitkan Nomor Kuitansi Kas Masuk Format Asli DOS KAS.EXE (KI-01-YYYYMMXXXX - Urut Tahunan Lintas Bagian)
            $noKuitansi = KasMasuk::generateNoKuitansi('01');
            $acctService = app(\App\Services\AccountingService::class);
            $akunPiutangIklan = $acctService->getMappedAccount('piutang_iklan');
            $akunUangMukaIklan = $acctService->getMappedAccount('uang_muka_iklan');
            $akunPpnKeluaran = $acctService->getMappedAccount('ppn_keluaran');
            $akunIklanTerpilih = $sisaPiutang <= 0 ? $akunPiutangIklan : $akunUangMukaIklan;
            $kodePerkiraan = $akunIklanTerpilih['kode'];
            $namaPerkiraan = $akunIklanTerpilih['nama'];
            $jenisDokumen = in_array($request->metode_pembayaran, ['transfer', 'qris']) ? 'BBM' : 'BKM';
            $isCicilan = ($sisaPiutang > 0 || $request->boolean('is_cicilan') || !empty($request->no_kuitansi_sementara));
            $bulanFakturAsal = (int) ($request->input('bulan_faktur_asal') ?: $fakturOriginDate->month);
            $tahunFakturAsal = (int) ($request->input('tahun_faktur_asal') ?: $fakturOriginDate->year);

            // 3. Simpan Transaksi Kasir ke tabel kas_masuks (Nilai Bruto Penuh dicatat di Kas Masuk)
            $kasMasuk = KasMasuk::create([
                'no_kuitansi'           => $noKuitansi,
                'no_bkm'                => $noKuitansi,
                'jenis_dokumen'         => $jenisDokumen,
                'shift_id'              => $shift->id,
                'tanggal_terima'        => Carbon::today(),
                'tgl_transaksi'         => Carbon::today(),
                'no_blanko'             => $request->no_blanko,
                'kode_bagian'           => '01',
                'kode_perkiraan'        => $kodePerkiraan,
                'nama_perkiraan'        => $namaPerkiraan,
                'terima_dari'           => $namaPembayar,
                'nama_pembayar'         => $namaPembayar,
                'penagih_inkaso'        => $request->petugas_inkaso,
                'no_faktur_ref'         => $fakturNo,
                'bulan_faktur_asal'     => $bulanFakturAsal,
                'tahun_faktur_asal'     => $tahunFakturAsal,
                'tipe_transaksi'        => 'iklan',
                'ref_id'                => $request->id,
                'ref_type'              => $mediaType,
                'metode_bayar'          => $request->metode_pembayaran,
                'bank_tujuan'           => $request->bank_tujuan,
                'no_referensi_transfer' => $request->no_referensi_transfer,
                'jumlah_tagihan'        => $totalTagihan,
                'total_tagihan'         => $totalTagihan,
                'nilai_dpp'             => $nilaiDpp,
                'potongan_ppn'          => $potonganPpn,
                'potongan_pph23'        => $potonganPph23,
                'is_instansi_tax'       => $isInstansiTax,
                'potongan_pajak'        => $totalPotonganPajak,
                'potongan_retur'        => 0,
                'jumlah_diterima'       => $uangFisikDiterima,
                'jumlah_dibayar'        => $nominalGross,
                'sisa_piutang'          => $sisaPiutang,
                'status_bayar'          => $sisaPiutang <= 0 ? 'lunas' : 'uang_muka',
                'status_pembayaran'     => $sisaPiutang <= 0 ? 'lunas' : 'sebagian',
                'is_cicilan'            => $isCicilan,
                'no_kuitansi_sementara' => $request->no_kuitansi_sementara,
                'keterangan'            => $request->keterangan ?? ("Penerimaan Kasir Iklan ({$jenisDokumen}) Faktur {$fakturNo} ({$namaPembayar})" . ($request->no_kuitansi_sementara ? " [Ref KS: {$request->no_kuitansi_sementara}]" : '') . ($totalPotonganPajak > 0 ? " [Potong Pajak: Rp " . number_format($totalPotonganPajak, 0, ',', '.') . "]" : '')),
                'kasir_id'              => $userId,
                'user_id'               => $userId,
                'manager_otorisasi'     => $request->manager_otorisasi ?? 'Manajer Keuangan',
                'is_closed'             => false,
                'is_pulled_accounting'  => false,
                'status_tarik_akunting' => false,
            ]);

            // Tandai QR Pembayaran Faktur terkait sebagai DISETOR bila ada yang AKTIF
            $qrAktifFaktur = \App\Models\FakturQrPembayaran::where('no_faktur', $fakturNo)
                ->where('status', \App\Models\FakturQrPembayaran::STATUS_AKTIF)
                ->latest('id')
                ->first();
            if ($qrAktifFaktur) {
                try {
                    \App\Services\FakturQrService::tandaiDisetor($qrAktifFaktur->id, $userId, $kasMasuk->id);
                } catch (\Throwable $e) {
                    // Jangan gagalkan transaksi kasir bila status QR sudah disetor/berubah paralel
                }
            }

            // 4. OTOMATIS: Terbitkan Kas Keluar (KO) Penyeimbang Potongan Pajak & PPN
            $noBkkPajak = null;
            $kasKeluarPajak = null;
            if ($totalPotonganPajak > 0) {
                $noBkkPajak = KasKeluar::generateNoBkk('17');
                $uraianPajak = $isInstansiTax 
                    ? "Beban Pajak Instansi WAPU Faktur {$fakturNo} (DPP: Rp " . number_format($nilaiDpp, 0, ',', '.') . " | PPN {$ppnPctConfig}%: Rp " . number_format($potonganPpn, 0, ',', '.') . " | PPh 23: Rp " . number_format($potonganPph23, 0, ',', '.') . ")"
                    : "Beban Potongan Pajak / PPN Faktur {$fakturNo} ({$namaPembayar})";

                $namaPerkiraanPajak = $isInstansiTax
                    ? "Beban Potongan Pajak Instansi (PPN {$ppnPctConfig}% + PPh 23 2%)"
                    : 'Beban Potongan Pajak / PPN';

                $kasKeluarPajak = KasKeluar::create([
                    'no_bkk'                => $noBkkPajak,
                    'shift_id'              => $shift->id,
                    'tanggal_keluar'        => Carbon::today(),
                    'tgl_transaksi'         => Carbon::today(),
                    'no_bp_ref'             => $fakturNo,
                    'no_register_anggaran'  => 'TAX-' . Carbon::today()->format('Ymd') . '-' . str_pad((string) rand(1, 9999), 4, '0', STR_PAD_LEFT),
                    'kode_bagian'           => '17',
                    'kode_perkiraan'        => $akunPpnKeluaran['kode'],
                    'nama_perkiraan'        => $namaPerkiraanPajak,
                    'diberikan_kepada'      => 'KAS NEGARA / DINAS ' . strtoupper($namaPembayar),
                    'nama_penerima'         => 'KAS NEGARA / DINAS ' . strtoupper($namaPembayar),
                    'kategori_beban'        => 'pajak_instansi',
                    'kategori'              => 'umum',
                    'jumlah_keluar'         => $totalPotonganPajak,
                    'nominal_keluar'        => $totalPotonganPajak,
                    'metode_bayar'          => 'kas_fisik',
                    'is_tax_offset'         => true,
                    'is_kasbon'             => false,
                    'keterangan'            => $uraianPajak,
                    'kasir_id'              => $userId,
                    'user_id'               => $userId,
                    'is_closed'             => false,
                    'is_pulled_accounting'  => false,
                    'status_tarik_akunting' => false,
                ]);

                // Update total KO di shift
                $shift->total_ko += $totalPotonganPajak;
                $shift->total_keluar += $totalPotonganPajak;

                // Catat mutasi keluar di KasTransaksi (Treasury)
                KasTransaksi::catatMutasi(
                    'keluar',
                    'Potongan Pajak & PPN (WAPU/Instansi)',
                    $totalPotonganPajak,
                    "KO {$noBkkPajak} - {$uraianPajak}",
                    $kasKeluarPajak,
                    $userId,
                    Carbon::today()->toDateString()
                );
            }

            // 4b. Jika pembayaran via Transfer Bank / QRIS langsung dari klien (SOP BBM & Double-Entry KO-09):
            // Catat KO-09 Penyeimbang Mutasi Bank agar tidak menambah fisik uang tunai di laci kasir
            $akunBankTransfer = $acctService->resolveBankAccountByText($request->bank_tujuan, 'bank_bjb');
            $noBkkBank = null;
            if (in_array($request->metode_pembayaran, ['transfer', 'qris']) && $uangFisikDiterima > 0) {
                $noBkkBank = KasKeluar::generateNoBkk('09');
                $bankLabel = $request->bank_tujuan ?: \App\Models\SistemConfig::get('bank_utama_nama', 'Bank BJB');
                $uraianBank = "KO-09 Penyeimbang Setoran/Transfer Bank Langsung ({$bankLabel}) Faktur {$fakturNo} ({$namaPembayar}) [BBM]";

                $kasKeluarBank = KasKeluar::create([
                    'no_bkk'                => $noBkkBank,
                    'jenis_dokumen'         => 'BBM',
                    'shift_id'              => $shift->id,
                    'tanggal_keluar'        => Carbon::today(),
                    'tgl_transaksi'         => Carbon::today(),
                    'no_bp_ref'             => $fakturNo,
                    'no_register_anggaran'  => 'TRF-' . Carbon::today()->format('Ymd') . '-' . str_pad((string) rand(1, 9999), 4, '0', STR_PAD_LEFT),
                    'kode_bagian'           => '09',
                    'kode_perkiraan'        => $akunBankTransfer['kode'],
                    'nama_perkiraan'        => "Mutasi Transfer Langsung {$bankLabel}",
                    'diberikan_kepada'      => strtoupper($bankLabel),
                    'nama_penerima'         => strtoupper($bankLabel),
                    'kategori_beban'        => 'setor_bank',
                    'kategori'              => 'umum',
                    'jumlah_keluar'         => $uangFisikDiterima,
                    'nominal_keluar'        => $uangFisikDiterima,
                    'metode_bayar'          => 'transfer',
                    'is_tax_offset'         => false,
                    'is_kasbon'             => false,
                    'keterangan'            => $uraianBank,
                    'kasir_id'              => $userId,
                    'user_id'               => $userId,
                    'is_closed'             => false,
                    'is_pulled_accounting'  => false,
                    'status_tarik_akunting' => false,
                ]);

                $shift->total_ko += $uangFisikDiterima;
                $shift->total_keluar += $uangFisikDiterima;

                KasTransaksi::catatMutasi(
                    'keluar',
                    'Mutasi Penyeimbang Transfer Bank (' . $bankLabel . ')',
                    $uangFisikDiterima,
                    "KO {$noBkkBank} - {$uraianBank}",
                    $kasKeluarBank,
                    $userId,
                    Carbon::today()->toDateString()
                );
            }

            // 5. Update Shift Kasir (DOS Field Sync)
            $shift->total_ki += $nominalGross;
            $shift->total_masuk += $nominalGross;
            $shift->saldo_akhir_teoritis = $shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko;
            $shift->saldo_akhir_fisik = $shift->saldo_akhir_teoritis;
            $shift->save();

            // 6. Catat Mutasi Kas Masuk ke Buku Kas Treasury
            KasTransaksi::catatMutasi(
                'masuk',
                'Pelunasan Iklan ' . ucfirst($mediaType),
                $nominalGross,
                "KI {$noKuitansi} ({$jenisDokumen}) - Pelunasan Faktur {$fakturNo} ({$namaPembayar})" . ($isInstansiTax ? " [Dipotong Pajak Rp " . number_format($totalPotonganPajak, 0, ',', '.') . "]" : ''),
                $kasMasuk,
                $userId,
                Carbon::today()->toDateString()
            );

            // Payload untuk auto-popup modal cetak Kuitansi / BKM / BBM
            $cetakData = [
                'no_kuitansi'           => $noKuitansi,
                'no_bkm'                => $noKuitansi,
                'jenis_dokumen'         => $jenisDokumen,
                'is_cicilan'            => $isCicilan,
                'no_kuitansi_sementara' => $request->no_kuitansi_sementara ?? '-',
                'no_ko_bank'            => $noBkkBank,
                'kode_bagian'           => '01',
                'kode_perkiraan'        => $kodePerkiraan,
                'faktur'                => $fakturNo,
                'customer'              => $namaPembayar,
                'nominal'               => $nominalGross,
                'nominal_fisik'         => $uangFisikDiterima,
                'terbilang'             => self::terbilang($isInstansiTax ? $uangFisikDiterima : $nominalGross),
                'terbilang_gross'       => self::terbilang($nominalGross),
                'metode'                => strtoupper($request->metode_pembayaran),
                'bank'                  => $request->bank_tujuan ?? '-',
                'no_ref'                => $request->no_referensi_transfer ?? '-',
                'penagih'               => $request->petugas_inkaso ?? 'Kasir Langsung',
                'is_instansi_tax'       => $isInstansiTax,
                'dpp'                   => $nilaiDpp,
                'ppn'                   => $potonganPpn,
                'pph23'                 => $potonganPph23,
                'pajak'                 => $totalPotonganPajak,
                'no_bkk_pajak'          => $noBkkPajak,
                'sisa_piutang'          => $sisaPiutang,
                'status_bayar'          => $sisaPiutang <= 0 ? 'LUNAS' : 'CICILAN / SEBAGIAN',
                'tanggal'               => Carbon::now()->translatedFormat('d F Y, H:i'),
                'kasir'                 => Auth::user()->name ?? 'Kasir Kabar Priangan',
                'manager_otorisasi'     => $request->manager_otorisasi ?? 'Manajer Keuangan',
            ];

            $cetakBkkPajak = null;
            if ($totalPotonganPajak > 0 && $noBkkPajak) {
                $cetakBkkPajak = [
                    'no_bkk'         => $noBkkPajak,
                    'no_bp'          => $fakturNo,
                    'no_register'    => $kasKeluarPajak->no_register_anggaran ?? ('TAX-' . Carbon::today()->format('Ymd')),
                    'penerima'       => 'KAS NEGARA / DINAS ' . strtoupper($namaPembayar),
                    'divisi'         => 'Divisi Iklan',
                    'kode_bagian'    => '01',
                    'kode_perkiraan' => $akunPpnKeluaran['kode'],
                    'keperluan'      => $uraianPajak,
                    'metode'         => 'Potongan Faktur (Non-Fisik)',
                    'nominal'        => $totalPotonganPajak,
                    'terbilang'      => self::terbilang($totalPotonganPajak),
                    'approver'       => 'Sistem KAS / WAPU Instansi',
                    'kasir'          => Auth::user()->name ?? 'Kasir Kabar Priangan',
                    'tanggal'        => Carbon::now()->translatedFormat('d F Y, H:i'),
                ];
            }

            $taxInfoMsg = $totalPotonganPajak > 0
                ? " (Potongan Pajak/PPN sebesar Rp " . number_format($totalPotonganPajak, 0, ',', '.') . " telah otomatis masuk ke Kas Keluar [KO] Penyeimbang {$noBkkPajak})"
                : "";

            return redirect()->back()
                ->with('success', "Bukti Kas Masuk ({$noKuitansi}) untuk faktur {$fakturNo} sebesar Rp " . number_format($nominalGross, 0, ',', '.') . " berhasil disimpan!{$taxInfoMsg}")
                ->with('cetak_bkm', $cetakData)
                ->with('cetak_bkk_pajak', $cetakBkkPajak);
        });
    }

    /**
     * Setoran Sirkulasi Koran
     */
    public function penerimaanSirkulasi(Request $request)
    {
        $statusPiutang  = $request->input('status_piutang', 'belum_lunas');
        $bulanPilihan   = $request->input('bulan', Carbon::now()->format('Y-m'));
        $search         = trim((string) $request->input('search', ''));
        $kodeAgenFilter = trim((string) $request->input('kode_agen', ''));

        try {
            $carbonBulan = Carbon::parse($bulanPilihan . '-01');
        } catch (\Exception $e) {
            $bulanPilihan = Carbon::now()->format('Y-m');
            $carbonBulan = Carbon::parse($bulanPilihan . '-01');
        }

        $periodeLabel   = $carbonBulan->translatedFormat('F Y');
        $isCurrentMonth = ($bulanPilihan === Carbon::now()->format('Y-m'));
        $prevMonth      = $carbonBulan->copy()->subMonth()->format('Y-m');
        $nextMonth      = $carbonBulan->copy()->addMonth()->format('Y-m');

        // Ambil data agen dari database Master Agen Sirkulasi
        $agenQuery = Agen::query();
        if ($kodeAgenFilter !== '') {
            $agenQuery->where('kode_agen', 'like', "%{$kodeAgenFilter}%");
        }
        if ($search !== '') {
            $agenQuery->where(function ($q) use ($search) {
                $q->where('kode_agen', 'like', "%{$search}%")
                  ->orWhere('nama_agen', 'like', "%{$search}%")
                  ->orWhere('wilayah', 'like', "%{$search}%");
            });
        }
        $rawAgenList = $agenQuery->orderBy('kode_agen')->get();

        $year = (int) $carbonBulan->format('Y');
        $month = (int) $carbonBulan->format('m');
        $periodeStr = sprintf('%04d-%02d', $year, $month);

        // Batch-load faktur bulanan yang sudah resmi diposting ke Jurnal Umum (JP_S)
        $fakturBulananByAgen = \App\Models\JurnalUmum::applyPostedGlFilter(
            SirkulasiFakturBulanan::where('periode_bulan', $periodeStr),
            'sirkulasi_faktur_bulanans.no_faktur',
            'JP_S'
        )->get()->keyBy('agen_id');

        $agenIdByKode = Agen::select(['id', 'kode_agen'])
            ->get()
            ->mapWithKeys(fn ($a) => [strtolower((string) $a->kode_agen) => (int) $a->id])
            ->all();

        $allTransaksiBulan = KasMasuk::with(['agen', 'kasir'])
            ->where(function ($q) {
                $q->where('tipe_transaksi', 'sirkulasi')
                  ->orWhere('kode_bagian', '02');
            })
            ->where(function ($q) {
                $q->where('status_void', false)->orWhereNull('status_void');
            })
            ->where(function ($q) use ($year, $month) {
                $q->where(function ($sub) use ($year, $month) {
                    $sub->where('tahun_faktur_asal', $year)
                        ->where('bulan_faktur_asal', $month);
                })->orWhere(function ($sub) use ($year, $month) {
                    $sub->whereYear('tgl_transaksi', $year)
                        ->whereMonth('tgl_transaksi', $month);
                })->orWhere(function ($sub) use ($year, $month) {
                    $sub->whereYear('tanggal_terima', $year)
                        ->whereMonth('tanggal_terima', $month);
                });
            })
            ->orderBy('id', 'asc')
            ->get();

        // Hitung urutan pembayaran ke-N per agen agar riwayat cicilan (ke-1, ke-2, dst.) tampil jelas
        $seqCounter = [];
        foreach ($allTransaksiBulan as $km) {
            $resolvedAgenId = (in_array((string) $km->ref_type, ['agen_sirkulasi', ''], true) && $km->ref_id)
                ? (int) $km->ref_id
                : ($agenIdByKode[strtolower((string) ($km->kode_agen_ref ?? ''))] ?? null);

            $km->resolved_agen_id = $resolvedAgenId;
            $groupKey = $resolvedAgenId
                ? 'agen_' . $resolvedAgenId
                : 'ref_' . strtolower((string) ($km->kode_agen_ref ?: $km->no_faktur_ref ?: $km->nama_pembayar));

            $seqCounter[$groupKey] = ($seqCounter[$groupKey] ?? 0) + 1;
            $km->pembayaran_ke = $seqCounter[$groupKey];
        }

        $transaksiByAgenId = $allTransaksiBulan
            ->filter(fn ($km) => !empty($km->resolved_agen_id))
            ->groupBy('resolved_agen_id');

        // Hitung saldo piutang resmi per agen (hanya berubah setelah Akuntansi menarik kas masuk)
        $allProcessedAgens = $rawAgenList->map(function ($agen) use ($isCurrentMonth, $fakturBulananByAgen, $transaksiByAgenId) {
            $transaksiAgen = $transaksiByAgenId->get($agen->id, collect());
            $pulledTransaksiAgen = $transaksiAgen->filter(fn ($km) => (bool) $km->is_pulled_accounting)->sortByDesc('id');
            $unpulledTransaksiAgen = $transaksiAgen->filter(fn ($km) => !$km->is_pulled_accounting);
            $totalDisetorDitarik = (float) $pulledTransaksiAgen->sum(fn ($km) => $km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima);
            $totalBelumDitarikAgen = (float) $unpulledTransaksiAgen->sum(fn ($km) => $km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima);
            $lastPulledTransaksi = $pulledTransaksiAgen->first();

            $fakturBulanan = $fakturBulananByAgen->get($agen->id);

            if ($fakturBulanan) {
                $saldoPiutangBulan = (float) $fakturBulanan->sisa_piutang;
                $noFakturBulanan = $fakturBulanan->no_faktur;
            } elseif ($isCurrentMonth) {
                $saldoPiutangBulan = (float) $agen->saldo_piutang;
                $noFakturBulanan = null;
            } else {
                $saldoPiutangBulan = $lastPulledTransaksi ? (float) $lastPulledTransaksi->sisa_piutang : 0.0;
                $noFakturBulanan = null;
            }

            $agen->saldo_piutang_bulan   = $saldoPiutangBulan;
            $agen->total_setoran_bulan   = $totalDisetorDitarik;
            $agen->belum_ditarik_nominal = $totalBelumDitarikAgen;
            $agen->belum_ditarik_count   = $unpulledTransaksiAgen->count();
            $agen->transaksi_terakhir    = $lastPulledTransaksi;
            $agen->is_lunas_bulan        = ($saldoPiutangBulan <= 0);
            $agen->faktur_bulanan        = $fakturBulanan;
            $agen->no_faktur_bulanan     = $noFakturBulanan;

            return $agen;
        });

        // Filter riwayat pembayaran sesuai kode agen / pencarian jika diisi
        $riwayatPembayaran = $allTransaksiBulan->filter(function ($km) use ($kodeAgenFilter, $search) {
            if ($kodeAgenFilter !== '') {
                $kodeMatch = str_contains(strtolower((string) ($km->kode_agen_ref ?? $km->agen?->kode_agen ?? '')), strtolower($kodeAgenFilter));
                if (!$kodeMatch) {
                    return false;
                }
            }
            if ($search !== '') {
                $qLower = strtolower($search);
                $haystack = strtolower(implode(' ', [
                    (string) ($km->kode_agen_ref ?? ''),
                    (string) ($km->agen?->nama_agen ?? $km->nama_pembayar ?? $km->terima_dari ?? ''),
                    (string) ($km->agen?->wilayah ?? ''),
                    (string) ($km->no_kuitansi ?? ''),
                    (string) ($km->no_faktur_ref ?? ''),
                    (string) ($km->keterangan ?? ''),
                ]));
                if (!str_contains($haystack, $qLower)) {
                    return false;
                }
            }
            return true;
        })->sortByDesc('id')->values();

        $belumDitarikList = $riwayatPembayaran->filter(fn ($km) => !$km->is_pulled_accounting);
        $sudahDitarikList = $riwayatPembayaran->filter(fn ($km) => (bool) $km->is_pulled_accounting);

        $totalBelumDitarikCount = $belumDitarikList->count();
        $totalBelumDitarikNominal = (float) $belumDitarikList->sum(fn ($km) => $km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima);
        $totalSudahDitarikCount = $sudahDitarikList->count();
        $totalSudahDitarikNominal = (float) $sudahDitarikList->sum(fn ($km) => $km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima);

        // Hitung Ringkasan KPI sebelum filter status tagihan diterapkan
        $totalPlafon       = (float) $allProcessedAgens->sum('plafon_piutang');
        $totalPiutangBulan = (float) $allProcessedAgens->sum('saldo_piutang_bulan');
        $totalJatah        = (int) $allProcessedAgens->sum('jatah_default');

        // Terapkan Filter Status Tagihan: belum_lunas, lunas, semua
        if ($statusPiutang === 'belum_lunas') {
            $agenList = $allProcessedAgens->filter(fn ($a) => $a->saldo_piutang_bulan > 0);
        } elseif ($statusPiutang === 'lunas') {
            $agenList = $allProcessedAgens->filter(fn ($a) => $a->saldo_piutang_bulan <= 0);
        } else {
            $agenList = $allProcessedAgens;
        }

        $petugasInkasoList = User::whereIn('role', ['petugas_inkaso', 'penagih', 'sirkulasi', 'kasir'])
            ->orderBy('name')
            ->get();

        if ($petugasInkasoList->isEmpty() && Auth::check()) {
            $petugasInkasoList = collect([Auth::user()]);
        }

        $pendingInkasoSirkulasiCount = SetoranInkasoLapangan::where('status_approval', 'pending')
            ->whereNotNull('scanned_at')
            ->whereHas('faktur', fn ($q) => $q->where('kategori', 'sirkulasi'))
            ->count();

        $approvedInkasoSirkulasiCount = SetoranInkasoLapangan::where('status_approval', 'approved')
            ->whereHas('faktur', fn ($q) => $q->where('kategori', 'sirkulasi'))
            ->count();

        $scannedPendingBsk = SetoranInkasoLapangan::with(['faktur.customer', 'petugas', 'penugasan', 'kasir'])
            ->where('status_approval', 'pending')
            ->whereNotNull('scanned_at')
            ->orderByDesc('scanned_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($s) => $this->formatSetoranInkasoPayload($s))
            ->values();

        return view('pages.kasir.penerimaan.sirkulasi', compact(
            'agenList',
            'riwayatPembayaran',
            'scannedPendingBsk',
            'totalBelumDitarikCount',
            'totalBelumDitarikNominal',
            'totalSudahDitarikCount',
            'totalSudahDitarikNominal',
            'pendingInkasoSirkulasiCount',
            'approvedInkasoSirkulasiCount',
            'petugasInkasoList',
            'search',
            'kodeAgenFilter',
            'statusPiutang',
            'bulanPilihan',
            'periodeLabel',
            'isCurrentMonth',
            'prevMonth',
            'nextMonth',
            'totalPlafon',
            'totalPiutangBulan',
            'totalJatah'
        ));
    }

    /**
     * Halaman Khusus Riwayat Pembayaran Kas Masuk per Kode Agen Sirkulasi (View-Only).
     */
    public function riwayatSirkulasiAgen(Request $request, string $kodeAgen)
    {
        $cleanKode = trim(urldecode($kodeAgen));
        $agen = Agen::whereRaw('LOWER(kode_agen) = ?', [strtolower($cleanKode)])->firstOrFail();

        $bulanPilihan = trim((string) $request->input('bulan', 'semua'));
        $periodeLabel = 'Semua Periode';
        $year = null;
        $month = null;
        $fakturBulanan = null;

        if ($bulanPilihan !== '' && $bulanPilihan !== 'semua') {
            try {
                $carbonBulan = Carbon::parse($bulanPilihan . '-01');
                $bulanPilihan = $carbonBulan->format('Y-m');
                $periodeLabel = $carbonBulan->translatedFormat('F Y');
                $year = (int) $carbonBulan->format('Y');
                $month = (int) $carbonBulan->format('m');
                $fakturBulanan = SirkulasiFakturBulanan::where('periode_bulan', $bulanPilihan)
                    ->where('agen_id', $agen->id)
                    ->first();
            } catch (\Exception $e) {
                $bulanPilihan = 'semua';
            }
        } else {
            $bulanPilihan = 'semua';
        }

        $riwayatQuery = KasMasuk::with(['kasir'])
            ->where(function ($q) {
                $q->where('tipe_transaksi', 'sirkulasi')
                  ->orWhere('kode_bagian', '02');
            })
            ->where(function ($q) use ($agen) {
                $q->where('ref_id', $agen->id)
                  ->orWhereRaw('LOWER(kode_agen_ref) = ?', [strtolower((string) $agen->kode_agen)]);
            })
            ->where(function ($q) {
                $q->where('status_void', false)->orWhereNull('status_void');
            });

        if ($year !== null && $month !== null) {
            $riwayatQuery->where(function ($q) use ($year, $month) {
                $q->where(function ($sub) use ($year, $month) {
                    $sub->where('tahun_faktur_asal', $year)
                        ->where('bulan_faktur_asal', $month);
                })->orWhere(function ($sub) use ($year, $month) {
                    $sub->whereNull('bulan_faktur_asal')
                        ->where(function ($inner) use ($year, $month) {
                            $inner->whereYear('tgl_transaksi', $year)
                                  ->whereMonth('tgl_transaksi', $month);
                        });
                })->orWhere(function ($sub) use ($year, $month) {
                    $sub->whereYear('tanggal_terima', $year)
                        ->whereMonth('tanggal_terima', $month)
                        ->whereNull('tgl_transaksi');
                });
            });
        }

        $orderedAsc = $riwayatQuery->orderBy('id', 'asc')->get();
        $orderedAsc->each(function ($km, $index) {
            $km->pembayaran_ke = $index + 1;
        });

        $riwayatPembayaran = $orderedAsc->sortByDesc('id')->values();
        $belumDitarikList = $riwayatPembayaran->filter(fn ($km) => !$km->is_pulled_accounting);
        $sudahDitarikList = $riwayatPembayaran->filter(fn ($km) => (bool) $km->is_pulled_accounting);

        $totalBelumDitarikCount = $belumDitarikList->count();
        $totalBelumDitarikNominal = (float) $belumDitarikList->sum(fn ($km) => $km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima);
        $totalSudahDitarikCount = $sudahDitarikList->count();
        $totalSudahDitarikNominal = (float) $sudahDitarikList->sum(fn ($km) => $km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima);
        $totalPembayaranNominal = $totalBelumDitarikNominal + $totalSudahDitarikNominal;
        $saldoPiutangResmi = $fakturBulanan ? (float) $fakturBulanan->sisa_piutang : (float) $agen->saldo_piutang;

        return view('pages.kasir.penerimaan.sirkulasi-riwayat', compact(
            'agen',
            'fakturBulanan',
            'riwayatPembayaran',
            'bulanPilihan',
            'periodeLabel',
            'saldoPiutangResmi',
            'totalBelumDitarikCount',
            'totalBelumDitarikNominal',
            'totalSudahDitarikCount',
            'totalSudahDitarikNominal',
            'totalPembayaranNominal'
        ));
    }

    /**
     * Process Input Kas Masuk Sirkulasi Agen Koran.
     * Pembayaran kasir dicatat ke riwayat kas_masuks & shift kasir, sedangkan saldo piutang agen & faktur
     * tetap utuh hingga ditarik dan diposting oleh Divisi Akuntansi.
     */
    public function storePenerimaanSirkulasi(StorePenerimaanSirkulasiRequest $request)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        $validated = $request->validated();

        return DB::transaction(function () use ($request, $validated) {
            $shift = $this->getActiveShift();
            $nominalSetoran = (float) $validated['nominal_setoran'];
            $returEks = (int) ($validated['retur_eks'] ?? 0);
            $userId = Auth::id() ?? 1;

            // 1. Verifikasi data agen secara read-only tanpa memotong saldo piutang sebelum ditarik Akuntansi
            $agen = null;
            if (!empty($validated['agen_id'])) {
                $agen = Agen::lockForUpdate()->find($validated['agen_id']);
            }
            if (!$agen && !empty($validated['kode_agen'])) {
                $kodeInput = trim((string) $validated['kode_agen']);
                $agen = Agen::lockForUpdate()
                    ->where('kode_agen', $kodeInput)
                    ->orWhereRaw('LOWER(kode_agen) = ?', [strtolower($kodeInput)])
                    ->first();
            }
            if (!$agen) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Validasi Gagal: Data Agen tidak ditemukan. Harap masukkan kode agen yang valid.');
            }

            $pricing = app(\App\Services\AccountingService::class)->getSirkulasiPricing();
            $tarifRetur = (float) ($pricing['harga_eceran'] ?? $pricing['harga_langganan'] ?? 3000);
            $nilaiRetur = $returEks > 0 ? ($returEks * $tarifRetur) : (float) ($validated['nilai_retur'] ?? 0);
            $totalPengurang = $nominalSetoran + $nilaiRetur;

            $periodeInput = $request->input('periode_tagihan') ?: ($validated['periode'] ?? Carbon::now()->format('Y-m'));
            $tglTransaksi = ($periodeInput === Carbon::now()->format('Y-m'))
                ? Carbon::today()
                : Carbon::parse($periodeInput . '-01')->endOfMonth();

            $fakturBulanan = null;
            if (!empty($validated['no_faktur'])) {
                $fakturBulanan = SirkulasiFakturBulanan::where('no_faktur', $validated['no_faktur'])->first();
            }
            if (!$fakturBulanan) {
                $fakturBulanan = SirkulasiFakturBulanan::where('periode_bulan', $periodeInput)
                    ->where('agen_id', $agen->id)
                    ->first();
            }

            $saldoAwalPiutang = $fakturBulanan
                ? (float) $fakturBulanan->sisa_piutang
                : (float) $agen->saldo_piutang;

            $pendingUnpulledBefore = (float) KasMasuk::where('tipe_transaksi', 'sirkulasi')
                ->where(function ($q) use ($agen) {
                    $q->where('ref_id', $agen->id)
                      ->orWhere('kode_agen_ref', $agen->kode_agen);
                })
                ->where(function ($q) {
                    $q->where('status_void', false)->orWhereNull('status_void');
                })
                ->where(function ($q) {
                    $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting');
                })
                ->sum('jumlah_dibayar');

            $estimasiSisaPiutang = max(0, $saldoAwalPiutang - $pendingUnpulledBefore - $totalPengurang);

            // 2. Terbitkan Nomor Kuitansi Kas Masuk Format Asli DOS KAS.EXE (KI-02-YYYYMMXXXX - Urut Tahunan Lintas Bagian)
            $noKuitansi = KasMasuk::generateNoKuitansi('02');
            $acctService = app(\App\Services\AccountingService::class);
            $akunPiutangSirkulasi = $acctService->getMappedAccount('piutang_sirkulasi');
            $akunPpnKeluaran = $acctService->getMappedAccount('ppn_keluaran');
            $kodePerkiraan = $akunPiutangSirkulasi['kode'];
            $namaPerkiraan = $akunPiutangSirkulasi['nama'];

            $jenisDokumen = in_array($validated['metode_pembayaran'], ['transfer', 'qris'], true) ? 'BBM' : 'BKM';
            $isCicilan = ($estimasiSisaPiutang > 0 || $request->boolean('is_cicilan') || !empty($validated['no_kuitansi_sementara']));
            $periodeParts = explode('-', $periodeInput);
            $bulanFakturAsal = (int) ($validated['bulan_faktur_asal'] ?? ($periodeParts[1] ?? $tglTransaksi->month));
            $tahunFakturAsal = (int) ($validated['tahun_faktur_asal'] ?? ($periodeParts[0] ?? $tglTransaksi->year));

            // 3. Simpan ke kas_masuks (status belum ditarik akuntansi sehingga tabel piutang tetap utuh)
            $kasMasuk = KasMasuk::create([
                'no_kuitansi'           => $noKuitansi,
                'no_bkm'                => $noKuitansi,
                'jenis_dokumen'         => $jenisDokumen,
                'shift_id'              => $shift->id,
                'tanggal_terima'        => Carbon::today(),
                'tgl_transaksi'         => $tglTransaksi,
                'no_blanko'             => $validated['no_blanko'] ?? null,
                'kode_bagian'           => '02',
                'kode_perkiraan'        => $kodePerkiraan,
                'nama_perkiraan'        => $namaPerkiraan,
                'terima_dari'           => $agen->nama_agen,
                'nama_pembayar'         => $agen->nama_agen,
                'penagih_inkaso'        => $validated['penagih_inkaso'] ?? (Auth::user()->name ?? 'Kasir Langsung'),
                'no_faktur_ref'         => $fakturBulanan ? $fakturBulanan->no_faktur : ($validated['no_faktur'] ?? null),
                'bulan_faktur_asal'     => $bulanFakturAsal,
                'tahun_faktur_asal'     => $tahunFakturAsal,
                'kode_agen_ref'         => $agen->kode_agen,
                'kode_agen_input'       => $agen->kode_agen,
                'no_bapr_ref'           => $validated['no_bapr'] ?? null,
                'tipe_transaksi'        => 'sirkulasi',
                'ref_id'                => $agen->id,
                'ref_type'              => 'agen_sirkulasi',
                'metode_bayar'          => $validated['metode_pembayaran'],
                'bank_tujuan'           => $validated['bank_tujuan'] ?? null,
                'no_referensi_transfer' => $validated['no_referensi_transfer'] ?? null,
                'jumlah_tagihan'        => $saldoAwalPiutang,
                'total_tagihan'         => $saldoAwalPiutang,
                'potongan_pajak'        => (float) ($validated['potongan_pajak'] ?? 0),
                'potongan_retur'        => $nilaiRetur,
                'no_bapr'               => $validated['no_bapr'] ?? null,
                'jumlah_retur_eks'      => $returEks,
                'jumlah_diterima'       => $nominalSetoran,
                'jumlah_dibayar'        => $nominalSetoran,
                'sisa_piutang'          => $estimasiSisaPiutang,
                'status_bayar'          => $estimasiSisaPiutang <= 0 ? 'lunas' : 'cicilan',
                'status_pembayaran'     => $estimasiSisaPiutang <= 0 ? 'lunas' : 'sebagian',
                'is_cicilan'            => $isCicilan,
                'no_kuitansi_sementara' => $validated['no_kuitansi_sementara'] ?? null,
                'keterangan'            => !empty($validated['keterangan'])
                    ? $validated['keterangan']
                    : "Setoran Koran Agen ({$jenisDokumen}) {$agen->nama_agen} [{$agen->kode_agen}]" . (!empty($validated['no_kuitansi_sementara']) ? " [Ref KS: {$validated['no_kuitansi_sementara']}]" : '') . (!empty($validated['no_bapr']) ? " (Retur BAPR: {$validated['no_bapr']} - {$returEks} eks @ Rp" . number_format($tarifRetur, 0, ',', '.') . ")" : ''),
                'kasir_id'              => $userId,
                'user_id'               => $userId,
                'manager_otorisasi'     => $validated['manager_otorisasi'] ?? 'Manajer Keuangan',
                'is_closed'             => false,
                'is_pulled_accounting'  => false,
                'status_tarik_akunting' => false,
            ]);

            // 4. OTOMATIS: Terbitkan Kas Keluar (KO) Penyeimbang Potongan Pajak Sirkulasi jika ada
            $potonganPajak = (float) ($request->potongan_pajak ?? 0);
            $noBkkPajak = null;
            if ($potonganPajak > 0) {
                $noBkkPajak = KasKeluar::generateNoBkk('17');
                $kasKeluarPajak = KasKeluar::create([
                    'no_bkk'                => $noBkkPajak,
                    'jenis_dokumen'         => 'BKK',
                    'shift_id'              => $shift->id,
                    'tanggal_keluar'        => Carbon::today(),
                    'tgl_transaksi'         => Carbon::today(),
                    'no_bp_ref'             => $agen->kode_agen,
                    'no_register_anggaran'  => 'TAX-' . Carbon::today()->format('Ymd') . '-' . str_pad((string) rand(1, 9999), 4, '0', STR_PAD_LEFT),
                    'kode_bagian'           => '02', // Divisi Sirkulasi (Sesuai Sumber Setoran Sirkulasi)
                    'kode_perkiraan'        => $akunPpnKeluaran['kode'],
                    'nama_perkiraan'        => 'Beban Potongan Pajak Sirkulasi Koran',
                    'diberikan_kepada'      => 'KAS NEGARA / PAJAK AGEN ' . strtoupper($agen->nama_agen),
                    'nama_penerima'         => 'KAS NEGARA / PAJAK AGEN ' . strtoupper($agen->nama_agen),
                    'kategori_beban'        => 'pajak_instansi',
                    'kategori'              => 'umum',
                    'jumlah_keluar'         => $potonganPajak,
                    'nominal_keluar'        => $potonganPajak,
                    'metode_bayar'          => 'kas_fisik',
                    'is_tax_offset'         => true,
                    'is_kasbon'             => false,
                    'keterangan'            => "Beban Potongan Pajak Setoran Sirkulasi Agen {$agen->nama_agen} ({$agen->kode_agen}) [Ref: {$noKuitansi}]",
                    'kasir_id'              => $userId,
                    'user_id'               => $userId,
                    'is_closed'             => false,
                    'is_pulled_accounting'  => false,
                    'status_tarik_akunting' => false,
                ]);

                // Update total KO di shift
                $shift->total_ko += $potonganPajak;
                $shift->total_keluar += $potonganPajak;

                // Catat mutasi keluar di KasTransaksi (Treasury)
                KasTransaksi::catatMutasi(
                    'keluar',
                    'Potongan Pajak Sirkulasi Agen',
                    $potonganPajak,
                    "KO {$noBkkPajak} - Potongan Pajak Agen {$agen->nama_agen} ({$agen->kode_agen})",
                    $kasKeluarPajak,
                    $userId,
                    Carbon::today()->toDateString()
                );
            }

            // 4b. SOP BBM & Double-Entry KO-09 untuk Sirkulasi via Transfer Bank / QRIS
            $noBkkBank = null;
            if (in_array($request->metode_pembayaran, ['transfer', 'qris']) && $nominalSetoran > 0) {
                $noBkkBank = KasKeluar::generateNoBkk('09');
                $bankLabel = $request->bank_tujuan ?? 'Bank BJB';
                $uraianBank = "KO-09 Penyeimbang Setoran/Transfer Bank Sirkulasi ({$bankLabel}) Agen {$agen->nama_agen} ({$agen->kode_agen}) [BBM] [Ref: {$noKuitansi}]";
                $bankMapped = $acctService->resolveBankAccountByText($bankLabel, 'bank_bjb');

                $kasKeluarBank = KasKeluar::create([
                    'no_bkk'                => $noBkkBank,
                    'jenis_dokumen'         => 'BBM',
                    'shift_id'              => $shift->id,
                    'tanggal_keluar'        => Carbon::today(),
                    'tgl_transaksi'         => Carbon::today(),
                    'no_bp_ref'             => $agen->kode_agen,
                    'no_register_anggaran'  => 'TRF-' . Carbon::today()->format('Ymd') . '-' . str_pad((string) rand(1, 9999), 4, '0', STR_PAD_LEFT),
                    'kode_bagian'           => '09',
                    'kode_perkiraan'        => $bankMapped['kode'],
                    'nama_perkiraan'        => "Mutasi Transfer Sirkulasi {$bankLabel}",
                    'diberikan_kepada'      => strtoupper($bankLabel),
                    'nama_penerima'         => strtoupper($bankLabel),
                    'kategori_beban'        => 'setor_bank',
                    'kategori'              => 'umum',
                    'jumlah_keluar'         => $nominalSetoran,
                    'nominal_keluar'        => $nominalSetoran,
                    'metode_bayar'          => 'transfer',
                    'is_tax_offset'         => false,
                    'is_kasbon'             => false,
                    'keterangan'            => $uraianBank,
                    'kasir_id'              => $userId,
                    'user_id'               => $userId,
                    'is_closed'             => false,
                    'is_pulled_accounting'  => false,
                    'status_tarik_akunting' => false,
                ]);

                $shift->total_ko += $nominalSetoran;
                $shift->total_keluar += $nominalSetoran;

                KasTransaksi::catatMutasi(
                    'keluar',
                    'Mutasi Penyeimbang Transfer Bank Sirkulasi (' . $bankLabel . ')',
                    $nominalSetoran,
                    "KO {$noBkkBank} - {$uraianBank}",
                    $kasKeluarBank,
                    $userId,
                    Carbon::today()->toDateString()
                );
            }

            // 5. Update Shift Kasir (DOS Field Sync)
            $shift->total_ki += $nominalSetoran;
            $shift->total_masuk += $nominalSetoran;
            $shift->saldo_akhir_teoritis = $shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko;
            $shift->saldo_akhir_fisik = $shift->saldo_akhir_teoritis;
            $shift->save();

            // 6. Catat Mutasi Kas Masuk agar Kartu Piutang Agen & GL Akunting membaca mutasi ini
            KasTransaksi::catatMutasi(
                'masuk',
                'Setoran Sirkulasi Agen Koran',
                $nominalSetoran,
                "KI {$noKuitansi} ({$jenisDokumen}) - Setoran Agen {$agen->nama_agen} ({$agen->kode_agen})" . ($request->no_bapr ? " | Retur {$returEks} eks x Rp2.100 (Rp " . number_format($nilaiRetur, 0, ',', '.') . ")" : '') . ($potonganPajak > 0 ? " [Dipotong Pajak Rp " . number_format($potonganPajak, 0, ',', '.') . "]" : ''),
                $kasMasuk,
                $userId,
                Carbon::today()->toDateString()
            );

            // Data untuk cetak Tanda Terima Setoran Koran (Sesuai Arahan: Saldo Piutang Lama Tidak Ditampilkan)
            $cetakSirkulasi = [
                'no_kuitansi'           => $noKuitansi,
                'no_bkm'                => $noKuitansi,
                'jenis_dokumen'         => $jenisDokumen,
                'is_cicilan'            => $isCicilan,
                'no_kuitansi_sementara' => $request->no_kuitansi_sementara ?? '-',
                'no_ko_bank'            => $noBkkBank,
                'kode_bagian'           => '02',
                'kode_perkiraan'        => $kodePerkiraan,
                'kode_agen'             => $agen->kode_agen,
                'nama_agen'             => $agen->nama_agen,
                'wilayah'               => $agen->wilayah ?? 'Tasikmalaya',
                'nominal'               => $nominalSetoran,
                'terbilang'             => self::terbilang($nominalSetoran),
                'metode'                => strtoupper($request->metode_pembayaran),
                'bank'                  => $request->bank_tujuan ?? '-',
                'no_ref'                => $request->no_referensi_transfer ?? '-',
                'penagih'               => $request->penagih_inkaso ?? 'Kasir Langsung',
                'no_bapr'               => $request->no_bapr ?? '-',
                'retur_eks'             => $returEks,
                'nilai_retur'           => $nilaiRetur,
                'tanggal'               => Carbon::now()->translatedFormat('d F Y, H:i'),
                'kasir'                 => Auth::user()->name ?? 'Kasir Kabar Priangan',
                'manager_otorisasi'     => $request->manager_otorisasi ?? 'Manajer Keuangan',
            ];

            return redirect()->back()
                ->with('success', "Kas masuk setoran {$agen->nama_agen} ({$agen->kode_agen}) sebesar Rp " . number_format($nominalSetoran, 0, ',', '.') . " berhasil dicatat ke Riwayat Pembayaran ({$noKuitansi}). Saldo piutang pada tabel akan berubah setelah data ditarik oleh Akuntansi.")
                ->with('cetak_sirkulasi', $cetakSirkulasi)
                ->with('highlight_kas_masuk_id', $kasMasuk->id);
        });
    }

    /**
     * Penjualan Koran Sisa Cetak (Pendapatan Lain-lain / KI-14)
     * Pemisahan tegas: Bukan retur koran agen (BAPR Accounting),
     * melainkan kelebihan cetak oplah dari percetakan yang dijual tunai / kiloan ke pengepul.
     */
    public function penerimaanKoranSisa(Request $request)
    {
        $today = Carbon::today()->toDateString();
        $thisMonth = Carbon::now()->month;
        $thisYear = Carbon::now()->year;

        $search = $request->input('search');
        $tanggal = $request->input('tanggal');

        $coaKoranSisa = app(\App\Services\AccountingService::class)->getMappedAccount('penjualan_koran_sisa')['kode'];
        $kodeKoranSisaList = array_unique([$coaKoranSisa, '7.00.01.01.02', '7.00.02.01.02']);

        $query = KasMasuk::where('kode_bagian', '14')
            ->whereIn('kode_perkiraan', $kodeKoranSisaList)
            ->latest('id');

        if ($tanggal) {
            $query->whereDate('tanggal_terima', $tanggal);
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('no_kuitansi', 'like', "%{$search}%")
                  ->orWhere('terima_dari', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        $riwayatSisa = $query->paginate(15);

        $totalSisaBulanIni = (float) KasMasuk::where('kode_bagian', '14')
            ->whereIn('kode_perkiraan', $kodeKoranSisaList)
            ->whereMonth('tanggal_terima', $thisMonth)
            ->whereYear('tanggal_terima', $thisYear)
            ->sum('jumlah_dibayar');

        $totalSisaHariIni = (float) KasMasuk::where('kode_bagian', '14')
            ->whereIn('kode_perkiraan', $kodeKoranSisaList)
            ->whereDate('tanggal_terima', $today)
            ->sum('jumlah_dibayar');

        return view('pages.kasir.penerimaan.koran-sisa', compact(
            'riwayatSisa',
            'totalSisaBulanIni',
            'totalSisaHariIni',
            'search',
            'tanggal'
        ));
    }

    /**
     * Store Penjualan Koran Sisa Cetak (Format: KI-14-YYYYMMXXXX)
     */
    public function storePenerimaanKoranSisa(Request $request)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        $request->validate([
            'pembeli'         => 'required|string',
            'jenis_satuan'    => 'required|in:kg,eksemplar',
            'jumlah_satuan'   => 'required|numeric|min:0.1',
            'harga_per_satuan'=> 'required|numeric|min:1',
            'metode_bayar'    => 'required|string|in:tunai,transfer',
            'bank_tujuan'     => 'nullable|string',
            'no_blanko'       => 'nullable|string',
            'keterangan'      => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            $jumlahSatuan = (float) $request->input('jumlah_satuan');
            $hargaSatuan = (float) $request->input('harga_per_satuan');
            $nominalTotal = round($jumlahSatuan * $hargaSatuan, 2);
            $userId = Auth::id() ?? 1;

            $noKuitansi = KasMasuk::generateNoKuitansi('14');

            $satuanLabel = $request->jenis_satuan === 'kg' ? 'Kg' : 'Eks';
            $keteranganRinci = $request->keterangan 
                ?? "Penjualan sisa cetak koran lepas ({$jumlahSatuan} {$satuanLabel} @ Rp " . number_format($hargaSatuan, 0, ',', '.') . ") kepada {$request->pembeli}";

            $akunKoranSisa = app(\App\Services\AccountingService::class)->getMappedAccount('penjualan_koran_sisa');

            $kasMasuk = KasMasuk::create([
                'no_kuitansi'           => $noKuitansi,
                'no_bkm'                => $noKuitansi,
                'shift_id'              => $shift->id,
                'tanggal_terima'        => Carbon::today(),
                'tgl_transaksi'         => Carbon::today(),
                'no_blanko'             => $request->no_blanko,
                'kode_bagian'           => '14',
                'kode_perkiraan'        => $akunKoranSisa['kode'],
                'nama_perkiraan'        => $akunKoranSisa['nama'],
                'terima_dari'           => $request->pembeli,
                'nama_pembayar'         => $request->pembeli,
                'penagih_inkaso'        => 'Loket Kasir Tunai',
                'tipe_transaksi'        => 'tunai',
                'ref_id'                => null,
                'ref_type'              => 'sisa_cetak_pabrik',
                'metode_bayar'          => $request->metode_bayar,
                'bank_tujuan'           => $request->bank_tujuan,
                'jumlah_tagihan'        => $nominalTotal,
                'total_tagihan'         => $nominalTotal,
                'potongan_pajak'        => 0,
                'potongan_retur'        => 0,
                'jumlah_diterima'       => $nominalTotal,
                'jumlah_dibayar'        => $nominalTotal,
                'sisa_piutang'          => 0,
                'status_bayar'          => 'lunas',
                'status_pembayaran'     => 'lunas',
                'keterangan'            => $keteranganRinci,
                'kasir_id'              => $userId,
                'user_id'               => $userId,
                'is_closed'             => false,
                'is_pulled_accounting'  => false,
                'status_tarik_akunting' => false,
            ]);

            // Update Shift
            $shift->total_ki += $nominalTotal;
            $shift->total_masuk += $nominalTotal;
            $shift->saldo_akhir_teoritis = $shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko;
            $shift->saldo_akhir_fisik = $shift->saldo_akhir_teoritis;
            $shift->save();

            // Mutasi Treasury
            KasTransaksi::catatMutasi(
                'masuk',
                'Penjualan Koran Sisa Cetak (Pendapatan Lain-lain)',
                $nominalTotal,
                "KI {$noKuitansi} - Sisa Cetak {$jumlahSatuan} {$satuanLabel} ({$request->pembeli})",
                $kasMasuk,
                $userId,
                Carbon::today()->toDateString()
            );

            $cetakSisa = [
                'no_kuitansi'    => $noKuitansi,
                'no_bkm'         => $noKuitansi,
                'kode_bagian'    => '14',
                'kode_perkiraan' => '7.00.02.01.02',
                'pembeli'        => $request->pembeli,
                'rincian'        => "{$jumlahSatuan} {$satuanLabel} @ Rp " . number_format($hargaSatuan, 0, ',', '.'),
                'nominal'        => $nominalTotal,
                'terbilang'      => self::terbilang($nominalTotal),
                'metode'         => strtoupper($request->metode_bayar),
                'tanggal'        => Carbon::now()->translatedFormat('d F Y, H:i'),
                'kasir'          => Auth::user()->name ?? 'Kasir Kabar Priangan',
            ];

            return redirect()->back()
                ->with('success', "Bukti Kas Masuk ({$noKuitansi}) Penjualan Koran Sisa Cetak sebesar Rp " . number_format($nominalTotal, 0, ',', '.') . " berhasil dicatat!")
                ->with('cetak_sisa', $cetakSisa);
        });
    }

    /**
     * Penjualan Langsung / Tunai tanpa faktur tempo
     */
    public function penerimaanTunai(Request $request)
    {
        $today = Carbon::today()->toDateString();

        $recentTunai = KasMasuk::with('kasir')
            ->where(function ($q) {
                $q->whereIn('tipe_transaksi', ['tunai', 'koran_sisa', 'lainnya'])
                  ->orWhere('kode_bagian', '14');
            })
            ->latest('id')
            ->take(15)
            ->get();

        return view('pages.kasir.penerimaan.tunai', compact('recentTunai'));
    }

    /**
     * Process Penjualan Langsung & Koran Sisa / Eceran (KI-14)
     */
    public function storePenerimaanTunai(Request $request)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        $request->validate([
            'pembeli'          => 'required|string',
            'kategori'         => 'required|string',
            'keterangan'       => 'required|string',
            'jumlah'           => 'nullable|numeric|min:1',
            'jenis_satuan'     => 'nullable|string',
            'jumlah_satuan'    => 'nullable|numeric|min:0.1',
            'harga_per_satuan' => 'nullable|numeric|min:100',
            'metode'           => 'required|string',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            $volume = (float) $request->input('jumlah_satuan', 0);
            $hargaSatuan = (float) $request->input('harga_per_satuan', 0);
            $nominal = (float) $request->input('jumlah', 0);
            if ($nominal <= 0 && $volume > 0 && $hargaSatuan > 0) {
                $nominal = round($volume * $hargaSatuan);
            }
            if ($nominal <= 0) {
                return redirect()->back()->with('error', 'Nominal penerimaan harus lebih besar dari Rp 0.');
            }

            $userId = Auth::id() ?? 1;

            // Terbitkan Nomor Kuitansi Kas Masuk Format Asli DOS KAS.EXE (KI-14-YYYYMMXXXX)
            $noKuitansi = KasMasuk::generateNoKuitansi('14');

            $metodeBayar = match (strtolower($request->metode)) {
                'transfer qris', 'qris' => 'qris',
                'transfer bank', 'transfer' => 'transfer',
                default => 'tunai',
            };

            $isKoranSisa = str_contains(strtolower($request->kategori), 'koran sisa') || str_contains(strtolower($request->kategori), 'eceran');
            $satuanLabel = $request->input('jenis_satuan') === 'eksemplar' ? 'Eks' : 'Kg';
            $rincianKet = $request->keterangan;
            if ($isKoranSisa && $volume > 0 && $hargaSatuan > 0) {
                $rincianKet .= " ({$volume} {$satuanLabel} @ Rp " . number_format($hargaSatuan, 0, ',', '.') . ")";
            }

            $acctService = app(\App\Services\AccountingService::class);
            $akunKi14 = $isKoranSisa
                ? $acctService->getMappedAccount('penjualan_koran_sisa')
                : $acctService->getMappedAccount('pendapatan_lainnya');

            $kasMasuk = KasMasuk::create([
                'no_kuitansi'           => $noKuitansi,
                'no_bkm'                => $noKuitansi,
                'shift_id'              => $shift->id,
                'tanggal_terima'        => Carbon::today(),
                'tgl_transaksi'         => Carbon::today(),
                'kode_bagian'           => '14',
                'kode_perkiraan'        => $akunKi14['kode'],
                'nama_perkiraan'        => $akunKi14['nama'],
                'terima_dari'           => $request->pembeli,
                'nama_pembayar'         => $request->pembeli,
                'penagih_inkaso'        => 'Loket Kasir Tunai',
                'tipe_transaksi'        => 'tunai',
                'ref_id'                => null,
                'ref_type'              => $isKoranSisa ? 'koran_sisa' : 'penjualan_langsung',
                'metode_bayar'          => $metodeBayar,
                'bank_tujuan'           => null,
                'no_referensi_transfer' => null,
                'jumlah_tagihan'        => $nominal,
                'total_tagihan'         => $nominal,
                'potongan_pajak'        => 0,
                'potongan_retur'        => 0,
                'jumlah_diterima'       => $nominal,
                'jumlah_dibayar'        => $nominal,
                'sisa_piutang'          => 0,
                'status_bayar'          => 'lunas',
                'status_pembayaran'     => 'lunas',
                'keterangan'            => "[{$request->kategori}] {$rincianKet}",
                'kasir_id'              => $userId,
                'user_id'               => $userId,
                'is_closed'             => false,
                'is_pulled_accounting'  => false,
                'status_tarik_akunting' => false,
            ]);

            // Update Shift
            $shift->total_ki += $nominal;
            $shift->total_masuk += $nominal;
            $shift->saldo_akhir_teoritis = $shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko;
            $shift->saldo_akhir_fisik = $shift->saldo_akhir_teoritis;
            $shift->save();

            // Mutasi Treasury
            KasTransaksi::catatMutasi(
                'masuk',
                $isKoranSisa ? 'Pendapatan Koran Sisa & Eceran' : 'Penjualan Langsung / Tunai Kasir',
                $nominal,
                "KI {$noKuitansi} - {$request->kategori} ({$request->pembeli}): {$rincianKet}",
                $kasMasuk,
                $userId,
                Carbon::today()->toDateString()
            );

            $cetakTunai = [
                'no_kuitansi'=> $noKuitansi,
                'no_bkm'     => $noKuitansi,
                'kode_bagian'=> '14',
                'pembeli'    => $request->pembeli,
                'kategori'   => $request->kategori,
                'rincian'    => $rincianKet,
                'nominal'    => $nominal,
                'terbilang'  => self::terbilang($nominal),
                'metode'     => strtoupper($metodeBayar),
                'tanggal'    => Carbon::now()->translatedFormat('d F Y, H:i'),
                'kasir'      => Auth::user()->name ?? 'Kasir Kabar Priangan',
            ];

            return redirect()->back()
                ->with('success', "Kwitansi Kas Masuk ({$noKuitansi}) sebesar Rp " . number_format($nominal, 0, ',', '.') . " berhasil dicatat ke Kas Masuk!")
                ->with('cetak_tunai', $cetakTunai);
        });
    }

    /**
     * Alias Rute Voucher Pengeluaran -> Realisasi BP
     */
    public function voucherPengeluaran(Request $request)
    {
        return $this->realisasiBp($request);
    }

    public function storeVoucherPengeluaran(Request $request)
    {
        return $this->storeRealisasiBp($request);
    }

    /**
     * Realisasi Bukti Pengeluaran (BP) - BKK (Bukti Kas Keluar)
     */
    public function realisasiBp(Request $request)
    {
        $search = $request->input('search');
        $divisi = $request->input('divisi', 'semua');
        $periodeTipe = $request->input('periode_tipe', $request->has('tanggal') && !$request->has('periode_tipe') ? 'hari' : 'semua');
        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $bulan = $request->input('bulan', date('m'));
        $tahun = $request->input('tahun', date('Y'));

        $divisiList = [
            'iklan'     => 'Divisi Iklan',
            'sirkulasi' => 'Divisi Sirkulasi',
            'redaksi'   => 'Divisi Redaksi',
            'keuangan'  => 'Bidang Keuangan',
            'akuntansi' => 'Divisi Akuntansi',
            'umum'      => 'Divisi Umum & SDM',
            'pimpinan'  => 'Pimpinan / Direksi',
        ];

        $bpQuery = BuktiPengeluaran::with(['approver', 'disburser', 'kasKeluar']);

        if (!empty($divisi) && $divisi !== 'semua') {
            $bpQuery->whereRaw('LOWER(divisi) = ?', [strtolower($divisi)]);
        }

        if ($periodeTipe === 'hari' && !empty($tanggal)) {
            $bpQuery->where(function($q) use ($tanggal) {
                $q->whereDate('tanggal_pengajuan', $tanggal)
                  ->orWhereDate('dicairkan_at', $tanggal);
            });
        } elseif ($periodeTipe === 'bulan' && !empty($bulan) && !empty($tahun)) {
            $bpQuery->where(function($q) use ($bulan, $tahun) {
                $q->where(function($sub) use ($bulan, $tahun) {
                    $sub->whereYear('tanggal_pengajuan', $tahun)->whereMonth('tanggal_pengajuan', $bulan);
                })->orWhere(function($sub) use ($bulan, $tahun) {
                    $sub->whereYear('dicairkan_at', $tahun)->whereMonth('dicairkan_at', $bulan);
                });
            });
        } elseif ($periodeTipe === 'tahun' && !empty($tahun)) {
            $bpQuery->where(function($q) use ($tahun) {
                $q->whereYear('tanggal_pengajuan', $tahun)
                  ->orWhereYear('dicairkan_at', $tahun);
            });
        }

        if ($search) {
            $bpQuery->where(function($q) use ($search) {
                $q->where('no_bp', 'like', "%{$search}%")
                  ->orWhere('no_register_anggaran', 'like', "%{$search}%")
                  ->orWhere('pemohon', 'like', "%{$search}%")
                  ->orWhere('divisi', 'like', "%{$search}%")
                  ->orWhere('keperluan', 'like', "%{$search}%");
            });
        }

        $bpList = $bpQuery->orderByRaw("
            CASE status 
                WHEN 'approved' THEN 1 
                WHEN 'pending' THEN 2 
                WHEN 'dicairkan_kasir' THEN 3 
                WHEN 'rejected' THEN 4 
                ELSE 5 
            END ASC
        ")
            ->orderBy('id', 'desc')
            ->get();

        $saldoHutangPpn = app(\App\Services\AccountingService::class)->getSaldoHutangPpnIklan();

        return view('pages.kasir.pengeluaran.realisasi-bp', compact(
            'bpList',
            'search',
            'divisi',
            'divisiList',
            'tanggal',
            'periodeTipe',
            'bulan',
            'tahun',
            'saldoHutangPpn'
        ));
    }

    /**
     * Penyetoran Akumulasi Hutang PPN Iklan (KO-17 -> 2.00.03.01.01.00.01)
     */
    public function storeSetorPpn(Request $request)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        $request->validate([
            'nominal'      => 'required|numeric|min:1',
            'metode_bayar' => 'required|in:kas_fisik,transfer',
            'bank_tujuan'  => 'nullable|string',
            'no_ntpn'      => 'nullable|string|max:100',
            'keterangan'   => 'nullable|string|max:255',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            $nominal = (float) $request->input('nominal');
            $userId = Auth::id() ?? 1;
            $acctService = app(\App\Services\AccountingService::class);
            $akunPpn = $acctService->getMappedAccount('ppn_keluaran');
            $noBkk = KasKeluar::generateNoBkk('17');
            $isTransfer = $request->metode_bayar === 'transfer';

            $ket = trim((string) $request->keterangan) ?: ('Setoran Hutang PPN Iklan ke Kas Negara' . ($request->no_ntpn ? " (NTPN: {$request->no_ntpn})" : ''));

            $kasKeluar = KasKeluar::create([
                'no_bkk'                => $noBkk,
                'jenis_dokumen'         => $isTransfer ? 'BBK' : 'BKK',
                'shift_id'              => $shift->id,
                'tanggal_keluar'        => Carbon::today(),
                'tgl_transaksi'         => Carbon::today(),
                'no_bp_ref'             => $request->no_ntpn ?: $noBkk,
                'no_register_anggaran'  => 'PPN-' . Carbon::today()->format('Ymd') . '-' . str_pad((string) rand(1, 9999), 4, '0', STR_PAD_LEFT),
                'kode_bagian'           => '17',
                'kode_perkiraan'        => $akunPpn['kode'],
                'nama_perkiraan'        => $akunPpn['nama'],
                'diberikan_kepada'      => 'KAS NEGARA (DIREKTORAT JENDERAL PAJAK)',
                'nama_penerima'         => 'KAS NEGARA (DJP)',
                'kategori_beban'        => 'pajak_ppn',
                'kategori'              => 'umum',
                'jumlah_keluar'         => $nominal,
                'nominal_keluar'        => $nominal,
                'metode_bayar'          => $request->metode_bayar,
                'bank_tujuan'           => $isTransfer ? $request->bank_tujuan : null,
                'keterangan'            => $ket,
                'kasir_id'              => $userId,
                'user_id'               => $userId,
                'is_closed'             => false,
                'is_pulled_accounting'  => false,
                'status_tarik_akunting' => false,
            ]);

            if (!$isTransfer) {
                $shift->total_ko += $nominal;
                $shift->total_keluar += $nominal;
                $shift->saldo_akhir_teoritis = $shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko;
                $shift->saldo_akhir_fisik = $shift->saldo_akhir_fisik - $nominal;
                $shift->save();
            }

            KasTransaksi::catatMutasi(
                'keluar',
                'Setor Hutang PPN (KO-17)',
                $nominal,
                "KO {$noBkk} - {$ket}",
                $kasKeluar,
                $userId,
                Carbon::today()->toDateString()
            );

            return redirect()->back()->with('success', "Setoran Hutang PPN ({$noBkk}) sebesar Rp " . number_format($nominal, 0, ',', '.') . " berhasil diterbitkan dan siap diposting ke jurnal oleh Akuntansi.");
        });
    }

    /**
     * Process Realisasi BP (Release Cash / BKK)
     * Validasi:
     * - Hanya nomor BP berstatus 'approved' dan memiliki Nomor Register Anggaran (PR-...) yang dapat dicairkan!
     * - Validasi Budget Cap: Tolak input pencairan jika nominal melebihi sisa plafon anggaran (nominal_acc).
     * - Update BP terkait menjadi 'dicairkan_kasir', timestamp & nama kasir.
     */
    public function storeRealisasiBp(Request $request, $id = null)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        if ($id !== null && !$request->has('bp_id')) {
            $request->merge(['bp_id' => $id]);
        }

        $request->validate([
            'bp_id'          => 'required|integer',
            'nominal_cair'   => 'required|numeric|min:1',
            'penerima'       => 'required|string',
            'metode_bayar'   => 'required|string|in:kas_fisik,transfer,cek',
            'jenis_dokumen'  => 'nullable|string|in:BKK,BBK,BKKC',
            'no_dp'          => 'nullable|string',
            'no_pr'          => 'nullable|string',
            'no_po'          => 'nullable|string',
            'no_pum'         => 'nullable|string',
            'no_cek'         => 'nullable|string',
            'kode_bagian'    => 'nullable|string',
            'kode_perkiraan' => 'nullable|string',
            'kategori'       => 'nullable|string',
            'catatan'        => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            $nominalCair = (float) $request->input('nominal_cair');
            $userId = Auth::id() ?? 1;

            // 1. Lock BP Record & VALIDASI Status + Budget Cap + Validasi Bulan Ketat SOP
            $bp = BuktiPengeluaran::lockForUpdate()->findOrFail($request->bp_id);

            if ($bp->status !== 'approved') {
                return redirect()->back()->with('error', "Validasi Ditolak: Hanya Bukti Pengeluaran (BP) yang berstatus 'Approved' dari Divisi Anggaran/Pimpinan yang dapat dicairkan! Status BP saat ini: '{$bp->status}'.");
            }

            // SOP Validasi Bulan Ketat: Nomor register BP/DP di-reset setiap bulan (YYYYMMXXXX).
            // Jika DP/BP diterbitkan pada bulan lalu dan kas bulan lalu sudah ditutup, sistem kasir WAJIB MENOLAK pencairan BP beda bulan tersebut.
            if ($bp->tanggal_pengajuan) {
                $bpYm = Carbon::parse($bp->tanggal_pengajuan)->format('Ym');
                $activeYm = Carbon::today()->format('Ym');
                if ($bpYm !== $activeYm) {
                    $bulanBpLabel = Carbon::parse($bp->tanggal_pengajuan)->translatedFormat('F Y');
                    $bulanAktifLabel = Carbon::today()->translatedFormat('F Y');
                    return redirect()->back()->with('error', "Penolakan SOP Validasi Bulan Ketat: Dokumen DP/BP ({$bp->no_bp}) diterbitkan pada bulan {$bulanBpLabel} (berbeda dengan bulan kas aktif {$bulanAktifLabel}). Sesuai SOP Akuntansi, DP/BP lintas bulan yang telah tutup buku tidak dapat dicairkan dan wajib diajukan DP baru di bulan berjalan!");
                }
            }

            $plafonAnggaran = (float) (($bp->nominal_acc ?? 0) > 0 ? $bp->nominal_acc : $bp->nominal_pengajuan);
            if ($plafonAnggaran > 0 && $nominalCair > $plafonAnggaran) {
                return redirect()->back()->with('error', "Validasi Budget Cap Ditolak: Nominal pencairan (Rp " . number_format($nominalCair, 0, ',', '.') . ") melebihi plafon anggaran yang disetujui (Rp " . number_format($plafonAnggaran, 0, ',', '.') . ")!");
            }

            // Pastikan Nomor Register Anggaran (PR-YYYYMMDD-XXXX) telah diterbitkan
            if (empty($bp->no_register_anggaran) || !str_starts_with((string) $bp->no_register_anggaran, 'PR-')) {
                $bp->no_register_anggaran = BuktiPengeluaran::generateNoRegister();
                $bp->save();
            }

            // 2. Tentukan Kode Bagian secara dinamis dari Master Kode Bagian Kas & Terbitkan Nomor BKK (KO-BB-YYYYMMXXXX)
            $kodeBagian = $request->kode_bagian ?: (!empty($bp->kode_bagian) ? $bp->kode_bagian : \App\Models\KasBagianMaster::resolveKodeByDivisi($bp->divisi, '03'));
            $noBkk = KasKeluar::generateNoBkk($kodeBagian);
            $jenisDokumen = $request->input('jenis_dokumen') ?: (in_array($request->metode_bayar, ['transfer', 'cek']) ? 'BBK' : 'BKK');
            $noDp = $request->input('no_dp') ?: ($bp->no_dp ?? $bp->no_bp);
            $noPr = $request->input('no_pr') ?: ($bp->no_pr ?? $bp->no_register_anggaran);
            $noPo = $request->input('no_po') ?: $bp->no_po;
            $noPum = $request->input('no_pum') ?: $bp->no_pum;
            $noCek = $request->input('no_cek');

            $akunBidangFallback = null;
            if (empty($bp->kode_perkiraan)) {
                $akunBidangFallback = \App\Models\AkunPerkiraan::where('kode_bidang', $kodeBagian)
                    ->where('status_aktif', true)
                    ->where('is_header', false)
                    ->whereIn('kepala', [5, 6])
                    ->orderBy('kode_perkiraan')
                    ->first()
                    ?? \App\Models\AkunPerkiraan::where('status_aktif', true)
                        ->where('is_header', false)
                        ->where('kepala', 6)
                        ->orderBy('kode_perkiraan')
                        ->first();
            }

            $kodePerkiraan = $bp->kode_perkiraan ?: ($akunBidangFallback?->kode_perkiraan ?? app(\App\Services\AccountingService::class)->getMappedAccount('beban_admin_bank')['kode']);
            $namaPerkiraan = $bp->nama_perkiraan ?: ($akunBidangFallback?->nama_perkiraan ?? 'Beban Operasional ' . ucfirst($bp->divisi ?? 'Umum'));

            $kategoriBeban = $request->kategori ?? match ($kodeBagian) {
                '01'    => 'komisi_kh',
                '02'    => 'bbm_armada',
                '03'    => 'perlengkapan_rt',
                '06'    => 'redaksi',
                default => 'umum',
            };

            $kategoriStandar = match ($kategoriBeban) {
                'komisi_kh', 'insentif_ae', 'komisi_kh_insentif' => 'komisi_kh_insentif',
                'bbm_armada', 'operasional_bbm' => 'operasional_bbm',
                'redaksi' => 'redaksi',
                default => 'umum',
            };

            $refPengadaan = array_filter([
                $noDp ? "DP: {$noDp}" : null,
                $noPr ? "PR: {$noPr}" : null,
                $noPo ? "PO: {$noPo}" : null,
                $noPum ? "P-UM: {$noPum}" : null,
                $noCek ? "Cek/BG: {$noCek}" : null,
            ]);
            $refString = !empty($refPengadaan) ? ' [' . implode(' | ', $refPengadaan) . ']' : '';

            // 4. Simpan ke kas_keluars
            $kasKeluar = KasKeluar::create([
                'no_bkk'                => $noBkk,
                'jenis_dokumen'         => $jenisDokumen,
                'shift_id'              => $shift->id,
                'tanggal_keluar'        => Carbon::today(),
                'tgl_transaksi'         => Carbon::today(),
                'no_bp_ref'             => $bp->no_bp,
                'no_register_anggaran'  => $bp->no_register_anggaran,
                'no_dp'                 => $noDp,
                'no_pr'                 => $noPr,
                'no_po'                 => $noPo,
                'no_pum'                => $noPum,
                'kode_bagian'           => $kodeBagian,
                'kode_perkiraan'        => $kodePerkiraan,
                'nama_perkiraan'        => $namaPerkiraan,
                'diberikan_kepada'      => $request->penerima,
                'nama_penerima'         => $request->penerima,
                'kategori_beban'        => $kategoriBeban,
                'kategori'              => $kategoriStandar,
                'jumlah_keluar'         => $nominalCair,
                'nominal_keluar'        => $nominalCair,
                'metode_bayar'          => $request->metode_bayar,
                'no_cek'                => $noCek,
                'bp_id'                 => $bp->id,
                'keterangan'            => ($request->catatan ?? "Pencairan {$jenisDokumen} atas BP {$bp->no_bp} ({$bp->pemohon}): {$bp->keperluan}") . $refString,
                'kasir_id'              => $userId,
                'user_id'               => $userId,
                'is_closed'             => false,
                'is_pulled_accounting'  => false,
                'status_tarik_akunting' => false,
            ]);

            // 5. Update Status BP terkait menjadi 'dicairkan_kasir' beserta atribut Pengadaan, timestamp, dan nama kasir
            $bp->update([
                'no_dp'          => $noDp,
                'no_pr'          => $noPr,
                'no_po'          => $noPo,
                'no_pum'         => $noPum,
                'status'         => 'dicairkan_kasir',
                'dicairkan_oleh' => $userId,
                'dicairkan_at'   => Carbon::now(),
            ]);

            // Sinkronkan ke modul pengajuan_anggaran di Divisi Keuangan jika terhubung
            if ($bp->pengajuan_anggaran_id) {
                $pengajuan = PengajuanAnggaran::find($bp->pengajuan_anggaran_id);
                if ($pengajuan) {
                    $pengajuan->update([
                        'status'       => 'cair',
                        'cair_by'      => $userId,
                        'tanggal_cair' => Carbon::today()->toDateString(),
                    ]);
                }
            }

            // 6. Update Shift Kasir (DOS Field Sync)
            $shift->total_ko += $nominalCair;
            $shift->total_keluar += $nominalCair;
            $shift->saldo_akhir_teoritis = $shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko;
            $shift->saldo_akhir_fisik = $shift->saldo_akhir_teoritis;
            $shift->save();

            // 7. Catat Mutasi Kas Keluar Treasury
            KasTransaksi::catatMutasi(
                'keluar',
                "Realisasi {$jenisDokumen} Kasir (" . strtoupper($kategoriBeban) . ')',
                $nominalCair,
                "KO {$noBkk} ({$jenisDokumen}) - Pencairan BP {$bp->no_bp} [Reg: {$bp->no_register_anggaran}] kepada {$request->penerima} ({$bp->keperluan}){$refString}",
                $kasKeluar,
                $userId,
                Carbon::today()->toDateString()
            );

            // Payload untuk Cetak Bukti Kas Keluar (BKK / BBK)
            $cetakBkk = [
                'no_bkk'        => $noBkk,
                'jenis_dokumen' => $jenisDokumen,
                'no_bp'         => $bp->no_bp,
                'no_register'   => $bp->no_register_anggaran,
                'no_dp'         => $noDp ?? '-',
                'no_pr'         => $noPr ?? '-',
                'no_po'         => $noPo ?? '-',
                'no_pum'        => $noPum ?? '-',
                'no_cek'        => $noCek ?? '-',
                'kode_bagian'   => $kodeBagian,
                'kode_perkiraan'=> $kodePerkiraan,
                'nama_perkiraan'=> $namaPerkiraan,
                'divisi'        => strtoupper($bp->divisi),
                'penerima'      => $request->penerima,
                'keperluan'     => $bp->keperluan,
                'nominal'       => $nominalCair,
                'terbilang'     => self::terbilang($nominalCair),
                'metode'        => strtoupper($request->metode_bayar === 'kas_fisik' ? 'Kas Tunai / Fisik (BKK)' : 'Cek / Bank (BBK)'),
                'approver'      => $bp->approver->name ?? 'Manajer & Direksi',
                'tanggal'       => Carbon::now()->translatedFormat('d F Y, H:i'),
                'kasir'         => Auth::user()->name ?? 'Kasir Kabar Priangan',
            ];

            return redirect()->back()
                ->with('success', "Bukti {$jenisDokumen} ({$noBkk}) [Register: {$bp->no_register_anggaran}] untuk {$bp->no_bp} sebesar Rp " . number_format($nominalCair, 0, ',', '.') . " berhasil dicairkan!")
                ->with('cetak_bkk', $cetakBkk);
        });
    }

    /**
     * SOP Decision Node: Kembalikan / Tolak DP & BP dengan Catatan Penolakan
     * Jika Anggaran Tidak Tersedia atau DP Tidak Disetujui / Tidak Wajar,
     * berikan catatan penolakan dan kembalikan dokumen ke fungsi terkait (status: rejected).
     */
    public function tolakRealisasiBp(Request $request, $id)
    {
        $request->validate([
            'catatan_penolakan' => 'required|string|min:3',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $bp = BuktiPengeluaran::lockForUpdate()->findOrFail($id);

            if ($bp->status === 'dicairkan_kasir') {
                return redirect()->back()->with('error', "Dokumen BP ({$bp->no_bp}) sudah dicairkan dan tidak dapat ditolak!");
            }

            $bp->update([
                'status'            => 'rejected',
                'catatan_penolakan' => $request->catatan_penolakan,
            ]);

            if ($bp->pengajuan_anggaran_id) {
                $pengajuan = PengajuanAnggaran::find($bp->pengajuan_anggaran_id);
                if ($pengajuan) {
                    $pengajuan->update([
                        'status'          => 'ditolak',
                        'catatan_aproval' => 'Dikembalikan/Ditolak Kasir: ' . $request->catatan_penolakan,
                    ]);
                }
            }

            return redirect()->back()->with('success', "Dokumen DP/BP ({$bp->no_bp}) dikembalikan ke fungsi terkait ({$bp->divisi}) dengan catatan penolakan: '{$request->catatan_penolakan}'.");
        });
    }

    /**
     * Buku Kas & Tutup Shift Kasir
     */
    public function bukuKas(Request $request)
    {
        $today = Carbon::now()->translatedFormat('d F Y');
        $todayDate = Carbon::today()->toDateString();

        $activeShift = $this->getActiveShift();

        // Totals calculation hari ini dari database
        $totalPenerimaanIklan = (int) KasMasuk::whereDate('tgl_transaksi', $todayDate)
            ->where('tipe_transaksi', 'iklan')
            ->sum('jumlah_dibayar');

        $totalSetoranSirkulasi = (int) KasMasuk::whereDate('tgl_transaksi', $todayDate)
            ->where('tipe_transaksi', 'sirkulasi')
            ->sum('jumlah_dibayar');

        $totalPenjualanTunai = (int) KasMasuk::whereDate('tgl_transaksi', $todayDate)
            ->where('tipe_transaksi', 'tunai')
            ->sum('jumlah_dibayar');

        $totalKasMasuk = (int) KasMasuk::whereDate('tgl_transaksi', $todayDate)
            ->sum('jumlah_dibayar');

        $totalPengeluaranBp = (int) KasKeluar::whereDate('tgl_transaksi', $todayDate)
            ->sum('nominal_keluar');

        $saldoAwalShift = (int) $activeShift->saldo_awal_fisik;
        $saldoAkhirShift = $saldoAwalShift + $totalKasMasuk - $totalPengeluaranBp;
        $saldoFisikLaci = max(0, $saldoAkhirShift);

        // Mutasi Kas Shift Hari ini (Gabungan KasMasuk & KasKeluar)
        $mutasiShift = new Collection();

        $masuks = KasMasuk::whereDate('tgl_transaksi', $todayDate)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($masuks as $m) {
            $mutasiShift->push((object)[
                'waktu'    => $m->created_at ? $m->created_at->format('H:i') : '08:00',
                'jenis'    => 'Kas Masuk',
                'ref'      => $m->no_bkm,
                'kategori' => 'Setoran ' . ucfirst($m->tipe_transaksi),
                'uraian'   => $m->keterangan ?? "Penerimaan {$m->tipe_transaksi} dari {$m->nama_pembayar}",
                'masuk'    => (int) $m->jumlah_dibayar,
                'keluar'   => 0,
                'petugas'  => $m->penagih_inkaso ?? '-',
            ]);
        }

        $keluars = KasKeluar::whereDate('tgl_transaksi', $todayDate)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($keluars as $k) {
            $mutasiShift->push((object)[
                'waktu'    => $k->created_at ? $k->created_at->format('H:i') : '10:00',
                'jenis'    => 'Kas Keluar',
                'ref'      => $k->no_bkk,
                'kategori' => 'Realisasi BP (' . str_replace('_', ' ', $k->kategori) . ')',
                'uraian'   => $k->keterangan ?? "Pencairan dana kepada {$k->nama_penerima}",
                'masuk'    => 0,
                'keluar'   => (int) $k->nominal_keluar,
                'petugas'  => $k->nama_penerima,
            ]);
        }

        return view('pages.kasir.buku-kas.index', compact(
            'today',
            'activeShift',
            'saldoAwalShift',
            'totalKasMasuk',
            'totalPengeluaranBp',
            'saldoAkhirShift',
            'saldoFisikLaci',
            'totalPenerimaanIklan',
            'totalSetoranSirkulasi',
            'totalPenjualanTunai',
            'mutasiShift'
        ));
    }

    /**
     * Process Closing Shift Kasir (End Shift)
     * - Hitung saldo sistem vs saldo fisik, kunci shift menjadi 'ditutup'
     * - Kasbon gantung otomatis menjadi faktor penyeimbang kas fisik (Fisik Laci + Kasbon Gantung = Saldo Sistem)
     * - Tandai seluruh kas_masuk & kas_keluar pada shift tersebut menjadi siap_tarik_akunting / status_tarik_akunting = true
     */
    public function tutupKasir(Request $request)
    {
        $request->validate([
            'fisik_kas'            => 'required|numeric|min:0',
            'catatan_serah_terima' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            $shiftDate = $shift->tanggal_shift
                ? Carbon::parse($shift->tanggal_shift)->toDateString()
                : ($shift->tgl_shift ? Carbon::parse($shift->tgl_shift)->toDateString() : Carbon::today()->toDateString());

            if (in_array($shift->status, ['closed', 'ditutup'])) {
                $tglFmt = Carbon::parse($shiftDate)->format('d/m/Y');
                return redirect()->route('kasir.utilitas.buka-kas')
                    ->with('error', "Kas Harian tanggal {$tglFmt} sudah ditutup sebelumnya! Untuk membuka kembali kas, silakan ajukan persetujuan (ACC) Accounting.");
            }

            $totalMasuk = (float) KasMasuk::where('shift_id', $shift->id)->where('status_void', false)->sum('jumlah_dibayar');
            $totalKeluar = (float) KasKeluar::where('shift_id', $shift->id)->where('status_void', false)->sum('nominal_keluar');
            $saldoSistem = (float) ($shift->saldo_awal_fisik + $totalMasuk - $totalKeluar);
            $fisikKas = (float) $request->input('fisik_kas');
            $selisih = $fisikKas - $saldoSistem;

            // 1. Kunci Shift Kasir & Reset status Re-open agar terkunci kembali
            $shift->update([
                'tanggal_shift'        => $shiftDate,
                'tgl_shift'            => $shiftDate,
                'total_ki'             => $totalMasuk,
                'total_ko'             => $totalKeluar,
                'total_masuk'          => $totalMasuk,
                'total_keluar'         => $totalKeluar,
                'saldo_akhir_teoritis' => $saldoSistem,
                'saldo_akhir_fisik'    => $fisikKas,
                'total_kasbon_gantung' => 0,
                'selisih'              => $selisih,
                'selisih_kas'          => $selisih,
                'status'               => 'closed',
                'reopen_requested'     => false,
                'reopen_status'        => 'none',
                'closed_at'            => Carbon::now(),
                'catatan_serah_terima' => $request->input('catatan_serah_terima'),
            ]);

            // 2. Tandai seluruh kas_masuk & kas_keluar pada shift ini: is_closed = true & status_tarik_akunting = true
            KasMasuk::where('shift_id', $shift->id)->update([
                'is_closed'             => true,
                'status_tarik_akunting' => true,
            ]);
            KasKeluar::where('shift_id', $shift->id)->update([
                'is_closed'             => true,
                'status_tarik_akunting' => true,
            ]);

            if (Schema::hasTable('memo_unlocks')) {
                MemoUnlock::forDivision('kasir')
                    ->whereDate('tanggal_target', $shiftDate)
                    ->where('status', 'OPEN')
                    ->update([
                        'status'               => 'CLOSED',
                        'ditutup_kembali_pada' => Carbon::now(),
                    ]);
            }

            if (Schema::hasTable('audit_log_akuntansi')) {
                AuditLogAkuntansi::catat(
                    'TUTUP_KASIR',
                    'KASIR',
                    "Tutup Buku Kas tanggal {$shiftDate} oleh " . (Auth::user()->name ?? 'Kasir') . " (Masuk: Rp " . number_format($totalMasuk, 0, ',', '.') . ", Keluar: Rp " . number_format($totalKeluar, 0, ',', '.') . ")"
                );
            }

            $selisihFormat = number_format(abs($selisih), 0, ',', '.');
            $selisihLabel = $selisih == 0 ? 'Seimbang (Zero Difference / Balance)' : ($selisih > 0 ? "Surplus Kas (+Rp {$selisihFormat})" : "Defisit Kas (-Rp {$selisihFormat})");

            return redirect()->back()
                ->with('success', "Shift Kasir berhasil ditutup! Saldo Sistem: Rp " . number_format($saldoSistem, 0, ',', '.') . " | Fisik Laci: Rp " . number_format($fisikKas, 0, ',', '.') . " ({$selisihLabel}). Seluruh transaksi telah ditandai Siap Tarik Akunting untuk posting Jurnal & Buku Besar.")
                ->with('tutup_kas_berhasil', true)
                ->with('closing_summary', [
                    'fisik'    => 'Rp ' . number_format($fisikKas, 0, ',', '.'),
                    'teoritis' => 'Rp ' . number_format($saldoSistem, 0, ',', '.'),
                    'selisih'  => $selisihLabel,
                ]);
        });
    }

    /**
     * Koran Langganan Instansi / Dinas Pemerintah
     */
    public function penerimaanLangganan(Request $request)
    {
        $search = $request->input('search');
        $statusFilter = $request->input('status', 'all');

        $fakturRows = SirkulasiFakturBulanan::with('agen')
            ->when($search, function ($q) use ($search) {
                $q->where('nama_agen', 'like', "%{$search}%")
                  ->orWhere('kode_agen', 'like', "%{$search}%")
                  ->orWhere('no_faktur', 'like', "%{$search}%");
            })
            ->latest('periode_bulan')
            ->latest('id')
            ->take(50)
            ->get()
            ->map(function ($f) {
                return (object) [
                    'id'                => $f->id,
                    'no_pelanggan'      => $f->no_faktur,
                    'nama_instansi'     => $f->nama_agen,
                    'alamat'            => $f->agen?->alamat ?? ($f->wilayah ?: 'Tasikmalaya'),
                    'kontak'            => $f->agen?->telepon ?: '-',
                    'jumlah_eks'        => (int) $f->oplah_bersih,
                    'harga_per_eks'     => (float) $f->tarif_per_eks,
                    'periode'           => $f->periode_bulan ? Carbon::parse($f->periode_bulan . '-01')->translatedFormat('F Y') : '-',
                    'total_tagihan'     => (float) $f->total_tagihan_bersih,
                    'status_pembayaran' => ((float) $f->sisa_piutang <= 0 || $f->status_pembayaran === 'lunas') ? 'Lunas' : 'Belum Lunas',
                    'jatuh_tempo'       => $f->jatuh_tempo ? Carbon::parse($f->jatuh_tempo)->format('Y-m-d') : '-',
                ];
            });

        $langgananList = $fakturRows;

        if ($statusFilter !== 'all') {
            $langgananList = $langgananList->filter(function ($item) use ($statusFilter) {
                return strtolower($item->status_pembayaran) === strtolower($statusFilter);
            });
        }

        return view('pages.kasir.penerimaan.langganan', compact('langgananList', 'search', 'statusFilter'));
    }

    /**
     * Store Setoran Langganan Koran Instansi
     */
    public function storePenerimaanLangganan(Request $request)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        $request->validate([
            'no_pelanggan'      => 'required|string',
            'nama_instansi'     => 'required|string',
            'nominal_bayar'     => 'required|numeric|min:1',
            'metode_pembayaran' => 'required|string',
            'no_spk_po'         => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            $nominal = (float) $request->input('nominal_bayar');
            $userId = Auth::id() ?? 1;
            $noKuitansi = KasMasuk::generateNoKuitansi('02');
            $metode = str_contains(strtolower($request->metode_pembayaran), 'transfer') ? 'transfer' : 'tunai';

            $kasMasuk = KasMasuk::create([
                'no_kuitansi'           => $noKuitansi,
                'no_bkm'                => $noKuitansi,
                'shift_id'              => $shift->id,
                'tanggal_terima'        => Carbon::today(),
                'tgl_transaksi'         => Carbon::today(),
                'kode_bagian'           => '02',
                'kode_perkiraan'        => '1.00.04.01.01.00',
                'nama_perkiraan'        => 'Piutang Langganan Koran Instansi',
                'terima_dari'           => $request->nama_instansi,
                'nama_pembayar'         => $request->nama_instansi,
                'penagih_inkaso'        => 'Kolektor Langganan',
                'tipe_transaksi'        => 'sirkulasi',
                'ref_id'                => null,
                'ref_type'              => 'langganan_instansi',
                'metode_bayar'          => $metode,
                'jumlah_tagihan'        => $nominal,
                'total_tagihan'         => $nominal,
                'jumlah_diterima'       => $nominal,
                'jumlah_dibayar'        => $nominal,
                'sisa_piutang'          => 0,
                'status_bayar'          => 'lunas',
                'status_pembayaran'     => 'lunas',
                'keterangan'            => "Pelunasan Koran Langganan {$request->nama_instansi} ({$request->no_pelanggan})" . ($request->no_spk_po ? " SPK: {$request->no_spk_po}" : ''),
                'kasir_id'              => $userId,
                'user_id'               => $userId,
                'is_closed'             => false,
                'is_pulled_accounting'  => false,
                'status_tarik_akunting' => false,
            ]);

            $shift->total_ki += $nominal;
            $shift->total_masuk += $nominal;
            $shift->saldo_akhir_teoritis = $shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko;
            $shift->saldo_akhir_fisik = $shift->saldo_akhir_teoritis;
            $shift->save();

            KasTransaksi::catatMutasi(
                'masuk',
                'Setoran Koran Langganan Instansi',
                $nominal,
                "KI {$noKuitansi} - Pelunasan Langganan {$request->nama_instansi} ({$request->no_pelanggan})",
                $kasMasuk,
                $userId,
                Carbon::today()->toDateString()
            );

            return redirect()->back()->with('success', "Kwitansi Langganan Koran ({$noKuitansi}) untuk {$request->nama_instansi} sebesar Rp " . number_format($nominal, 0, ',', '.') . " berhasil diterbitkan!");
        });
    }

    /**
     * Setoran Kas Fisik ke Rekening Bank Perusahaan (Banking In)
     */
    public function setoranBank(Request $request)
    {
        $today = Carbon::today()->toDateString();
        $activeShift = $this->getActiveShift();

        $totalKasMasuk = (int) KasMasuk::where('status_void', false)->whereDate('tgl_transaksi', $today)->sum('jumlah_dibayar');
        $totalPengeluaranBp = (int) KasKeluar::where('status_void', false)
            ->whereDate('tgl_transaksi', $today)
            ->where('kategori_beban', '!=', 'setor_bank')
            ->sum('nominal_keluar');
        $saldoAwal = (int) $activeShift->saldo_awal_fisik;

        $setorBankRecords = KasKeluar::where('status_void', false)
            ->where('kategori_beban', 'setor_bank')
            ->where('metode_bayar', 'kas_fisik')
            ->latest('id')
            ->get();

        $totalSudahSetorBank = (int) $setorBankRecords->where('tanggal_keluar', Carbon::today())->sum('nominal_keluar');
        $kasFisikTersedia = max(0, ($saldoAwal + $totalKasMasuk - $totalPengeluaranBp) - $totalSudahSetorBank);

        $riwayatSetorBank = $setorBankRecords->map(function ($k) {
            return (object)[
                'id'           => $k->id,
                'no_referensi' => $k->no_bkk,
                'tanggal'      => $k->tanggal_keluar ? Carbon::parse($k->tanggal_keluar)->toDateString() : Carbon::today()->toDateString(),
                'waktu'        => $k->created_at ? $k->created_at->format('H:i') : '11:45',
                'bank_tujuan'  => $k->diberikan_kepada ?? 'Bank BJB Cabang Tasikmalaya',
                'penyetor'     => Auth::user()->name ?? 'Kasir Kabar Priangan',
                'nominal'      => (int) $k->nominal_keluar,
                'no_slip'      => $k->no_bp_ref ?? '-',
                'keterangan'   => $k->keterangan ?? 'Setor tunai kasir ke rekening giro bank',
                'status'       => 'Tervalidasi Teller',
            ];
        });

        return view('pages.kasir.pengeluaran.setoran-bank', compact('kasFisikTersedia', 'totalSudahSetorBank', 'riwayatSetorBank'));
    }

    /**
     * Store Setoran Kas ke Bank (KO-09 Setor Kas Tunai ke Bank)
     */
    public function storeSetoranBank(Request $request)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        $request->validate([
            'bank_tujuan'   => 'required|string',
            'nominal_setor' => 'required|numeric|min:1',
            'no_slip'       => 'required|string',
            'keterangan'    => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            $nominal = (float) $request->input('nominal_setor');
            $userId = Auth::id() ?? 1;
            $noBkk = KasKeluar::generateNoBkk('09');
            $acctService = app(\App\Services\AccountingService::class);
            $bankCoa = $acctService->resolveBankAccountByText($request->bank_tujuan, 'bank_bjb');

            $kasKeluar = KasKeluar::create([
                'no_bkk'                => $noBkk,
                'shift_id'              => $shift->id,
                'tanggal_keluar'        => Carbon::today(),
                'tgl_transaksi'         => Carbon::today(),
                'no_bp_ref'             => $request->no_slip,
                'no_register_anggaran'  => 'STB-' . Carbon::today()->format('Ymd') . '-' . str_pad((string) rand(1, 9999), 4, '0', STR_PAD_LEFT),
                'kode_bagian'           => '09',
                'kode_perkiraan'        => $bankCoa['kode'],
                'nama_perkiraan'        => $bankCoa['nama'],
                'diberikan_kepada'      => $request->bank_tujuan,
                'nama_penerima'         => $request->bank_tujuan,
                'kategori_beban'        => 'setor_bank',
                'kategori'              => 'umum',
                'jumlah_keluar'         => $nominal,
                'nominal_keluar'        => $nominal,
                'metode_bayar'          => 'kas_fisik',
                'is_tax_offset'         => false,
                'is_kasbon'             => false,
                'keterangan'            => $request->keterangan ?? "Setoran Kas Fisik Laci ke {$request->bank_tujuan} (Slip: {$request->no_slip})",
                'kasir_id'              => $userId,
                'user_id'               => $userId,
                'is_closed'             => false,
                'is_pulled_accounting'  => false,
                'status_tarik_akunting' => false,
            ]);

            $shift->total_ko += $nominal;
            $shift->total_keluar += $nominal;
            $shift->saldo_akhir_teoritis = $shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko;
            $shift->saldo_akhir_fisik = $shift->saldo_akhir_teoritis;
            $shift->save();

            KasTransaksi::catatMutasi(
                'keluar',
                'Setoran Kas Tunai ke Bank',
                $nominal,
                "KO {$noBkk} - Setor Tunai ke {$request->bank_tujuan} (Slip: {$request->no_slip})",
                $kasKeluar,
                $userId,
                Carbon::today()->toDateString()
            );

            return redirect()->back()->with('success', "Setoran Kas ke Bank ({$noBkk}) sebesar Rp " . number_format($nominal, 0, ',', '.') . " berhasil dicatat!");
        });
    }

    /**
     * Alias Rute Verifikasi Bilyet Giro / Cek -> Penerimaan Bank (KI-09)
     */
    public function verifikasiBilyet(Request $request)
    {
        return $this->penerimaanBank($request);
    }

    public function storeVerifikasiBilyet(Request $request)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        $request->validate([
            'no_bilyet' => 'required|string',
            'status'    => 'required|string',
        ]);

        $noBilyet = trim((string) $request->no_bilyet);
        $km = KasMasuk::where('no_referensi_transfer', $noBilyet)
            ->orWhere('no_kuitansi', $noBilyet)
            ->latest('id')
            ->first();

        if ($km) {
            $km->update([
                'keterangan' => trim((string) ($km->keterangan ?? '') . " [Verifikasi Bilyet: {$request->status} (" . Carbon::now()->format('d/m/Y H:i') . ")]"),
            ]);
            return redirect()->back()->with('success', "Status Bilyet Giro / Cek ({$noBilyet}) pada kuitansi {$km->no_kuitansi} berhasil diperbarui menjadi {$request->status}!");
        }

        return redirect()->back()->with('error', "Nomor Bilyet / Referensi ({$noBilyet}) tidak ditemukan pada riwayat penerimaan Kas/Bank.");
    }

    /**
     * Riwayat & Pratinjau Cetak Seluruh Dokumen Kasir (BKM, BKK, Kwitansi)
     */
    public function riwayatCetak(Request $request)
    {
        $search = $request->input('search');
        $jenisFilter = $request->input('jenis', 'all');
        $periodeTipe = $request->input('periode_tipe', $request->has('tanggal') && !$request->has('periode_tipe') ? 'hari' : 'semua');
        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $bulan = $request->input('bulan', date('m'));
        $tahun = $request->input('tahun', date('Y'));

        $dokumenList = new Collection();

        // 1. Kas Masuk (BKM)
        $masukQ = KasMasuk::with('kasir')->latest('id');
        if ($periodeTipe === 'hari' && !empty($tanggal)) {
            $masukQ->where(function($q) use ($tanggal) {
                $q->whereDate('tgl_transaksi', $tanggal)
                  ->orWhereDate('tanggal_terima', $tanggal);
            });
        } elseif ($periodeTipe === 'bulan' && !empty($bulan) && !empty($tahun)) {
            $masukQ->where(function($q) use ($bulan, $tahun) {
                $q->where(function($sub) use ($bulan, $tahun) {
                    $sub->whereYear('tgl_transaksi', $tahun)->whereMonth('tgl_transaksi', $bulan);
                })->orWhere(function($sub) use ($bulan, $tahun) {
                    $sub->whereYear('tanggal_terima', $tahun)->whereMonth('tanggal_terima', $bulan);
                });
            });
        } elseif ($periodeTipe === 'tahun' && !empty($tahun)) {
            $masukQ->where(function($q) use ($tahun) {
                $q->whereYear('tgl_transaksi', $tahun)
                  ->orWhereYear('tanggal_terima', $tahun);
            });
        }
        $masuks = $masukQ->take(50)->get();
        foreach ($masuks as $m) {
            $dokumenList->push((object)[
                'no_dokumen'        => $m->no_bkm ?? $m->no_kuitansi,
                'jenis'             => 'BKM ' . ucfirst($m->tipe_transaksi),
                'tanggal'           => $m->tgl_transaksi ? $m->tgl_transaksi->toDateString() : ($m->tanggal_terima ? Carbon::parse($m->tanggal_terima)->toDateString() : '-'),
                'penerima_pembayar' => $m->nama_pembayar ?? $m->terima_dari,
                'uraian'            => $m->keterangan ?? "Penerimaan {$m->tipe_transaksi}",
                'nominal'           => (int) ($m->jumlah_dibayar ?? $m->jumlah_diterima),
                'metode'            => strtoupper($m->metode_bayar) . ($m->bank_tujuan ? " ({$m->bank_tujuan})" : ''),
                'kasir'             => $m->kasir->name ?? 'Kasir Kabar Priangan',
            ]);
        }

        // 2. Kas Keluar (BKK)
        $keluarQ = KasKeluar::with(['kasir', 'buktiPengeluaran'])->latest('id');
        if ($periodeTipe === 'hari' && !empty($tanggal)) {
            $keluarQ->where(function($q) use ($tanggal) {
                $q->whereDate('tgl_transaksi', $tanggal)
                  ->orWhereDate('tanggal_keluar', $tanggal);
            });
        } elseif ($periodeTipe === 'bulan' && !empty($bulan) && !empty($tahun)) {
            $keluarQ->where(function($q) use ($bulan, $tahun) {
                $q->where(function($sub) use ($bulan, $tahun) {
                    $sub->whereYear('tgl_transaksi', $tahun)->whereMonth('tgl_transaksi', $bulan);
                })->orWhere(function($sub) use ($bulan, $tahun) {
                    $sub->whereYear('tanggal_keluar', $tahun)->whereMonth('tanggal_keluar', $bulan);
                });
            });
        } elseif ($periodeTipe === 'tahun' && !empty($tahun)) {
            $keluarQ->where(function($q) use ($tahun) {
                $q->whereYear('tgl_transaksi', $tahun)
                  ->orWhereYear('tanggal_keluar', $tahun);
            });
        }
        $keluars = $keluarQ->take(50)->get();
        foreach ($keluars as $k) {
            $dokumenList->push((object)[
                'no_dokumen'        => $k->no_bkk,
                'jenis'             => 'BKK Pengeluaran',
                'tanggal'           => $k->tgl_transaksi ? $k->tgl_transaksi->toDateString() : ($k->tanggal_keluar ? Carbon::parse($k->tanggal_keluar)->toDateString() : '-'),
                'penerima_pembayar' => $k->nama_penerima ?? $k->diberikan_kepada,
                'uraian'            => $k->keterangan ?? "Pencairan " . str_replace('_', ' ', $k->kategori ?? 'Operasional'),
                'nominal'           => (int) ($k->nominal_keluar ?? $k->jumlah_keluar),
                'metode'            => strtoupper($k->metode_bayar === 'kas_fisik' ? 'Kas Tunai' : 'Transfer'),
                'kasir'             => $k->kasir->name ?? 'Kasir Kabar Priangan',
            ]);
        }

        if ($search) {
            $dokumenList = $dokumenList->filter(function($doc) use ($search) {
                return str_contains(strtolower($doc->no_dokumen ?? ''), strtolower($search)) ||
                       str_contains(strtolower($doc->penerima_pembayar ?? ''), strtolower($search)) ||
                       str_contains(strtolower($doc->uraian ?? ''), strtolower($search));
            });
        }

        if ($jenisFilter !== 'all') {
            $dokumenList = $dokumenList->filter(function($doc) use ($jenisFilter) {
                return str_contains(strtolower($doc->jenis), strtolower($jenisFilter));
            });
        }

        return view('pages.kasir.riwayat.index', compact(
            'dokumenList',
            'search',
            'jenisFilter',
            'tanggal',
            'periodeTipe',
            'bulan',
            'tahun'
        ));
    }

    /**
     * Laporan Harian Kasir (LHK)
     */
    public function laporanHarian(Request $request)
    {
        $period = $this->resolvePeriodFilter($request, 'hari');
        $periodeTipe = $period['periode_tipe'];
        $tanggalPilihan = $period['tanggal'];
        $bulan = $period['bulan'];
        $tahun = $period['tahun'];

        $formatTanggal = $periodeTipe === 'hari'
            ? Carbon::parse($tanggalPilihan)->translatedFormat('l, d F Y')
            : $period['label'];

        $activeShift = $this->getActiveShift();
        $shiftInfo = $this->resolveShiftForPeriod($period, $activeShift);
        $saldoAwal = $shiftInfo['saldo_awal'];

        $kiQuery = $this->applyPeriodDateFilter(KasMasuk::where('status_void', false), 'tanggal_terima', $period);
        $koQuery = $this->applyPeriodDateFilter(KasKeluar::where('status_void', false), 'tanggal_keluar', $period);

        $totalKasMasuk = (float) (clone $kiQuery)->sum('jumlah_dibayar');
        $jumlahTransaksiKi = (int) (clone $kiQuery)->count();

        $totalPengeluaran = (float) (clone $koQuery)->sum('nominal_keluar');
        $jumlahTransaksiKo = (int) (clone $koQuery)->count();

        $saldoAkhir = ($saldoAwal + $totalKasMasuk) - $totalPengeluaran;

        return view('pages.kasir.laporan.harian', compact(
            'periodeTipe',
            'tanggalPilihan',
            'bulan',
            'tahun',
            'formatTanggal',
            'saldoAwal',
            'totalKasMasuk',
            'totalPengeluaran',
            'saldoAkhir',
            'jumlahTransaksiKi',
            'jumlahTransaksiKo'
        ));
    }

    /**
     * Mutasi Kas Bank Masuk (Jasa Giro / Transfer BJB - Bagian 14)
     */
    /**
     * Penarikan Kas Tunai Bank (Cek/Giro BJB & BCA - Bagian 09 / KI-09)
     * Kasir mencairkan uang tunai fisik dari giro bank perusahaan (BJB / BCA)
     * untuk mengisi brankas kas fisik kasir.
     */
    public function penerimaanBank(Request $request)
    {
        $search = $request->input('search');
        $bankFilter = $request->input('bank', 'all');
        $tanggal = $request->input('tanggal');

        $bankQuery = KasMasuk::where('kode_bagian', '09');

        if ($tanggal) {
            $bankQuery->whereDate('tanggal_terima', $tanggal);
        }

        if ($search) {
            $bankQuery->where(function($q) use ($search) {
                $q->where('no_kuitansi', 'like', "%{$search}%")
                  ->orWhere('terima_dari', 'like', "%{$search}%")
                  ->orWhere('no_referensi_transfer', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($bankFilter !== 'all') {
            $bankQuery->where('bank_tujuan', 'like', "%{$bankFilter}%");
        }

        $bankList = $bankQuery->latest('id')->paginate(15);

        $totalTarikBjbBulanIni = (float) KasMasuk::where('kode_bagian', '09')
            ->where('bank_tujuan', 'like', '%BJB%')
            ->whereMonth('tanggal_terima', Carbon::now()->month)
            ->whereYear('tanggal_terima', Carbon::now()->year)
            ->sum('jumlah_diterima');

        $totalTarikBcaBulanIni = (float) KasMasuk::where('kode_bagian', '09')
            ->where('bank_tujuan', 'like', '%BCA%')
            ->whereMonth('tanggal_terima', Carbon::now()->month)
            ->whereYear('tanggal_terima', Carbon::now()->year)
            ->sum('jumlah_diterima');

        $totalBankBulanIni = $totalTarikBjbBulanIni + $totalTarikBcaBulanIni;

        return view('pages.kasir.penerimaan.bank', compact(
            'bankList',
            'totalBankBulanIni',
            'totalTarikBjbBulanIni',
            'totalTarikBcaBulanIni',
            'search',
            'bankFilter',
            'tanggal'
        ));
    }

    /**
     * Store Penarikan Tunai Kas Bank (Format Asli DOS KAS.EXE: KI-09-YYYYMMXXXX)
     */
    public function storePenerimaanBank(Request $request)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        $request->validate([
            'bank_sumber'       => 'required|string|max:150',
            'no_cek_giro'       => 'required|string',
            'nominal'           => 'required|numeric|min:1',
            'penarik'           => 'nullable|string',
            'jenis_mutasi'      => 'nullable|in:tarik_tunai,transfer_klien',
            'no_blanko'         => 'nullable|string',
            'kode_perkiraan'    => 'nullable|string',
            'keterangan'        => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            $nominal = (float) $request->input('nominal');
            $userId = Auth::id() ?? 1;
            $kasirName = Auth::user()->name ?? 'Kasir Kabar Priangan';
            $penarikName = $request->input('penarik') ?: $kasirName;
            $jenisMutasi = $request->input('jenis_mutasi', 'tarik_tunai');
            $isTransferKlien = ($jenisMutasi === 'transfer_klien');

            $noKuitansi = KasMasuk::generateNoKuitansi('09');
            $bankSumber = $request->bank_sumber;
            $acctService = app(\App\Services\AccountingService::class);
            $resolvedBank = $acctService->resolveBankAccountByText($bankSumber, 'bank_bjb');
            $noRekeningBank = $resolvedBank['kode'];
            $kodePerkiraan = $request->kode_perkiraan ?: $resolvedBank['kode'];
            $namaPerkiraan = $isTransferKlien
                ? "Penerimaan Transfer Klien Langsung {$resolvedBank['nama']}"
                : "Penarikan Tunai Cek/Giro {$resolvedBank['nama']}";

            $kasMasuk = KasMasuk::create([
                'no_kuitansi'           => $noKuitansi,
                'no_bkm'                => $noKuitansi,
                'shift_id'              => $shift->id,
                'tanggal_terima'        => Carbon::today(),
                'tgl_transaksi'         => Carbon::today(),
                'no_blanko'             => $request->no_blanko,
                'kode_bagian'           => '09',
                'kode_perkiraan'        => $kodePerkiraan,
                'nama_perkiraan'        => $namaPerkiraan,
                'terima_dari'           => $isTransferKlien ? $penarikName : "{$bankSumber} Cabang Tasikmalaya (Giro: {$noRekeningBank})",
                'nama_pembayar'         => $isTransferKlien ? $penarikName : "{$bankSumber} Cabang Tasikmalaya (Giro: {$noRekeningBank})",
                'penagih_inkaso'        => $penarikName,
                'tipe_transaksi'        => 'bank',
                'metode_bayar'          => $isTransferKlien ? 'transfer' : 'tunai',
                'bank_tujuan'           => $bankSumber,
                'no_referensi_transfer' => $request->no_cek_giro,
                'jumlah_tagihan'        => $nominal,
                'total_tagihan'         => $nominal,
                'potongan_pajak'        => 0,
                'potongan_retur'        => 0,
                'jumlah_diterima'       => $nominal,
                'jumlah_dibayar'        => $nominal,
                'sisa_piutang'          => 0,
                'status_bayar'          => 'lunas',
                'status_pembayaran'     => 'lunas',
                'keterangan'            => $request->keterangan ?? ($isTransferKlien
                    ? "Transfer Bank Langsung Klien ({$penarikName}) Ref: {$request->no_cek_giro} ke {$bankSumber} ({$noRekeningBank})"
                    : "Penarikan Tunai Cek/Giro No. {$request->no_cek_giro} dari {$bankSumber} (Giro: {$noRekeningBank}) untuk Kas Operasional"),
                'kasir_id'              => $userId,
                'user_id'               => $userId,
                'is_closed'             => false,
                'is_pulled_accounting'  => false,
                'status_tarik_akunting' => false,
            ]);

            // Jika Transfer Langsung dari Klien ke Bank: buat KO Penyeimbang agar tidak menambah fisik uang tunai di laci kasir
            if ($isTransferKlien) {
                $noBkkBank = KasKeluar::generateNoBkk('09');
                $kasKeluarBank = KasKeluar::create([
                    'no_bkk'                => $noBkkBank,
                    'shift_id'              => $shift->id,
                    'tanggal_keluar'        => Carbon::today(),
                    'tgl_transaksi'         => Carbon::today(),
                    'no_bp_ref'             => $request->no_cek_giro,
                    'no_register_anggaran'  => 'TRF-' . Carbon::today()->format('Ymd') . '-' . str_pad((string) rand(1, 9999), 4, '0', STR_PAD_LEFT),
                    'kode_bagian'           => '09',
                    'kode_perkiraan'        => $kodePerkiraan,
                    'nama_perkiraan'        => "KO Penyeimbang Transfer Klien {$bankSumber}",
                    'diberikan_kepada'      => strtoupper($bankSumber),
                    'nama_penerima'         => strtoupper($bankSumber),
                    'kategori_beban'        => 'setor_bank',
                    'kategori'              => 'umum',
                    'jumlah_keluar'         => $nominal,
                    'nominal_keluar'        => $nominal,
                    'metode_bayar'          => 'transfer',
                    'is_tax_offset'         => false,
                    'is_kasbon'             => false,
                    'keterangan'            => "KO Penyeimbang Mutasi Bank Transfer Klien ({$penarikName}) ke {$bankSumber}",
                    'kasir_id'              => $userId,
                    'user_id'               => $userId,
                    'is_closed'             => false,
                    'is_pulled_accounting'  => false,
                    'status_tarik_akunting' => false,
                ]);

                $shift->total_ko += $nominal;
                $shift->total_keluar += $nominal;

                KasTransaksi::catatMutasi(
                    'keluar',
                    'KO Penyeimbang Transfer Bank (' . $bankSumber . ')',
                    $nominal,
                    "KO {$noBkkBank} - Mutasi Transfer Klien {$penarikName} ke {$bankSumber}",
                    $kasKeluarBank,
                    $userId,
                    Carbon::today()->toDateString()
                );
            }

            // Update Shift Kasir
            $shift->total_ki += $nominal;
            $shift->total_masuk += $nominal;
            $shift->saldo_akhir_teoritis = $shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko;
            $shift->saldo_akhir_fisik = $shift->saldo_akhir_teoritis;
            $shift->save();

            KasTransaksi::catatMutasi(
                'masuk',
                $isTransferKlien ? ('Transfer Klien ke ' . $bankSumber) : ('Penarikan Tunai Bank (' . $bankSumber . ')'),
                $nominal,
                "KI {$noKuitansi} - " . ($isTransferKlien ? "Transfer Klien {$penarikName}" : "Pencairan Cek/Giro {$request->no_cek_giro}") . " {$bankSumber}",
                $kasMasuk,
                $userId,
                Carbon::today()->toDateString()
            );

            $cetakBank = [
                'no_kuitansi'    => $noKuitansi,
                'no_bkm'         => $noKuitansi,
                'kode_bagian'    => '09',
                'kode_perkiraan' => $kodePerkiraan,
                'bank'           => "{$bankSumber} Cabang Tasikmalaya (Giro: {$noRekeningBank})",
                'no_cek'         => $request->no_cek_giro,
                'nominal'        => $nominal,
                'terbilang'      => self::terbilang($nominal),
                'tanggal'        => Carbon::now()->translatedFormat('d F Y, H:i'),
                'kasir'          => $kasirName,
            ];

            return redirect()->back()
                ->with('success', "Mutasi Kas Bank ({$noKuitansi}) {$bankSumber} sebesar Rp " . number_format($nominal, 0, ',', '.') . " berhasil dicatat!")
                ->with('cetak_bank', $cetakBank);
        });
    }

    /**
     * Pencairan Komisi Humas (KH ~20%) & Insentif Sales/AE (~10%) - Bagian 01
     */
    public function pengeluaranKomisi(Request $request)
    {
        $search = $request->input('search');
        $tanggal = $request->input('tanggal');

        // Faktur Iklan yang sudah lunas dan siap dicairkan komisinya (Cetak, Online, TV, Paket)
        $koranQuery = TransaksiKoran::where(function ($q) {
            $q->where('status_order', 'Lunas')
              ->orWhere('siap_cair_kh_insentif', true)
              ->orWhere('piutang_transaksikoran', '<=', 0);
        });
        $onlineQuery = TransaksiOnline::where('piutang_transaksionline', '<=', 0);
        $tvQuery = TransaksiPriangan::where('piutang_transaksipriangan', '<=', 0);
        $paketQuery = \App\Models\PaketIklan::where(function ($q) {
            $q->where('status_order', 'Lunas')
              ->orWhere('piutang', '<=', 0);
        });

        if ($tanggal) {
            $koranQuery->where(fn ($q) => $q->whereDate('tanggalmuatkoran', $tanggal)->orWhereDate('created_at', $tanggal));
            $onlineQuery->where(fn ($q) => $q->whereDate('tanggal_muatiklanonline', $tanggal)->orWhereDate('created_at', $tanggal));
            $tvQuery->where(fn ($q) => $q->whereDate('tanggal_muatiklanpriangan', $tanggal)->orWhereDate('created_at', $tanggal));
            $paketQuery->where(fn ($q) => $q->whereDate('tanggal_transaksi', $tanggal)->orWhereDate('created_at', $tanggal));
        }

        if ($search) {
            $koranQuery->where(fn ($q) => $q->where('nofakturkoran', 'like', "%{$search}%")->orWhere('nama_pemasangkoran', 'like', "%{$search}%")->orWhere('sales_iklankoran', 'like', "%{$search}%"));
            $onlineQuery->where(fn ($q) => $q->where('nofakturonline', 'like', "%{$search}%")->orWhere('nama_pemasangonline', 'like', "%{$search}%")->orWhere('sales_iklanonline', 'like', "%{$search}%"));
            $tvQuery->where(fn ($q) => $q->where('nofakturpriangan', 'like', "%{$search}%")->orWhere('nama_pemasangpriangan', 'like', "%{$search}%")->orWhere('sales_iklanpriangan', 'like', "%{$search}%"));
            $paketQuery->where(fn ($q) => $q->where('nofaktur_paket', 'like', "%{$search}%")->orWhere('nama_pemasang', 'like', "%{$search}%")->orWhere('sales_nama', 'like', "%{$search}%"));
        }

        $fakturLunas = collect()
            ->concat($koranQuery->latest()->take(20)->get()->map(function ($f) {
                $sub = (float) ($f->subtotal ?? $f->totaltagihan_transaksikoran ?? $f->jumlahbayar_transaksikoran ?? 0);
                $f->kanal_label = 'Cetak';
                $f->no_faktur_tampil = $f->nofakturkoran;
                $f->nama_pemasang_tampil = $f->nama_pemasangkoran;
                $f->sales_tampil = $f->sales_iklankoran ?: 'Direct Sales';
                $f->subtotal_tampil = $sub;
                $f->kh_nominal_tampil = (float) ($f->komisi_transaksikoran > 0 ? $f->komisi_transaksikoran : round($sub * 0.20));
                $f->ae_nominal_tampil = (float) ($f->insentif_transaksikoran > 0 ? $f->insentif_transaksikoran : round($sub * 0.10));
                $f->penerima_kh_tampil = $f->komisioner ?: ($f->nama_pic ?: 'Mitra Humas Terkait');
                return $f;
            }))
            ->concat($onlineQuery->latest()->take(15)->get()->map(function ($f) {
                $sub = (float) ($f->subtotal ?? $f->totaltagihan_transaksionline ?? $f->jumlahbayar_transaksionline ?? 0);
                $f->kanal_label = 'Online';
                $f->no_faktur_tampil = $f->nofakturonline;
                $f->nama_pemasang_tampil = $f->nama_pemasangonline;
                $f->sales_tampil = $f->sales_iklanonline ?: 'Direct Sales';
                $f->subtotal_tampil = $sub;
                $f->kh_nominal_tampil = (float) (($f->komisi_nominal ?? 0) > 0 ? $f->komisi_nominal : round($sub * 0.20));
                $f->ae_nominal_tampil = (float) (($f->insentif_nominal ?? 0) > 0 ? $f->insentif_nominal : round($sub * 0.10));
                $f->penerima_kh_tampil = $f->nama_pic ?? 'Mitra Humas Terkait';
                return $f;
            }))
            ->concat($tvQuery->latest()->take(15)->get()->map(function ($f) {
                $sub = (float) ($f->subtotal ?? $f->totaltagihan_transaksipriangan ?? $f->jumlahbayar_transaksipriangan ?? 0);
                $f->kanal_label = 'TV';
                $f->no_faktur_tampil = $f->nofakturpriangan;
                $f->nama_pemasang_tampil = $f->nama_pemasangpriangan;
                $f->sales_tampil = $f->sales_iklanpriangan ?: 'Direct Sales';
                $f->subtotal_tampil = $sub;
                $f->kh_nominal_tampil = (float) (($f->komisi_nominal ?? 0) > 0 ? $f->komisi_nominal : round($sub * 0.20));
                $f->ae_nominal_tampil = (float) (($f->insentif_nominal ?? 0) > 0 ? $f->insentif_nominal : round($sub * 0.10));
                $f->penerima_kh_tampil = $f->nama_pic ?? 'Mitra Humas Terkait';
                return $f;
            }))
            ->concat($paketQuery->latest()->take(15)->get()->map(function ($f) {
                $sub = (float) ($f->total_tagihan ?? $f->jumlah_bayar ?? 0);
                $f->kanal_label = 'Paket';
                $f->no_faktur_tampil = $f->nofaktur_paket;
                $f->nama_pemasang_tampil = $f->nama_pemasang;
                $f->sales_tampil = $f->sales_nama ?: 'Direct Sales';
                $f->subtotal_tampil = $sub;
                $f->kh_nominal_tampil = round($sub * 0.20);
                $f->ae_nominal_tampil = round($sub * 0.10);
                $f->penerima_kh_tampil = 'Mitra Humas Terkait';
                return $f;
            }))
            ->take(30)
            ->values();

        // Riwayat Pencairan Komisi (KO)
        $riwayatKomisiQ = KasKeluar::whereIn('kode_bagian', ['01', '21'])
            ->whereIn('kategori_beban', ['komisi_kh', 'insentif_ae']);
        if ($tanggal) {
            $riwayatKomisiQ->whereDate('tanggal_keluar', $tanggal);
        }
        $riwayatKomisi = $riwayatKomisiQ->latest('id')
            ->take(15)
            ->get();

        $accountingSvc = app(\App\Services\AccountingService::class);
        $coaKomisi = $accountingSvc->getMappedAccount('beban_komisi_humas');
        $coaInsentif = $accountingSvc->getMappedAccount('beban_insentif_sales');

        return view('pages.kasir.pengeluaran.komisi', compact('fakturLunas', 'riwayatKomisi', 'search', 'tanggal', 'coaKomisi', 'coaInsentif'));
    }

    /**
     * Store Pencairan Komisi KH & Insentif AE (Format: KO-YYYYMMXXXX)
     */
    public function storePengeluaranKomisi(Request $request)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        $request->validate([
            'faktur_ref'    => 'required|string',
            'jenis_komisi'  => 'required|string|in:komisi_kh,insentif_ae',
            'penerima'      => 'required|string',
            'nominal'       => 'required|numeric|min:1',
            'keterangan'    => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            $nominal = (float) $request->input('nominal');
            $userId = Auth::id() ?? 1;

            // Validasi Faktur Iklan (Cetak, Online, TV, Paket): wajib sudah Lunas & nominal tidak melebihi nilai faktur
            $kodeBagian = '01';
            $fakturKoran = TransaksiKoran::where('nofakturkoran', $request->faktur_ref)->first();
            if ($fakturKoran) {
                if ((float) $fakturKoran->piutang_transaksikoran > 0 && !$fakturKoran->siap_cair_kh_insentif) {
                    return redirect()->back()->with('error', "Validasi Ditolak: Faktur {$request->faktur_ref} belum lunas! Komisi hanya dapat dicairkan untuk faktur yang sudah Lunas.");
                }
                if ((float) $fakturKoran->totaltagihan_transaksikoran > 0 && $nominal > (float) $fakturKoran->totaltagihan_transaksikoran) {
                    return redirect()->back()->with('error', "Validasi Plafon Ditolak: Nominal komisi melebihi nilai total tagihan faktur {$request->faktur_ref}!");
                }
            } elseif ($fakturOnline = TransaksiOnline::where('nofakturonline', $request->faktur_ref)->first()) {
                $kodeBagian = '21';
                if ((float) $fakturOnline->piutang_transaksionline > 0) {
                    return redirect()->back()->with('error', "Validasi Ditolak: Faktur Online {$request->faktur_ref} belum lunas!");
                }
                if ((float) $fakturOnline->totaltagihan_transaksionline > 0 && $nominal > (float) $fakturOnline->totaltagihan_transaksionline) {
                    return redirect()->back()->with('error', "Validasi Plafon Ditolak: Nominal komisi melebihi nilai total tagihan faktur {$request->faktur_ref}!");
                }
            } elseif ($fakturTv = TransaksiPriangan::where('nofakturpriangan', $request->faktur_ref)->first()) {
                if ((float) $fakturTv->piutang_transaksipriangan > 0) {
                    return redirect()->back()->with('error', "Validasi Ditolak: Faktur TV {$request->faktur_ref} belum lunas!");
                }
                if ((float) $fakturTv->totaltagihan_transaksipriangan > 0 && $nominal > (float) $fakturTv->totaltagihan_transaksipriangan) {
                    return redirect()->back()->with('error', "Validasi Plafon Ditolak: Nominal komisi melebihi nilai total tagihan faktur {$request->faktur_ref}!");
                }
            } elseif ($fakturPaket = \App\Models\PaketIklan::where('nofaktur_paket', $request->faktur_ref)->first()) {
                if ((float) $fakturPaket->piutang > 0 && strtolower((string) $fakturPaket->status_order) !== 'lunas') {
                    return redirect()->back()->with('error', "Validasi Ditolak: Faktur Paket {$request->faktur_ref} belum lunas!");
                }
                if ((float) $fakturPaket->total_tagihan > 0 && $nominal > (float) $fakturPaket->total_tagihan) {
                    return redirect()->back()->with('error', "Validasi Plafon Ditolak: Nominal komisi melebihi nilai total tagihan faktur {$request->faktur_ref}!");
                }
            }

            $noBkk = KasKeluar::generateNoBkk();

            $labelKomisi = $request->jenis_komisi === 'komisi_kh' ? 'Komisi Humas (KH)' : 'Insentif Sales / AE';
            $accountingSvc = app(\App\Services\AccountingService::class);
            $mappedKey = $request->jenis_komisi === 'komisi_kh' ? 'beban_komisi_humas' : 'beban_insentif_sales';
            $mappedCoa = $accountingSvc->getMappedAccount($mappedKey);
            $akunCoa = \App\Models\AkunPerkiraan::where('kode_perkiraan', $mappedCoa['kode'])
                ->where('kode_bidang', $kodeBagian)
                ->first()
                ?? \App\Models\AkunPerkiraan::where('kode_perkiraan', $mappedCoa['kode'])->first();

            $kasKeluar = KasKeluar::create([
                'no_bkk'                => $noBkk,
                'shift_id'              => $shift->id,
                'tanggal_keluar'        => Carbon::today(),
                'tgl_transaksi'         => Carbon::today(),
                'no_bp_ref'             => $request->faktur_ref,
                'no_register_anggaran'  => 'PR-' . Carbon::today()->format('Ymd') . '-' . str_pad((string) rand(1, 9999), 4, '0', STR_PAD_LEFT),
                'kode_bagian'           => $kodeBagian,
                'kode_perkiraan'        => $akunCoa?->kode_perkiraan ?? $mappedCoa['kode'],
                'nama_perkiraan'        => $akunCoa?->nama_perkiraan ?? $mappedCoa['nama'],
                'diberikan_kepada'      => $request->penerima,
                'nama_penerima'         => $request->penerima,
                'kategori_beban'        => $request->jenis_komisi,
                'kategori'              => 'komisi_kh_insentif',
                'jumlah_keluar'         => $nominal,
                'nominal_keluar'        => $nominal,
                'metode_bayar'          => 'kas_fisik',
                'keterangan'            => $request->keterangan ?? "Pencairan {$labelKomisi} atas Faktur {$request->faktur_ref} kepada {$request->penerima}",
                'kasir_id'              => $userId,
                'user_id'               => $userId,
                'is_closed'             => false,
                'is_pulled_accounting'  => false,
                'status_tarik_akunting' => false,
            ]);

            $shift->total_ko += $nominal;
            $shift->total_keluar += $nominal;
            $shift->saldo_akhir_teoritis = $shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko;
            $shift->saldo_akhir_fisik = $shift->saldo_akhir_teoritis;
            $shift->save();

            KasTransaksi::catatMutasi(
                'keluar',
                'Pencairan ' . $labelKomisi,
                $nominal,
                "KO {$noBkk} - {$labelKomisi} Faktur {$request->faktur_ref} kepada {$request->penerima}",
                $kasKeluar,
                $userId,
                Carbon::today()->toDateString()
            );

            $cetakKomisi = [
                'no_bkk'         => $noBkk,
                'no_bp'          => $request->faktur_ref,
                'kode_perkiraan' => $kasKeluar->kode_perkiraan,
                'jenis_komisi'   => $labelKomisi,
                'penerima'      => $request->penerima,
                'nominal'       => $nominal,
                'terbilang'     => self::terbilang($nominal),
                'tanggal'       => Carbon::now()->translatedFormat('d F Y, H:i'),
                'kasir'         => Auth::user()->name ?? 'Kasir Kabar Priangan',
            ];

            return redirect()->back()
                ->with('success', "Bukti Kas Keluar ({$noBkk}) pencairan {$labelKomisi} sebesar Rp " . number_format($nominal, 0, ',', '.') . " berhasil diterbitkan!")
                ->with('cetak_komisi', $cetakKomisi);
        });
    }

    /**
     * Pencatatan Kasbon / Uang Muka Meja Kasir Operasional (Admin: Pak Eki)
     * Pengeluaran kas darurat/operasional tanpa nomor register BP yang di-ACC Keuangan.
     * Kasbon otomatis menjadi faktor pengurang pada posisi kas fisik harian meja kasir.
     */
    public function pengeluaranKasbon(Request $request)
    {
        $search = $request->input('search');
        $statusFilter = $request->input('status', 'all');

        $query = Kasbon::with('kasir')->latest('id');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('no_kasbon', 'like', "%{$search}%")
                  ->orWhere('nama_penerima', 'like', "%{$search}%")
                  ->orWhere('keperluan', 'like', "%{$search}%")
                  ->orWhere('approved_by', 'like', "%{$search}%");
            });
        }

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $kasbonList = $query->paginate(15);

        $totalKasbonGantung = (float) Kasbon::whereIn('status', ['pending', 'aktif'])->sum('nominal');
        $countKasbonGantung = Kasbon::whereIn('status', ['pending', 'aktif'])->count();
        $totalMenungguAcc = (float) Kasbon::where('status', 'menunggu_acc')->sum('nominal');
        $countMenungguAcc = Kasbon::where('status', 'menunggu_acc')->count();

        $totalKasbonBulanIni = (float) Kasbon::whereMonth('tanggal', Carbon::now()->month)
            ->whereYear('tanggal', Carbon::now()->year)
            ->where('status', '!=', 'ditolak')
            ->sum('nominal');

        // Daftar Bon Sementara (BS) Aktif yang siap diselesaikan menjadi BKKC
        $daftarBsAktif = Kasbon::whereIn('status', ['pending', 'aktif'])->orderBy('id', 'desc')->get();

        // Daftar BKKC yang sudah selesai realisasi dan siap dihimpun menjadi LKK (Pengisian Kembali Kas Kecil)
        $daftarBkkcSiapLkk = Kasbon::whereIn('status', ['selesai_bkkc', 'masuk_bp'])
            ->whereNull('no_lkk_ref')
            ->orderBy('id', 'desc')
            ->get();
        $totalSiapLkk = (float) $daftarBkkcSiapLkk->sum(fn($k) => $k->nominal_realisasi > 0 ? $k->nominal_realisasi : $k->nominal);

        // Riwayat LKK yang telah diterbitkan
        $riwayatLkk = Kasbon::whereNotNull('no_lkk_ref')
            ->orderBy('id', 'desc')
            ->get()
            ->groupBy('no_lkk_ref');

        // Posisi Kas Fisik Shift Aktif Pak Eki
        $activeShift = $this->getActiveShift();
        $saldoAwalShift = (float) $activeShift->saldo_awal_fisik;
        $totalKiShift = (float) KasMasuk::where('shift_id', $activeShift->id)->sum('jumlah_dibayar');
        $totalKoShift = (float) KasKeluar::where('shift_id', $activeShift->id)->sum('nominal_keluar');
        $saldoTeoritisShift = $saldoAwalShift + $totalKiShift - $totalKoShift;
        $saldoFisikLaci = max(0, $saldoTeoritisShift - $totalKasbonGantung);

        $currentUser = Auth::user();
        $isFinance = $currentUser && (
            $currentUser->isAdmin() ||
            in_array($currentUser->role, ['keuangan', 'admin_keuangan', 'kepala_divisi', 'accounting'])
        );

        return view('pages.kasir.pengeluaran.kasbon', compact(
            'kasbonList',
            'daftarBsAktif',
            'daftarBkkcSiapLkk',
            'totalSiapLkk',
            'riwayatLkk',
            'totalKasbonGantung',
            'countKasbonGantung',
            'totalMenungguAcc',
            'countMenungguAcc',
            'totalKasbonBulanIni',
            'activeShift',
            'saldoAwalShift',
            'totalKiShift',
            'totalKoShift',
            'saldoTeoritisShift',
            'saldoFisikLaci',
            'search',
            'statusFilter',
            'isFinance'
        ));
    }

    /**
     * Store Pencatatan Bon Sementara / Kasbon (BS-YYYYMMXXXX / KB-YYYYMMXXXX) oleh Pak Eki (Admin Kasir)
     * Kasbon dapat di-ACC langsung oleh Manajer/Keuangan atau diajukan untuk di-ACC.
     * Otomatis menjadi faktor pengurang pada rekonsiliasi kas fisik harian (Buku Bantu Cash Flow Tunai).
     */
    public function storePengeluaranKasbon(Request $request)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        $request->validate([
            'nama_penerima' => 'required|string',
            'keperluan'     => 'required|string',
            'nominal'       => 'required|numeric|min:1000',
            'status_acc'    => 'required|in:langsung,menunggu',
            'approved_by'   => 'nullable|string',
            'ttd_user'      => 'nullable|string',
            'ttd_kasir'     => 'nullable|string',
            'ttd_manajer'   => 'nullable|string',
            'keterangan'    => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            $nominal = (float) $request->input('nominal');
            $userId = Auth::id() ?? 1;
            $statusAcc = $request->input('status_acc', 'langsung');

            $status = ($statusAcc === 'langsung') ? 'pending' : 'menunggu_acc';
            $approvedBy = ($statusAcc === 'langsung') ? ($request->approved_by ?? 'Ibu Eli Yulianti (Asisten Manajer Keuangan)') : null;
            $approvedAt = ($statusAcc === 'langsung') ? Carbon::now() : null;

            $noKasbon = Kasbon::generateNoKasbon();
            $noBs = Kasbon::generateNoBs();
            $kasirName = Auth::user()->name ?? 'Petugas Kasir';

            $kasbon = Kasbon::create([
                'no_kasbon'     => $noKasbon,
                'no_bs'         => $noBs,
                'shift_id'      => $shift->id,
                'tanggal'       => Carbon::today(),
                'nama_penerima' => $request->nama_penerima,
                'keperluan'     => $request->keperluan,
                'nominal'       => $nominal,
                'nominal_bs'    => $nominal,
                'status'        => $status,
                'approved_by'   => $approvedBy,
                'approved_at'   => $approvedAt,
                'ttd_user'      => $request->input('ttd_user') ?: $request->nama_penerima,
                'ttd_kasir'     => $request->input('ttd_kasir') ?: $kasirName,
                'ttd_manajer'   => $request->input('ttd_manajer') ?: $approvedBy,
                'kasir_id'      => $userId,
                'keterangan'    => $request->keterangan,
            ]);

            // Jika status langsung aktif (di-ACC), uang fisik kasir langsung dikeluarkan:
            // Kasbon otomatis menjadi faktor pengurang pada posisi kas fisik meja kasir harian.
            if ($status === 'pending') {
                $totalGantung = (float) Kasbon::where('shift_id', $shift->id)->whereIn('status', ['pending', 'aktif'])->sum('nominal');
                $shift->total_kasbon_gantung = $totalGantung;
                $shift->saldo_akhir_fisik = max(0, (float) ($shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko - $totalGantung));
                $shift->save();
            }

            $cetakKasbon = [
                'no_kasbon'     => $noKasbon,
                'no_bs'         => $noBs,
                'penerima'      => $request->nama_penerima,
                'keperluan'     => $request->keperluan,
                'nominal'       => $nominal,
                'terbilang'     => self::terbilang($nominal),
                'approved_by'   => $approvedBy ?? 'Menunggu ACC Keuangan',
                'ttd_user'      => $kasbon->ttd_user,
                'ttd_kasir'     => $kasbon->ttd_kasir,
                'ttd_manajer'   => $kasbon->ttd_manajer,
                'tanggal'       => Carbon::now()->translatedFormat('d F Y, H:i'),
                'kasir'         => $kasirName,
                'status'        => $status,
            ];

            $msg = $status === 'pending'
                ? "Bon Sementara / Kasbon ({$noBs} / {$noKasbon}) sebesar Rp " . number_format($nominal, 0, ',', '.') . " kepada {$request->nama_penerima} berhasil dikeluarkan oleh Admin Kasir (ACC: {$approvedBy})! Otomatis memotong kas fisik laci kasir."
                : "Pengajuan Bon Sementara / Kasbon ({$noBs} / {$noKasbon}) sebesar Rp " . number_format($nominal, 0, ',', '.') . " untuk {$request->nama_penerima} berhasil dicatat! Menunggu ACC Manajer/Keuangan sebelum uang fisik kasir diserahkan.";

            return redirect()->back()
                ->with('success', $msg)
                ->with('cetak_kasbon', $cetakKasbon);
        });
    }

    /**
     * Persetujuan / ACC Kasbon oleh Bagian Keuangan
     * Mengubah status kasbon menjadi aktif ('pending') dan memotong uang fisik kasir.
     */
    public function accKasbon(Request $request, $id)
    {
        $kasbon = Kasbon::findOrFail($id);

        if ($kasbon->status !== 'menunggu_acc') {
            return redirect()->back()->with('error', "Kasbon ({$kasbon->no_kasbon}) tidak dalam status menunggu persetujuan!");
        }

        return DB::transaction(function () use ($kasbon, $request) {
            $shift = $this->getActiveShift();
            $approverName = $request->input('approved_by') ?? (Auth::user()->name ?? 'Ibu Eli Yulianti (Asisten Manajer Keuangan)');

            $kasbon->update([
                'status'      => 'pending',
                'approved_by' => $approverName,
                'approved_at' => Carbon::now(),
                'ttd_manajer' => $approverName,
                'shift_id'    => $shift->id,
                'keterangan'  => ($kasbon->keterangan ? $kasbon->keterangan . ' | ' : '') . "Di-ACC Keuangan oleh {$approverName}",
            ]);

            // Faktor pengurang kas fisik aktif
            $totalGantung = (float) Kasbon::where('shift_id', $shift->id)->whereIn('status', ['pending', 'aktif'])->sum('nominal');
            $shift->total_kasbon_gantung = $totalGantung;
            $shift->saldo_akhir_fisik = max(0, (float) ($shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko - $totalGantung));
            $shift->save();

            $cetakKasbon = [
                'no_kasbon'     => $kasbon->no_kasbon,
                'no_bs'         => $kasbon->no_bs ?? $kasbon->no_kasbon,
                'penerima'      => $kasbon->nama_penerima,
                'keperluan'     => $kasbon->keperluan,
                'nominal'       => (float) $kasbon->nominal,
                'terbilang'     => self::terbilang((float) $kasbon->nominal),
                'approved_by'   => $approverName,
                'tanggal'       => Carbon::now()->translatedFormat('d F Y, H:i'),
                'kasir'         => Auth::user()->name ?? 'Petugas Kasir',
                'status'        => 'pending',
            ];

            return redirect()->back()
                ->with('success', "Bon Sementara / Kasbon ({$kasbon->no_kasbon}) Rp " . number_format($kasbon->nominal, 0, ',', '.') . " TELAH DI-ACC oleh {$approverName}! Uang fisik resmi diserahkan ke {$kasbon->nama_penerima} dan menjadi pengurang kas fisik.")
                ->with('cetak_kasbon', $cetakKasbon);
        });
    }

    /**
     * Penolakan Pengajuan Kasbon oleh Bagian Keuangan
     */
    public function tolakKasbon(Request $request, $id)
    {
        $request->validate([
            'alasan_tolak' => 'required|string|min:3',
        ]);

        $kasbon = Kasbon::findOrFail($id);

        if ($kasbon->status !== 'menunggu_acc') {
            return redirect()->back()->with('error', "Kasbon ({$kasbon->no_kasbon}) tidak dapat ditolak karena sudah disetujui/diproses!");
        }

        $kasbon->update([
            'status'       => 'ditolak',
            'alasan_tolak' => $request->alasan_tolak,
            'selesai_at'   => Carbon::now(),
        ]);

        return redirect()->back()->with('error', "Pengajuan Kasbon ({$kasbon->no_kasbon}) telah DITOLAK oleh Keuangan: '{$request->alasan_tolak}'. Uang fisik tidak dikeluarkan.");
    }

    /**
     * SOP Penyelesaian Bon Sementara (BS) & Penggantian Biaya (BKKC - Bukti Kas Kecil)
     * - Jika realisasi nota lebih kecil dari nominal BS (misal BS Rp500.000, bukti nota Rp450.000),
     *   sistem mencatat penyelesaian Rp450.000 dan menerima pengembalian uang tunai Rp50.000 ke laci kasir.
     */
    public function selesaikanKasbon(Request $request, $id)
    {
        $request->validate([
            'tipe_selesai'      => 'required|in:lunas,masuk_bp,selesai_bkkc',
            'nominal_realisasi' => 'nullable|numeric|min:0',
            'no_bkkc_ref'       => 'nullable|string',
            'catatan'           => 'nullable|string',
        ]);

        $kasbon = Kasbon::findOrFail($id);

        if (!in_array($kasbon->status, ['pending', 'aktif'])) {
            return redirect()->back()->with('error', "Bon Sementara / Kasbon ({$kasbon->no_kasbon}) telah diselesaikan atau belum di-ACC!");
        }

        return DB::transaction(function () use ($kasbon, $request) {
            $shift = $this->getActiveShift();
            $userId = Auth::id() ?? 1;
            $nominalBs = (float) ($kasbon->nominal_bs > 0 ? $kasbon->nominal_bs : $kasbon->nominal);

            if ($request->tipe_selesai === 'lunas' && !$request->filled('nominal_realisasi')) {
                $nominalRealisasi = 0.0;
                $selisihKembali = $nominalBs;
                $noBkkcRef = null;
            } else {
                $nominalRealisasi = $request->filled('nominal_realisasi')
                    ? (float) $request->input('nominal_realisasi')
                    : $nominalBs;
                if ($nominalRealisasi > $nominalBs) {
                    return redirect()->back()->with('error', "Nominal realisasi nota (Rp " . number_format($nominalRealisasi, 0, ',', '.') . ") tidak boleh melebihi nilai Bon Sementara (Rp " . number_format($nominalBs, 0, ',', '.') . ")!");
                }
                $selisihKembali = max(0.0, $nominalBs - $nominalRealisasi);
                $noBkkcRef = $request->input('no_bkkc_ref') ?: Kasbon::generateNoBkkc();
            }

            $infoSelisih = $selisihKembali > 0
                ? " [Realisasi: Rp " . number_format($nominalRealisasi, 0, ',', '.') . " | Sisa Kembali Tunai ke Laci: Rp " . number_format($selisihKembali, 0, ',', '.') . "]"
                : " [Realisasi Penuh: Rp " . number_format($nominalRealisasi, 0, ',', '.') . "]";

            $kasbon->update([
                'status'                => $request->tipe_selesai,
                'nominal_realisasi'     => $nominalRealisasi,
                'selisih_kembali_tunai' => $selisihKembali,
                'no_bkkc_ref'           => $noBkkcRef,
                'keterangan'            => ($kasbon->keterangan ? $kasbon->keterangan . ' | ' : '') . ($request->catatan ?? ('Diselesaikan via ' . strtoupper($request->tipe_selesai) . ($noBkkcRef ? " ({$noBkkcRef})" : '') . $infoSelisih)),
                'selesai_at'            => Carbon::now(),
            ]);

            // Jika terdapat realisasi belanja (BKKC / Masuk BP), catat pengeluaran resmi BKKC di KasKeluar
            if ($nominalRealisasi > 0 && in_array($request->tipe_selesai, ['selesai_bkkc', 'masuk_bp'])) {
                $noBkk = KasKeluar::generateNoBkk();
                $uraianBkkc = "Penyelesaian BKKC ({$noBkkcRef}) atas Bon Sementara " . ($kasbon->no_bs ?? $kasbon->no_kasbon) . " ({$kasbon->nama_penerima}): {$kasbon->keperluan}" . $infoSelisih;

                $akunKasKecil = \App\Models\AkunPerkiraan::where('kode_bidang', '03')
                    ->where('status_aktif', true)->where('is_header', false)->orderBy('kode_perkiraan')->first();
                $kodeCoaKasKecil = $akunKasKecil?->kode_perkiraan ?? app(\App\Services\AccountingService::class)->getMappedAccount('beban_admin_bank')['kode'];

                $kasKeluarBkkc = KasKeluar::create([
                    'no_bkk'                => $noBkk,
                    'jenis_dokumen'         => 'BKKC',
                    'shift_id'              => $shift->id,
                    'tanggal_keluar'        => Carbon::today(),
                    'tgl_transaksi'         => Carbon::today(),
                    'no_bp_ref'             => $noBkkcRef,
                    'no_register_anggaran'  => $noBkkcRef,
                    'kode_bagian'           => '03',
                    'kode_perkiraan'        => $kodeCoaKasKecil,
                    'nama_perkiraan'        => 'Realisasi Kas Kecil (BKKC)',
                    'diberikan_kepada'      => $kasbon->nama_penerima,
                    'nama_penerima'         => $kasbon->nama_penerima,
                    'kategori_beban'        => 'perlengkapan_rt',
                    'kategori'              => 'umum',
                    'jumlah_keluar'         => $nominalRealisasi,
                    'nominal_keluar'        => $nominalRealisasi,
                    'metode_bayar'          => 'kas_fisik',
                    'is_tax_offset'         => false,
                    'is_kasbon'             => true,
                    'keterangan'            => $uraianBkkc,
                    'kasir_id'              => $userId,
                    'user_id'               => $userId,
                    'is_closed'             => false,
                    'is_pulled_accounting'  => false,
                    'status_tarik_akunting' => false,
                ]);

                $shift->total_ko += $nominalRealisasi;
                $shift->total_keluar += $nominalRealisasi;

                KasTransaksi::catatMutasi(
                    'keluar',
                    'Penyelesaian Kasbon / BKKC',
                    $nominalRealisasi,
                    "KO {$noBkk} ({$noBkkcRef}) - {$uraianBkkc}",
                    $kasKeluarBkkc,
                    $userId,
                    Carbon::today()->toDateString()
                );
            }

            // Kasbon gantung berkurang & rekonsiliasi saldo fisik kembali balance
            $totalGantung = (float) Kasbon::where('shift_id', $shift->id)->whereIn('status', ['pending', 'aktif'])->sum('nominal');
            $shift->total_kasbon_gantung = $totalGantung;
            $shift->saldo_akhir_teoritis = (float) ($shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko);
            $shift->saldo_akhir_fisik = max(0, $shift->saldo_akhir_teoritis - $totalGantung);
            $shift->save();

            $msg = $request->tipe_selesai === 'lunas'
                ? "Bon Sementara / Kasbon ({$kasbon->no_kasbon}) sebesar Rp " . number_format($nominalBs, 0, ',', '.') . " telah dilunasi penuh! Uang fisik telah kembali ke meja kasir."
                : "Penyelesaian Kasbon ({$kasbon->no_bs}) menjadi BKKC ({$noBkkcRef}) berhasil! Realisasi Nota: Rp " . number_format($nominalRealisasi, 0, ',', '.') . ($selisihKembali > 0 ? " dan Pengembalian Tunai ke Laci Kasir: Rp " . number_format($selisihKembali, 0, ',', '.') . " (Saldo Fisik Balance)." : ".");

            return redirect()->back()->with('success', $msg);
        });
    }

    /**
     * SOP Permintaan Penggantian Biaya Kas Kecil (BKKC) Langsung / Penyelesaian BS via Form BKKC
     */
    public function storeBkkc(Request $request)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        if ($request->filled('kasbon_id')) {
            $request->merge(['tipe_selesai' => $request->input('tipe_selesai', 'selesai_bkkc')]);
            return $this->selesaikanKasbon($request, $request->input('kasbon_id'));
        }

        $request->validate([
            'nama_penerima'     => 'required|string',
            'keperluan'         => 'required|string',
            'nominal_realisasi' => 'required|numeric|min:1000',
            'no_bkkc_ref'       => 'nullable|string',
            'approved_by'       => 'nullable|string',
            'catatan'           => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            $userId = Auth::id() ?? 1;
            $nominalRealisasi = (float) $request->input('nominal_realisasi');
            $noBkkcRef = $request->input('no_bkkc_ref') ?: Kasbon::generateNoBkkc();
            $noKasbon = Kasbon::generateNoKasbon();
            $noBs = Kasbon::generateNoBs();
            $approver = $request->input('approved_by') ?: 'Ibu Eli Yulianti (Asisten Manajer Keuangan)';

            $kasbon = Kasbon::create([
                'no_kasbon'             => $noKasbon,
                'no_bs'                 => $noBs,
                'shift_id'              => $shift->id,
                'tanggal'               => Carbon::today(),
                'nama_penerima'         => $request->nama_penerima,
                'keperluan'             => $request->keperluan,
                'nominal'               => $nominalRealisasi,
                'nominal_bs'            => $nominalRealisasi,
                'nominal_realisasi'     => $nominalRealisasi,
                'selisih_kembali_tunai' => 0,
                'no_bkkc_ref'           => $noBkkcRef,
                'status'                => 'selesai_bkkc',
                'approved_by'           => $approver,
                'approved_at'           => Carbon::now(),
                'ttd_user'              => $request->nama_penerima,
                'ttd_kasir'             => Auth::user()->name ?? 'Petugas Kasir',
                'ttd_manajer'           => $approver,
                'kasir_id'              => $userId,
                'keterangan'            => $request->catatan ?? "Penggantian Biaya Kas Kecil Langsung ({$noBkkcRef})",
                'selesai_at'            => Carbon::now(),
            ]);

            $noBkk = KasKeluar::generateNoBkk();
            $akunKasKecilDirect = \App\Models\AkunPerkiraan::where('kode_bidang', '03')->where('status_aktif', true)->where('is_header', false)->orderBy('kode_perkiraan')->first();
            $kodeCoaKasKecilDirect = $akunKasKecilDirect?->kode_perkiraan ?? app(\App\Services\AccountingService::class)->getMappedAccount('beban_admin_bank')['kode'];

            $kasKeluar = KasKeluar::create([
                'no_bkk'                => $noBkk,
                'jenis_dokumen'         => 'BKKC',
                'shift_id'              => $shift->id,
                'tanggal_keluar'        => Carbon::today(),
                'tgl_transaksi'         => Carbon::today(),
                'no_bp_ref'             => $noBkkcRef,
                'no_register_anggaran'  => $noBkkcRef,
                'kode_bagian'           => '03',
                'kode_perkiraan'        => $kodeCoaKasKecilDirect,
                'nama_perkiraan'        => 'Penggantian Biaya Kas Kecil (BKKC)',
                'diberikan_kepada'      => $request->nama_penerima,
                'nama_penerima'         => $request->nama_penerima,
                'kategori_beban'        => 'perlengkapan_rt',
                'kategori'              => 'umum',
                'jumlah_keluar'         => $nominalRealisasi,
                'nominal_keluar'        => $nominalRealisasi,
                'metode_bayar'          => 'kas_fisik',
                'is_tax_offset'         => false,
                'is_kasbon'             => true,
                'keterangan'            => "Penggantian Biaya Kas Kecil ({$noBkkcRef}) kepada {$request->nama_penerima}: {$request->keperluan}",
                'kasir_id'              => $userId,
                'user_id'               => $userId,
                'is_closed'             => false,
                'is_pulled_accounting'  => false,
                'status_tarik_akunting' => false,
            ]);

            $shift->total_ko += $nominalRealisasi;
            $shift->total_keluar += $nominalRealisasi;
            $shift->saldo_akhir_teoritis = (float) ($shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko);
            $shift->saldo_akhir_fisik = max(0, $shift->saldo_akhir_teoritis - (float) $shift->total_kasbon_gantung);
            $shift->save();

            KasTransaksi::catatMutasi(
                'keluar',
                'Penggantian Biaya Kas Kecil (BKKC)',
                $nominalRealisasi,
                "KO {$noBkk} ({$noBkkcRef}) - {$request->keperluan}",
                $kasKeluar,
                $userId,
                Carbon::today()->toDateString()
            );

            return redirect()->back()->with('success', "Bukti Kas Kecil ({$noBkkcRef} / {$noBkk}) sebesar Rp " . number_format($nominalRealisasi, 0, ',', '.') . " untuk {$request->nama_penerima} berhasil dicatat dan siap direkap ke LKK!");
        });
    }

    /**
     * SOP Pengisian Kembali Kas Kecil (LKK - Laporan Kas Kecil & Pencairan Cek KI-09)
     * - Menghimpun BKKC & bukti transaksi untuk diajukan ke Keuangan.
     * - Saat Cek pengisian kembali dicairkan (BBK dari Keuangan), kasir mencatatnya sebagai KI-09
     *   (Penarikan Tunai Bank ke Kas) yang menambah uang fisik di laci kasir (Debet Kas) dan mengurangi saldo buku bank (Kredit Bank).
     */
    public function storeLkk(Request $request)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.closing')->with('error', $unclosedMsg);
        }

        $request->validate([
            'no_lkk_ref'        => 'nullable|string',
            'kasbon_ids'        => 'nullable|array',
            'bank_sumber'       => 'required|string',
            'no_cek_bbk'        => 'nullable|string',
            'cairkan_ki09'      => 'nullable|boolean',
            'cairkan_cek_ki09'  => 'nullable|boolean',
            'nominal_pengisian' => 'nullable|numeric|min:0',
            'keterangan'        => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            $userId = Auth::id() ?? 1;

            $query = Kasbon::whereIn('status', ['selesai_bkkc', 'masuk_bp'])->whereNull('no_lkk_ref');
            if ($request->filled('kasbon_ids') && is_array($request->kasbon_ids)) {
                $query->whereIn('id', $request->kasbon_ids);
            }
            $bkkcItems = $query->get();

            if ($bkkcItems->isEmpty()) {
                return redirect()->back()->with('error', 'Tidak ada item BKKC yang belum direkap ke LKK! Selesaikan Bon Sementara (BS) menjadi BKKC terlebih dahulu.');
            }

            $noLkk = $request->input('no_lkk_ref') ?: Kasbon::generateNoLkk();
            $noCekBbk = $request->input('no_cek_bbk') ?: ('CEK-' . $noLkk);
            $totalReplenish = 0.0;

            foreach ($bkkcItems as $item) {
                $realisasi = (float) ($item->nominal_realisasi > 0 ? $item->nominal_realisasi : $item->nominal);
                $totalReplenish += $realisasi;
                $item->update([
                    'no_lkk_ref' => $noLkk,
                    'keterangan' => ($item->keterangan ? $item->keterangan . ' | ' : '') . "Direkap dalam {$noLkk} (Cek/BBK: {$noCekBbk})",
                ]);
            }

            // Catat KI-09 (Penarikan Tunai Bank ke Kas Kecil) atas pencairan Cek pengisian kembali LKK
            $noKuitansiKi09 = KasMasuk::generateNoKuitansi('09');
            $bankSumber = $request->input('bank_sumber', 'Bank BJB');
            $uraianKi09 = $request->input('keterangan') ?: "Pengisian Kembali Kas Kecil ({$noLkk}) via Pencairan Cek/BBK No. {$noCekBbk} ({$bankSumber}) - {$bkkcItems->count()} BKKC";

            $kasMasukKi09 = KasMasuk::create([
                'no_kuitansi'           => $noKuitansiKi09,
                'no_bkm'                => $noKuitansiKi09,
                'jenis_dokumen'         => 'BKM',
                'shift_id'              => $shift->id,
                'tanggal_terima'        => Carbon::today(),
                'tgl_transaksi'         => Carbon::today(),
                'kode_bagian'           => '09',
                'kode_perkiraan'        => app(\App\Services\AccountingService::class)->resolveBankAccountByText($bankSumber, 'bank_bjb')['kode'],
                'nama_perkiraan'        => "Penarikan Tunai Bank ke Kas ({$noLkk})",
                'terima_dari'           => "Keuangan / {$bankSumber} (Replenishment {$noLkk})",
                'nama_pembayar'         => "Keuangan / {$bankSumber} (Replenishment {$noLkk})",
                'penagih_inkaso'        => Auth::user()->name ?? 'Kasir Kabar Priangan',
                'no_faktur_ref'         => $noLkk,
                'tipe_transaksi'        => 'bank',
                'metode_bayar'          => 'tunai',
                'bank_tujuan'           => $bankSumber,
                'no_referensi_transfer' => $noCekBbk,
                'jumlah_tagihan'        => $totalReplenish,
                'total_tagihan'         => $totalReplenish,
                'jumlah_diterima'       => $totalReplenish,
                'jumlah_dibayar'        => $totalReplenish,
                'sisa_piutang'          => 0,
                'status_bayar'          => 'lunas',
                'status_pembayaran'     => 'lunas',
                'keterangan'            => $uraianKi09,
                'kasir_id'              => $userId,
                'user_id'               => $userId,
                'manager_otorisasi'     => 'Eti Yulianti (Asman Keuangan)',
                'is_closed'             => false,
                'is_pulled_accounting'  => false,
                'status_tarik_akunting' => false,
            ]);

            $shift->total_ki += $totalReplenish;
            $shift->total_masuk += $totalReplenish;
            $shift->saldo_akhir_teoritis = (float) ($shift->saldo_awal_fisik + $shift->total_ki - $shift->total_ko);
            $shift->saldo_akhir_fisik = max(0, $shift->saldo_akhir_teoritis - (float) $shift->total_kasbon_gantung);
            $shift->save();

            KasTransaksi::catatMutasi(
                'masuk',
                "Pengisian Kembali Kas Kecil ({$noLkk})",
                $totalReplenish,
                "KI-09 {$noKuitansiKi09} - {$uraianKi09}",
                $kasMasukKi09,
                $userId,
                Carbon::today()->toDateString()
            );

            return redirect()->back()->with('success', "Laporan Kas Kecil ({$noLkk}) menghimpun {$bkkcItems->count()} BKKC senilai Rp " . number_format($totalReplenish, 0, ',', '.') . " berhasil diterbitkan & dicairkan melalui KI-09 ({$noKuitansiKi09} - Cek {$request->no_cek_bbk})! Saldo fisik laci kasir otomatis bertambah.");
        });
    }

    /**
     * Helper bersama untuk menyusun query & parameter filter laporan Rekapitulasi Kas (view & export).
     */
    private function buildRekapFilteredData(Request $request): array
    {
        $periodeTipe = $request->input('periode_tipe', 'bulan'); // hari, bulan, tahun, rentang
        $tanggalPilihan = $request->input('tanggal', Carbon::today()->toDateString());
        $bulanPilihan = (int) $request->input('bulan', Carbon::now()->month);
        $tahunPilihan = (int) $request->input('tahun', Carbon::now()->year);
        $bulanAwal = max(1, min(12, (int) $request->input('bulan_awal', 1)));
        $bulanAkhir = max($bulanAwal, min(12, (int) $request->input('bulan_akhir', 12)));
        $startDate = $request->input('start_date', Carbon::today()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::today()->toDateString());
        $bagianFilter = $request->input('kode_bagian', 'all');

        $kiQuery = KasMasuk::query();
        $koQuery = KasKeluar::query();

        if ($periodeTipe === 'hari') {
            $kiQuery->whereDate('tanggal_terima', $tanggalPilihan);
            $koQuery->whereDate('tanggal_keluar', $tanggalPilihan);
            $labelPeriode = "Hari: " . Carbon::parse($tanggalPilihan)->translatedFormat('d F Y');
        } elseif ($periodeTipe === 'tahun') {
            $startYearRange = Carbon::create($tahunPilihan, $bulanAwal, 1)->startOfMonth()->toDateString();
            $endYearRange = Carbon::create($tahunPilihan, $bulanAkhir, 1)->endOfMonth()->toDateString();
            $kiQuery->whereBetween('tanggal_terima', [$startYearRange, $endYearRange]);
            $koQuery->whereBetween('tanggal_keluar', [$startYearRange, $endYearRange]);
            $namaBulanAwal = Carbon::create($tahunPilihan, $bulanAwal, 1)->translatedFormat('F');
            $namaBulanAkhir = Carbon::create($tahunPilihan, $bulanAkhir, 1)->translatedFormat('F');
            $labelPeriode = "Tahun {$tahunPilihan} ({$namaBulanAwal} s.d. {$namaBulanAkhir})";
        } elseif ($periodeTipe === 'rentang') {
            $kiQuery->whereBetween('tanggal_terima', [$startDate, $endDate]);
            $koQuery->whereBetween('tanggal_keluar', [$startDate, $endDate]);
            $labelPeriode = "Periode: " . Carbon::parse($startDate)->format('d/m/Y') . " s/d " . Carbon::parse($endDate)->format('d/m/Y');
        } else {
            // Default: Per Bulan
            $kiQuery->whereMonth('tanggal_terima', $bulanPilihan)->whereYear('tanggal_terima', $tahunPilihan);
            $koQuery->whereMonth('tanggal_keluar', $bulanPilihan)->whereYear('tanggal_keluar', $tahunPilihan);
            $labelPeriode = "Bulan: " . Carbon::create($tahunPilihan, $bulanPilihan, 1)->translatedFormat('F Y');
        }

        if ($bagianFilter !== 'all') {
            $kiQuery->where('kode_bagian', $bagianFilter);
            $koQuery->where('kode_bagian', $bagianFilter);
        }

        return [
            'kasMasuks'      => $kiQuery->orderBy('tanggal_terima', 'asc')->get(),
            'kasKeluars'     => $koQuery->orderBy('tanggal_keluar', 'asc')->get(),
            'periodeTipe'    => $periodeTipe,
            'tanggalPilihan' => $tanggalPilihan,
            'bulanPilihan'   => $bulanPilihan,
            'tahunPilihan'   => $tahunPilihan,
            'bulanAwal'      => $bulanAwal,
            'bulanAkhir'     => $bulanAkhir,
            'startDate'      => $startDate,
            'endDate'        => $endDate,
            'labelPeriode'   => $labelPeriode,
            'bagianFilter'   => $bagianFilter,
        ];
    }

    /**
     * Laporan & Mutasi Kas: Rekapitulasi Kas Masuk & Keluar (Per Hari / Per Bulan / Per Tahun)
     * Format mengadopsi standar cetakan DOS HU KABAR PRIANGAN REKAP KAS (Foto Fisik KAS.EXE)
     */
    public function laporanRekap(Request $request)
    {
        $filtered = $this->buildRekapFilteredData($request);
        $kasMasuks = $filtered['kasMasuks'];
        $kasKeluars = $filtered['kasKeluars'];
        $periodeTipe = $filtered['periodeTipe'];
        $tanggalPilihan = $filtered['tanggalPilihan'];
        $bulanPilihan = $filtered['bulanPilihan'];
        $tahunPilihan = $filtered['tahunPilihan'];
        $bulanAwal = $filtered['bulanAwal'];
        $bulanAkhir = $filtered['bulanAkhir'];
        $startDate = $filtered['startDate'];
        $endDate = $filtered['endDate'];
        $labelPeriode = $filtered['labelPeriode'];
        $bagianFilter = $filtered['bagianFilter'];

        $totalMasuk = (float) $kasMasuks->sum('jumlah_dibayar');
        $totalKeluar = (float) $kasKeluars->sum('nominal_keluar');
        $saldoSurplusDefisit = $totalMasuk - $totalKeluar;

        // SOP #6: Rekapitulasi Asal Bulan/Tahun Faktur (Aging Piutang Tertagih) pada Laporan Penerimaan Bulanan
        $rekapAsalFaktur = [];
        foreach ($kasMasuks as $ki) {
            $tglDefault = $ki->tgl_transaksi ?? $ki->tanggal_terima ?? Carbon::today();
            $parsedDefault = Carbon::parse($tglDefault);
            $bAsal = (int) ($ki->bulan_faktur_asal ?: $parsedDefault->month);
            $tAsal = (int) ($ki->tahun_faktur_asal ?: $parsedDefault->year);
            $keyAsal = sprintf('%04d-%02d', $tAsal, $bAsal);

            if (!isset($rekapAsalFaktur[$keyAsal])) {
                $rekapAsalFaktur[$keyAsal] = [
                    'key'             => $keyAsal,
                    'bulan'           => $bAsal,
                    'tahun'           => $tAsal,
                    'label'           => Carbon::create($tAsal, $bAsal, 1)->translatedFormat('F Y'),
                    'jumlah_kuitansi' => 0,
                    'nominal_iklan'   => 0.0,
                    'nominal_sirkulasi'=> 0.0,
                    'nominal_lain'    => 0.0,
                    'total_nominal'   => 0.0,
                ];
            }

            $nilaiKi = (float) ($ki->jumlah_dibayar > 0 ? $ki->jumlah_dibayar : $ki->jumlah_diterima);
            $rekapAsalFaktur[$keyAsal]['jumlah_kuitansi']++;
            if ($ki->kode_bagian === '01') {
                $rekapAsalFaktur[$keyAsal]['nominal_iklan'] += $nilaiKi;
            } elseif ($ki->kode_bagian === '02') {
                $rekapAsalFaktur[$keyAsal]['nominal_sirkulasi'] += $nilaiKi;
            } else {
                $rekapAsalFaktur[$keyAsal]['nominal_lain'] += $nilaiKi;
            }
            $rekapAsalFaktur[$keyAsal]['total_nominal'] += $nilaiKi;
        }
        ksort($rekapAsalFaktur);

        // SOP #6: Komparasi Rentang Bulan Antar-Tahun (untuk Laporan Tahunan Iklan & Sirkulasi)
        $komparasiTahunan = null;
        if ($periodeTipe === 'tahun') {
            $tahunLalu = $tahunPilihan - 1;
            $startPrev = Carbon::create($tahunLalu, $bulanAwal, 1)->startOfMonth()->toDateString();
            $endPrev = Carbon::create($tahunLalu, $bulanAkhir, 1)->endOfMonth()->toDateString();

            $kiTahunLalu = KasMasuk::whereBetween('tanggal_terima', [$startPrev, $endPrev]);
            if ($bagianFilter !== 'all') {
                $kiTahunLalu->where('kode_bagian', $bagianFilter);
            }
            $listPrev = $kiTahunLalu->get();

            $komparasiTahunan = [
                'tahun_berjalan'          => $tahunPilihan,
                'tahun_lalu'              => $tahunLalu,
                'rentang_label'           => Carbon::create($tahunPilihan, $bulanAwal, 1)->translatedFormat('F') . ' s.d. ' . Carbon::create($tahunPilihan, $bulanAkhir, 1)->translatedFormat('F'),
                'iklan_tahun_ini'         => (float) $kasMasuks->where('kode_bagian', '01')->sum('jumlah_dibayar'),
                'iklan_tahun_lalu'        => (float) $listPrev->where('kode_bagian', '01')->sum('jumlah_dibayar'),
                'sirkulasi_tahun_ini'     => (float) $kasMasuks->where('kode_bagian', '02')->sum('jumlah_dibayar'),
                'sirkulasi_tahun_lalu'    => (float) $listPrev->where('kode_bagian', '02')->sum('jumlah_dibayar'),
                'total_masuk_tahun_ini'   => $totalMasuk,
                'total_masuk_tahun_lalu'  => (float) $listPrev->sum('jumlah_dibayar'),
            ];
        }

        // SOP #6: Pemisahan Saldo Aplikasi (KI/KO) dengan Posisi Kas Tunai Harian (Cash Flow Fisik)
        $activeShift = $this->getActiveShift();
        $posisiKasFisikHarian = [
            'saldo_awal_fisik' => (float) $activeShift->saldo_awal_fisik,
            'kas_masuk_tunai'  => (float) $kasMasuks->where('metode_bayar', 'tunai')->sum('jumlah_diterima'),
            'kas_keluar_tunai' => (float) $kasKeluars->where('metode_bayar', 'kas_fisik')->where('is_tax_offset', false)->sum('nominal_keluar'),
        ];
        $posisiKasFisikHarian['saldo_fisik_laci'] = max(0, $posisiKasFisikHarian['saldo_awal_fisik'] + $posisiKasFisikHarian['kas_masuk_tunai'] - $posisiKasFisikHarian['kas_keluar_tunai']);

        // Klasifikasi COA Dinamis dari AccountingService & akun_perkiraan
        $acctSvc = app(\App\Services\AccountingService::class);
        $coaPenerimaan = [
            $acctSvc->getMappedAccount('bank_bjb')['kode']              => ['nama' => 'BANK PENERBITAN (PENARIKAN GIRO)', 'nominal' => 0],
            $acctSvc->getMappedAccount('piutang_sirkulasi')['kode']     => ['nama' => 'SIRKULASI KORAN AGEN', 'nominal' => 0],
            $acctSvc->getMappedAccount('piutang_iklan')['kode']         => ['nama' => 'PELUNASAN PIUTANG IKLAN', 'nominal' => 0],
            $acctSvc->getMappedAccount('uang_muka_iklan')['kode']       => ['nama' => 'HUTANG KEPADA KONSUMEN IKLAN (UANG MUKA)', 'nominal' => 0],
            $acctSvc->getMappedAccount('penjualan_koran_sisa')['kode']  => ['nama' => 'PENJUALAN KORAN SISA', 'nominal' => 0],
            $acctSvc->getMappedAccount('pendapatan_lainnya')['kode']    => ['nama' => 'PENERIMAAN LAIN-LAIN', 'nominal' => 0],
        ];

        $fallbackKiKode = $acctSvc->getMappedAccount('pendapatan_lainnya')['kode'];
        foreach ($kasMasuks as $ki) {
            $coa = $ki->kode_perkiraan ?: $fallbackKiKode;
            if (!isset($coaPenerimaan[$coa])) {
                $coaPenerimaan[$coa] = ['nama' => $ki->nama_perkiraan ?: $coa, 'nominal' => 0];
            }
            $coaPenerimaan[$coa]['nominal'] += (float) $ki->jumlah_dibayar;
        }

        $coaPengeluaran = [
            $acctSvc->getMappedAccount('bank_bjb')['kode']              => ['nama' => 'BANK PENERBITAN (SETOR BANK)', 'nominal' => 0],
            $acctSvc->getMappedAccount('ppn_keluaran')['kode']          => ['nama' => 'HUTANG PAJAK (PPN & PPh)', 'nominal' => 0],
            $acctSvc->getMappedAccount('beban_komisi_humas')['kode']    => ['nama' => 'KOMISI HUMAS (KH)', 'nominal' => 0],
            $acctSvc->getMappedAccount('beban_insentif_sales')['kode']  => ['nama' => 'INSENTIF SALESMAN / AE', 'nominal' => 0],
        ];

        foreach ($kasKeluars as $ko) {
            $coa = $ko->kode_perkiraan ?: 'LAIN-LAIN';
            if (!isset($coaPengeluaran[$coa])) {
                $coaPengeluaran[$coa] = ['nama' => $ko->nama_perkiraan ?: $coa, 'nominal' => 0];
            }
            $coaPengeluaran[$coa]['nominal'] += (float) $ko->nominal_keluar;
        }

        // Subtotal Penerimaan & Pengeluaran per Divisi (di bawah payung Bidang Keuangan)
        $rekapKiPerDivisi = [
            'Divisi Iklan (KI-01)'                  => (float) $kasMasuks->where('kode_bagian', '01')->sum(fn($x) => $x->jumlah_dibayar ?? $x->jumlah_diterima ?? 0),
            'Divisi Sirkulasi (KI-02)'              => (float) $kasMasuks->where('kode_bagian', '02')->sum(fn($x) => $x->jumlah_dibayar ?? $x->jumlah_diterima ?? 0),
            'Bidang Keuangan / Lain-lain (KI-09/14)'=> (float) $kasMasuks->whereNotIn('kode_bagian', ['01', '02'])->sum(fn($x) => $x->jumlah_dibayar ?? $x->jumlah_diterima ?? 0),
        ];

        $rekapKoPerDivisi = [
            'Divisi Iklan'                          => (float) $kasKeluars->where('kode_bagian', '01')->sum(fn($x) => $x->nominal_keluar ?? $x->jumlah_keluar ?? 0),
            'Divisi Sirkulasi'                      => (float) $kasKeluars->where('kode_bagian', '02')->sum(fn($x) => $x->nominal_keluar ?? $x->jumlah_keluar ?? 0),
            'Divisi Umum & SDM'                     => (float) $kasKeluars->where('kode_bagian', '03')->sum(fn($x) => $x->nominal_keluar ?? $x->jumlah_keluar ?? 0),
            'Divisi Redaksi'                        => (float) $kasKeluars->where('kode_bagian', '06')->sum(fn($x) => $x->nominal_keluar ?? $x->jumlah_keluar ?? 0),
            'Bidang Keuangan (Operasional & Bank)'  => (float) $kasKeluars->whereNotIn('kode_bagian', ['01', '02', '03', '06'])->sum(fn($x) => $x->nominal_keluar ?? $x->jumlah_keluar ?? 0),
        ];

        $saldoKasTersedia = $totalMasuk; // Kas tersedia dari mutasi periode
        $saldoAkhirRekap = $saldoSurplusDefisit;

        return view('pages.kasir.laporan.rekap', compact(
            'kasMasuks',
            'kasKeluars',
            'totalMasuk',
            'totalKeluar',
            'saldoSurplusDefisit',
            'saldoKasTersedia',
            'saldoAkhirRekap',
            'coaPenerimaan',
            'coaPengeluaran',
            'rekapKiPerDivisi',
            'rekapKoPerDivisi',
            'rekapAsalFaktur',
            'komparasiTahunan',
            'posisiKasFisikHarian',
            'periodeTipe',
            'tanggalPilihan',
            'bulanPilihan',
            'tahunPilihan',
            'bulanAwal',
            'bulanAkhir',
            'startDate',
            'endDate',
            'labelPeriode',
            'bagianFilter'
        ));
    }

    /**
     * Export Rekapitulasi Kas ke format Excel (.xlsx) asli (OOXML)
     */
    public function exportLaporanRekap(Request $request)
    {
        $filtered = $this->buildRekapFilteredData($request);
        $kasMasuks = $filtered['kasMasuks'];
        $kasKeluars = $filtered['kasKeluars'];
        $labelPeriode = $filtered['labelPeriode'];
        $unitLabel = $this->currentUnitLabel();
        $unitSlug = preg_replace('/[^A-Za-z0-9_\-]/', '_', str_replace(' ', '_', $unitLabel));

        $dateSuffix = match ($filtered['periodeTipe']) {
            'hari'    => $filtered['tanggalPilihan'],
            'tahun'   => "Tahun_{$filtered['tahunPilihan']}_Bln{$filtered['bulanAwal']}-{$filtered['bulanAkhir']}",
            'rentang' => "{$filtered['startDate']}_sampai_{$filtered['endDate']}",
            default   => sprintf('%04d-%02d', $filtered['tahunPilihan'], $filtered['bulanPilihan']),
        };

        $filename = "Rekap_Kas_{$unitSlug}_{$dateSuffix}.xlsx";
        $binary = (new \App\Support\RekapKasXlsxExporter())->build(
            $kasMasuks,
            $kasKeluars,
            $unitLabel,
            $labelPeriode
        );

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Content-Length'      => (string) strlen($binary),
            'Cache-Control'       => 'max-age=0, no-cache, no-store, must-revalidate',
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }

    /**
     * Laporan Mutasi Rekening Bank (BJB & BCA)
     * Format mengadopsi standar cetakan DOS HU KABAR PRIANGAN LAPORAN REKENING BANK (Foto Fisik KAS.EXE)
     */
    public function laporanMutasiBank(Request $request)
    {
        $bankDipilih = $request->input('bank', 'all'); // all, BJB, BCA
        $period = $this->resolvePeriodFilter($request, 'bulan');
        $periodeTipe = $period['periode_tipe'];
        $tanggal = $period['tanggal'];
        $bulan = $period['bulan'];
        $tahun = $period['tahun'];
        $labelPeriode = $period['label'];

        // Rekening Operasional Kabar Priangan:
        // 1. Bank Jabar BJB: 05.00.01.006270.9 Cabang Tasikmalaya
        // 2. Bank BCA: 054.1234567 Cabang Tasikmalaya
        $queryBjb = $this->applyPeriodDateFilter(
            KasMasuk::where('status_void', false)
                ->where(function ($q) {
                    $q->where('bank_tujuan', 'like', '%BJB%')
                      ->orWhere('penagih_inkaso', 'like', '%BJB%');
                }),
            'tanggal_terima',
            $period
        )->orderBy('tanggal_terima', 'asc')->get();

        $queryBca = $this->applyPeriodDateFilter(
            KasMasuk::where('status_void', false)
                ->where(function ($q) {
                    $q->where('bank_tujuan', 'like', '%BCA%')
                      ->orWhere('penagih_inkaso', 'like', '%BCA%');
                }),
            'tanggal_terima',
            $period
        )->orderBy('tanggal_terima', 'asc')->get();

        // SOP #2 & #5C: Pada Buku Mutasi Bank:
        // - Setoran / Transfer Masuk (KO-09 / BBM / kode_bagian != '09') menambah saldo Buku Bank di sisi DEBET.
        // - Penarikan Cek / Tunai Bank ke Kasir (KI-09 / kode_bagian == '09' tunai) mengurangi saldo Buku Bank di sisi KREDIT.
        $totalDebetBjb = (float) $queryBjb->filter(fn($m) => $m->kode_bagian !== '09' || $m->metode_bayar === 'transfer')->sum('jumlah_dibayar');
        $totalKreditBjb = (float) $queryBjb->filter(fn($m) => $m->kode_bagian === '09' && $m->metode_bayar !== 'transfer')->sum('jumlah_dibayar');

        $totalDebetBca = (float) $queryBca->filter(fn($m) => $m->kode_bagian !== '09' || $m->metode_bayar === 'transfer')->sum('jumlah_dibayar');
        $totalKreditBca = (float) $queryBca->filter(fn($m) => $m->kode_bagian === '09' && $m->metode_bayar !== 'transfer')->sum('jumlah_dibayar');

        $namaBulan = $labelPeriode;

        return view('pages.kasir.laporan.mutasi-bank', compact(
            'queryBjb',
            'queryBca',
            'totalDebetBjb',
            'totalKreditBjb',
            'totalDebetBca',
            'totalKreditBca',
            'bankDipilih',
            'periodeTipe',
            'tanggal',
            'bulan',
            'tahun',
            'labelPeriode',
            'namaBulan'
        ));
    }

    /**
     * Laporan Mutasi Kas per Bagan Akun Perkiraan (COA)
     */
    public function laporanPerkiraan(Request $request)
    {
        $period = $this->resolvePeriodFilter($request, 'bulan');
        $periodeTipe = $period['periode_tipe'];
        $tanggal = $period['tanggal'];
        $bulan = $period['bulan'];
        $tahun = $period['tahun'];
        $labelPeriode = $period['label'];

        $acctSvc = app(\App\Services\AccountingService::class);
        $daftarCoa = \App\Models\AkunPerkiraan::where('status_aktif', true)
            ->where('is_header', false)
            ->whereIn('kode_perkiraan', [
                $acctSvc->getMappedAccount('piutang_iklan')['kode'],
                $acctSvc->getMappedAccount('piutang_sirkulasi')['kode'],
                $acctSvc->getMappedAccount('uang_muka_iklan')['kode'],
                $acctSvc->getMappedAccount('ppn_keluaran')['kode'],
                $acctSvc->getMappedAccount('beban_komisi_humas')['kode'],
                $acctSvc->getMappedAccount('beban_insentif_sales')['kode'],
                $acctSvc->getMappedAccount('penjualan_koran_sisa')['kode'],
                $acctSvc->getMappedAccount('pendapatan_bunga_bank')['kode'],
            ])
            ->pluck('nama_perkiraan', 'kode_perkiraan')
            ->toArray();

        $rekapPerkiraan = [];

        foreach ($daftarCoa as $kode => $nama) {
            $totalDebetMasuk = (float) $this->applyPeriodDateFilter(
                KasMasuk::where('kode_perkiraan', $kode)->where('status_void', false),
                'tanggal_terima',
                $period
            )->sum('jumlah_diterima');

            $totalKreditKeluar = (float) $this->applyPeriodDateFilter(
                KasKeluar::where('kode_perkiraan', $kode)->where('status_void', false),
                'tanggal_keluar',
                $period
            )->sum('jumlah_keluar');

            $rekapPerkiraan[] = (object)[
                'kode'   => $kode,
                'nama'   => $nama,
                'masuk'  => $totalDebetMasuk,
                'keluar' => $totalKreditKeluar,
                'saldo'  => $totalDebetMasuk - $totalKreditKeluar,
            ];
        }

        return view('pages.kasir.laporan.perkiraan', compact(
            'rekapPerkiraan',
            'periodeTipe',
            'tanggal',
            'bulan',
            'tahun',
            'labelPeriode'
        ));
    }

    /**
     * Laporan Posisi Saldo Kas Fisik vs Kas Bank
     */
    public function laporanPosisiKas(Request $request)
    {
        $activeShift = $this->getActiveShift();
        $period = $this->resolvePeriodFilter($request, 'hari');
        $periodeTipe = $period['periode_tipe'];
        $tanggal = $period['tanggal'];
        $bulan = $period['bulan'];
        $tahun = $period['tahun'];
        $labelPeriode = $period['label'];

        $totalKiHariIni = (float) $this->applyPeriodDateFilter(
            KasMasuk::where('status_void', false),
            'tanggal_terima',
            $period
        )->sum('jumlah_diterima');

        $totalKoHariIni = (float) $this->applyPeriodDateFilter(
            KasKeluar::where('status_void', false),
            'tanggal_keluar',
            $period
        )->sum('jumlah_keluar');

        $shiftInfo = $this->resolveShiftForPeriod($period, $activeShift);
        $saldoAwal = $shiftInfo['saldo_awal'];
        $saldoTeoritis = $saldoAwal + $totalKiHariIni - $totalKoHariIni;
        $saldoFisikDiharapkan = max(0, $saldoTeoritis);

        $periodShift = $shiftInfo['shift'];
        $saldoFisik = ($periodShift && $periodShift->saldo_akhir_fisik > 0)
            ? (float) $periodShift->saldo_akhir_fisik
            : $saldoFisikDiharapkan;
        $selisih = $saldoFisik - $saldoTeoritis;

        $totalBankBulanIni = (float) $this->applyPeriodDateFilter(
            KasMasuk::where('kode_bagian', '09')->where('status_void', false),
            'tanggal_terima',
            $period
        )->sum('jumlah_diterima');

        return view('pages.kasir.laporan.posisi-kas', compact(
            'activeShift',
            'saldoAwal',
            'totalKiHariIni',
            'totalKoHariIni',
            'saldoTeoritis',
            'saldoFisikDiharapkan',
            'saldoFisik',
            'selisih',
            'totalBankBulanIni',
            'periodeTipe',
            'tanggal',
            'bulan',
            'tahun',
            'labelPeriode'
        ));
    }

    /**
     * Monitoring Kasbon & Uang Muka Operasional
     */
    public function laporanKasbon(Request $request)
    {
        $search = $request->input('search');
        $tanggal = $request->input('tanggal');

        // Uang Muka / Titipan (COA 2.00.01.01.01.01 atau 2.00.01.01.01.00)
        $kodeUangMukaIklan = app(\App\Services\AccountingService::class)->getMappedAccount('uang_muka_iklan')['kode'];
        $uangMukaQuery = KasMasuk::where(function($sub) use ($kodeUangMukaIklan) {
            $sub->where('kode_perkiraan', $kodeUangMukaIklan)
                ->orWhere('status_bayar', 'uang_muka');
        });

        if ($tanggal) {
            $uangMukaQuery->whereDate('tanggal_terima', $tanggal);
        }

        if ($search) {
            $uangMukaQuery->where(function($q) use ($search) {
                $q->where('terima_dari', 'like', "%{$search}%")
                  ->orWhere('no_kuitansi', 'like', "%{$search}%");
            });
        }

        $daftarUangMuka = $uangMukaQuery->latest('id')->paginate(15);

        return view('pages.kasir.laporan.kasbon', compact('daftarUangMuka', 'search', 'tanggal'));
    }

    /**
     * Utilitas Kontrol: Tutup Kas Harian (Closing Shift)
     * Rekonsiliasi Kas Opname Fisik vs Saldo Sistem Teoritis & Riwayat Closing Per Tanggal
     */
    public function utilitasClosing(Request $request)
    {
        $activeShift = $this->getActiveShift();
        $shiftDate = $activeShift->tanggal_shift
            ? Carbon::parse($activeShift->tanggal_shift)->toDateString()
            : ($activeShift->tgl_shift ? Carbon::parse($activeShift->tgl_shift)->toDateString() : Carbon::today()->toDateString());

        $totalKi = (float) KasMasuk::where('status_void', false)
            ->where(function ($q) use ($activeShift, $shiftDate) {
                $q->where('shift_id', $activeShift->id)
                  ->orWhereDate('tanggal_terima', $shiftDate);
            })
            ->sum('jumlah_dibayar');

        $totalKo = (float) KasKeluar::where('status_void', false)
            ->where(function ($q) use ($activeShift, $shiftDate) {
                $q->where('shift_id', $activeShift->id)
                  ->orWhereDate('tanggal_keluar', $shiftDate);
            })
            ->sum('nominal_keluar');

        $saldoAwal = (float) $activeShift->saldo_awal_fisik;
        $saldoTeoritis = $saldoAwal + $totalKi - $totalKo;

        $tanggalRiwayat = $request->input('tanggal_riwayat');
        $baseRiwayatQuery = ShiftKasir::with('kasir')
            ->whereIn('status', ['closed', 'ditutup']);

        $riwayatClosing = (clone $baseRiwayatQuery)
            ->when(!empty($tanggalRiwayat), function ($q) use ($tanggalRiwayat) {
                $q->where(function ($sub) use ($tanggalRiwayat) {
                    $sub->whereDate('tanggal_shift', $tanggalRiwayat)
                        ->orWhereDate('tgl_shift', $tanggalRiwayat);
                });
            })
            ->orderByRaw('COALESCE(tanggal_shift, tgl_shift) DESC')
            ->latest('id')
            ->when(empty($tanggalRiwayat), fn ($q) => $q->take(30))
            ->get();

        $riwayatPayloads = $riwayatClosing->map(fn ($sc) => $sc->toClosingDetailArray())->values();
        $compareOptions = $baseRiwayatQuery
            ->orderByRaw('COALESCE(tanggal_shift, tgl_shift) DESC')
            ->latest('id')
            ->take(30)
            ->get()
            ->map(fn ($sc) => $sc->toClosingDetailArray())
            ->values();

        return view('pages.kasir.utilitas.closing', compact(
            'activeShift',
            'saldoAwal',
            'totalKi',
            'totalKo',
            'saldoTeoritis',
            'tanggalRiwayat',
            'riwayatClosing',
            'riwayatPayloads',
            'compareOptions'
        ));
    }

    /**
     * Store Tutup Kas Harian (Kunci Shift & Tandai ready_to_pull Akuntansi)
     * Rekonsiliasi: Saldo Teoritis = Fisik Laci Kasir (disimpan lengkap beserta rincian pecahan)
     */
    public function storeUtilitasClosing(Request $request)
    {
        $request->validate([
            'pecahan_100k' => 'nullable|integer|min:0',
            'pecahan_50k'  => 'nullable|integer|min:0',
            'pecahan_20k'  => 'nullable|integer|min:0',
            'pecahan_10k'  => 'nullable|integer|min:0',
            'pecahan_5k'   => 'nullable|integer|min:0',
            'pecahan_2k'   => 'nullable|integer|min:0',
            'pecahan_1k'   => 'nullable|integer|min:0',
            'pecahan_koin' => 'nullable|numeric|min:0',
            'catatan'      => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $shift = $this->getActiveShift();
            $shiftDate = $shift->tanggal_shift
                ? Carbon::parse($shift->tanggal_shift)->toDateString()
                : ($shift->tgl_shift ? Carbon::parse($shift->tgl_shift)->toDateString() : Carbon::today()->toDateString());

            if (in_array($shift->status, ['closed', 'ditutup'])) {
                $tglFmt = Carbon::parse($shiftDate)->format('d/m/Y');
                return redirect()->route('kasir.utilitas.buka-kas')
                    ->with('error', "Kas Harian tanggal {$tglFmt} sudah ditutup sebelumnya! Untuk membuka kembali kas, silakan ajukan persetujuan (ACC) Accounting.");
            }

            // Simpan jumlah lembar & hitung total nominal fisik uang kasir
            $qty100 = (int) $request->input('pecahan_100k', 0);
            $qty50  = (int) $request->input('pecahan_50k', 0);
            $qty20  = (int) $request->input('pecahan_20k', 0);
            $qty10  = (int) $request->input('pecahan_10k', 0);
            $qty5   = (int) $request->input('pecahan_5k', 0);
            $qty2   = (int) $request->input('pecahan_2k', 0);
            $qty1   = (int) $request->input('pecahan_1k', 0);
            $koin   = (float) $request->input('pecahan_koin', 0);

            $rincianPecahan = [
                '100k' => $qty100,
                '50k'  => $qty50,
                '20k'  => $qty20,
                '10k'  => $qty10,
                '5k'   => $qty5,
                '2k'   => $qty2,
                '1k'   => $qty1,
                'koin' => $koin,
            ];

            $totalFisikLaci = ($qty100 * 100000) + ($qty50 * 50000) + ($qty20 * 20000)
                + ($qty10 * 10000) + ($qty5 * 5000) + ($qty2 * 2000) + ($qty1 * 1000) + $koin;

            $totalKi = (float) KasMasuk::where('shift_id', $shift->id)->where('status_void', false)->sum('jumlah_dibayar');
            $totalKo = (float) KasKeluar::where('shift_id', $shift->id)->where('status_void', false)->sum('nominal_keluar');
            $saldoTeoritis = (float) ($shift->saldo_awal_fisik + $totalKi - $totalKo);
            $selisih = $totalFisikLaci - $saldoTeoritis;

            // 1. Kunci Shift & Reset status Re-open agar terkunci kembali
            $shift->update([
                'tanggal_shift'        => $shiftDate,
                'tgl_shift'            => $shiftDate,
                'total_ki'             => $totalKi,
                'total_ko'             => $totalKo,
                'total_masuk'          => $totalKi,
                'total_keluar'         => $totalKo,
                'saldo_akhir_teoritis' => $saldoTeoritis,
                'saldo_akhir_fisik'    => $totalFisikLaci,
                'rincian_pecahan'      => $rincianPecahan,
                'total_kasbon_gantung' => 0,
                'selisih'              => $selisih,
                'selisih_kas'          => $selisih,
                'status'               => 'closed',
                'reopen_requested'     => false,
                'reopen_status'        => 'none',
                'closed_at'            => Carbon::now(),
                'catatan_serah_terima' => $request->input('catatan'),
            ]);

            // 2. Kunci seluruh transaksi shift tersebut dan tandai ready_to_pull untuk Akuntansi (jangan timpa shift lain yang sudah ditarik)
            KasMasuk::where(function ($q) use ($shift, $shiftDate) {
                $q->where('shift_id', $shift->id)
                  ->orWhere(function ($sub) use ($shiftDate) {
                      $sub->whereNull('shift_id')->whereDate('tanggal_terima', $shiftDate);
                  });
            })->update([
                'is_closed'             => true,
                'status_tarik_akunting' => true,
            ]);

            KasKeluar::where(function ($q) use ($shift, $shiftDate) {
                $q->where('shift_id', $shift->id)
                  ->orWhere(function ($sub) use ($shiftDate) {
                      $sub->whereNull('shift_id')->whereDate('tanggal_keluar', $shiftDate);
                  });
            })->update([
                'is_closed'             => true,
                'status_tarik_akunting' => true,
            ]);

            // 3. Tutup otomatis MemoUnlock Kasir yang sedang OPEN agar transaksi siap ditarik ulang Akuntansi
            if (Schema::hasTable('memo_unlocks')) {
                MemoUnlock::forDivision('kasir')
                    ->whereDate('tanggal_target', $shiftDate)
                    ->where('status', 'OPEN')
                    ->update([
                        'status'               => 'CLOSED',
                        'ditutup_kembali_pada' => Carbon::now(),
                    ]);
            }

            if (Schema::hasTable('audit_log_akuntansi')) {
                AuditLogAkuntansi::catat(
                    'TUTUP_KASIR',
                    'KASIR',
                    "Closing Shift Kasir tanggal {$shiftDate} oleh " . (Auth::user()->name ?? 'Kasir') . " (Fisik Laci: Rp " . number_format($totalFisikLaci, 0, ',', '.') . ", Teoritis: Rp " . number_format($saldoTeoritis, 0, ',', '.') . ")"
                );
            }

            $labelSelisih = $selisih == 0 ? 'SEIMBANG (TIDAK ADA SELISIH)' : ($selisih > 0 ? "+Rp " . number_format($selisih, 0, ',', '.') . " (LEBIH FISIK)" : "-Rp " . number_format(abs($selisih), 0, ',', '.') . " (KURANG FISIK)");

            return redirect()->route('kasir.dashboard')
                ->with('success', "Tutup Kas Harian Berhasil! Fisik Laci: Rp " . number_format($totalFisikLaci, 0, ',', '.') . " | Saldo Teoritis: Rp " . number_format($saldoTeoritis, 0, ',', '.') . " [{$labelSelisih}]. Seluruh transaksi kasir hari ini telah dikunci dan siap diteruskan ke Bagian Akuntansi!")
                ->with('tutup_kas_berhasil', true)
                ->with('closing_summary', [
                    'fisik'    => 'Rp ' . number_format($totalFisikLaci, 0, ',', '.'),
                    'teoritis' => 'Rp ' . number_format($saldoTeoritis, 0, ',', '.'),
                    'selisih'  => $labelSelisih,
                ]);
        });
    }

    /**
     * Utilitas Kontrol: Perbaikan & Koreksi Transaksi (Void & Edit)
     */
    public function utilitasKoreksi(Request $request)
    {
        $shift = $this->getActiveShift();

        // Ambil transaksi yang belum closed (masih open shift) untuk dapat dikoreksi/void/edit
        // Catatan: kolom status_void bisa bernilai NULL pada data lama, sehingga NULL diperlakukan sebagai "belum void".
        $openMasuk = KasMasuk::where('shift_id', $shift->id)
            ->where(function ($q) {
                $q->where('is_closed', false)->orWhereNull('is_closed');
            })
            ->where(function ($q) {
                $q->where('status_void', false)->orWhereNull('status_void');
            })
            ->latest('id')
            ->get();

        $openKeluar = KasKeluar::where('shift_id', $shift->id)
            ->where(function ($q) {
                $q->where('is_closed', false)->orWhereNull('is_closed');
            })
            ->where(function ($q) {
                $q->where('status_void', false)->orWhereNull('status_void');
            })
            ->latest('id')
            ->get();

        $voidHistory = KasMasuk::where('status_void', true)
            ->latest('void_at')
            ->take(10)
            ->get();

        return view('pages.kasir.utilitas.koreksi', compact('openMasuk', 'openKeluar', 'voidHistory', 'shift'));
    }

    /**
     * Process Edit / Koreksi Inputan Transaksi Kasir (KI / KO)
     * Memperbarui data salah input: Pihak pembayar, nominal, metode bayar, bank tujuan, keterangan, dll.
     * Secara otomatis menyinkronkan saldo piutang faktur/agen, shift kasir, dan jurnal kas.
     */
    public function updateTransaksi(Request $request, $id)
    {
        if ($unclosedMsg = $this->checkPreviousShiftClosed()) {
            return redirect()->route('kasir.utilitas.buka-kas')->with('error', $unclosedMsg);
        }

        $request->validate([
            'tipe_dokumen'          => 'nullable|in:KI,KO',
            'alasan_koreksi'        => 'required|string|min:3',
            'nama_pihak'            => 'nullable|string',
            'jumlah_nominal'        => 'required|numeric|min:1',
            'metode_bayar'          => 'nullable|string',
            'bank_tujuan'           => 'nullable|string',
            'no_referensi_transfer' => 'nullable|string',
            'no_blanko'             => 'nullable|string',
            'penagih_inkaso'        => 'nullable|string',
            'keterangan'            => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $userId = Auth::id() ?? 1;
            $userName = Auth::user()->name ?? 'Admin Kasir';
            $tipeDokumen = $request->input('tipe_dokumen', 'KI');

            if ($tipeDokumen === 'KI') {
                $trx = KasMasuk::lockForUpdate()->findOrFail($id);

                if ($trx->is_closed) {
                    return redirect()->back()->with('error', "Penolakan Sistem: Transaksi ({$trx->no_kuitansi}) telah ditutup (Closing Harian / is_closed = true) dan tidak dapat diedit!");
                }

                if ($trx->is_pulled_accounting) {
                    return redirect()->back()->with('error', "Penolakan Sistem: Transaksi ({$trx->no_kuitansi}) sudah ditarik ke GL Accounting. Lakukan Buka Data terlebih dahulu agar jurnal GL lama di-reverse!");
                }

                if ($trx->status_void) {
                    return redirect()->back()->with('error', "Penolakan Sistem: Transaksi ({$trx->no_kuitansi}) sudah berstatus VOID dan tidak dapat diedit!");
                }

                $oldNominal = (float) ($trx->jumlah_dibayar > 0 ? $trx->jumlah_dibayar : $trx->jumlah_diterima);
                $newNominal = (float) $request->input('jumlah_nominal', $oldNominal);
                $delta = $newNominal - $oldNominal;

                $linkedSetoranBsk = SetoranInkasoLapangan::where('kas_masuk_id', $trx->id)->first();
                $deferIklanPiutang = ($trx->tipe_transaksi === 'iklan') && !((bool) $trx->is_pulled_accounting);

                // 1. Validasi batas piutang untuk transaksi Iklan (piutang resmi baru berubah saat Accounting tarik)
                if ($trx->tipe_transaksi === 'iklan' && $trx->no_faktur_ref && $deferIklanPiutang) {
                    $fMaster = Faktur::where('no_faktur', $trx->no_faktur_ref)->first();
                    $koran = TransaksiKoran::where('nofakturkoran', $trx->no_faktur_ref)->first();
                    $online = TransaksiOnline::where('nofakturonline', $trx->no_faktur_ref)->first();
                    $tv = TransaksiPriangan::where('nofakturpriangan', $trx->no_faktur_ref)->first();
                    $pkt = \App\Models\PaketIklan::where('nofaktur_paket', $trx->no_faktur_ref)->first();

                    $sisaResmi = $fMaster
                        ? (float) $fMaster->sisa_piutang
                        : ($koran ? (float) $koran->piutang_transaksikoran
                            : ($online ? (float) $online->piutang_transaksionline
                                : ($tv ? (float) $tv->piutang_transaksipriangan
                                    : ($pkt ? (float) $pkt->piutang : (float) $trx->jumlah_tagihan))));

                    $otherPending = $this->getPendingUnpulledIklanTotal((string) $trx->no_faktur_ref, (int) $trx->id);

                    $maxAllowed = max(0.0, $sisaResmi - $otherPending);
                    if ($newNominal > $maxAllowed + 0.01) {
                        return redirect()->back()->with('error', "Validasi Ditolak: Nominal pembayaran (Rp " . number_format($newNominal, 0, ',', '.') . ") melebihi sisa piutang efektif faktur (Maksimal: Rp " . number_format($maxAllowed, 0, ',', '.') . ")!");
                    }
                } elseif ($trx->tipe_transaksi === 'iklan' && $trx->no_faktur_ref && !$deferIklanPiutang) {
                    $koran = TransaksiKoran::where('nofakturkoran', $trx->no_faktur_ref)->first();
                    if ($koran) {
                        $maxAllowed = (float) $koran->totaltagihan_transaksikoran - ((float) $koran->jumlahbayar_transaksikoran - $oldNominal);
                        if ($newNominal > $maxAllowed + 0.01) {
                            return redirect()->back()->with('error', "Validasi Ditolak: Nominal pembayaran (Rp " . number_format($newNominal, 0, ',', '.') . ") melebihi sisa tagihan faktur (Maksimal: Rp " . number_format($maxAllowed, 0, ',', '.') . ")!");
                        }
                        $koran->jumlahbayar_transaksikoran = max(0, (float) $koran->jumlahbayar_transaksikoran + $delta);
                        $koran->piutang_transaksikoran = max(0, (float) $koran->totaltagihan_transaksikoran - (float) $koran->jumlahbayar_transaksikoran);
                        $koran->status_order = ($koran->piutang_transaksikoran <= 0) ? 'Lunas' : 'Menunggu_Bayar';
                        if (\Illuminate\Support\Facades\Schema::hasColumn($koran->getTable(), 'siap_cair_kh_insentif')) {
                            $koran->siap_cair_kh_insentif = ($koran->piutang_transaksikoran <= 0);
                        }
                        $koran->save();
                        \App\Services\FakturSyncService::syncFromTransaksi($koran, 'koran', false);
                    }

                    $online = TransaksiOnline::where('nofakturonline', $trx->no_faktur_ref)->first();
                    if ($online) {
                        $maxAllowed = (float) $online->totaltagihan_transaksionline - ((float) $online->jumlahbayar_transaksionline - $oldNominal);
                        if ($newNominal > $maxAllowed + 0.01) {
                            return redirect()->back()->with('error', "Validasi Ditolak: Nominal pembayaran melebihi sisa tagihan faktur!");
                        }
                        $online->jumlahbayar_transaksionline = max(0, (float) $online->jumlahbayar_transaksionline + $delta);
                        $online->piutang_transaksionline = max(0, (float) $online->totaltagihan_transaksionline - (float) $online->jumlahbayar_transaksionline);
                        $online->save();
                        \App\Services\FakturSyncService::syncFromTransaksi($online, 'online', false);
                    }

                    $tv = TransaksiPriangan::where('nofakturpriangan', $trx->no_faktur_ref)->first();
                    if ($tv) {
                        $maxAllowed = (float) $tv->totaltagihan_transaksipriangan - ((float) $tv->jumlahbayar_transaksipriangan - $oldNominal);
                        if ($newNominal > $maxAllowed + 0.01) {
                            return redirect()->back()->with('error', "Validasi Ditolak: Nominal pembayaran melebihi sisa tagihan faktur!");
                        }
                        $tv->jumlahbayar_transaksipriangan = max(0, (float) $tv->jumlahbayar_transaksipriangan + $delta);
                        $tv->piutang_transaksipriangan = max(0, (float) $tv->totaltagihan_transaksipriangan - (float) $tv->jumlahbayar_transaksipriangan);
                        $tv->save();
                        \App\Services\FakturSyncService::syncFromTransaksi($tv, 'tv', false);
                    }

                    if (!$koran && !$online && !$tv) {
                        $fMaster = Faktur::where('no_faktur', $trx->no_faktur_ref)->first();
                        if ($fMaster) {
                            $maxAllowed = (float) $fMaster->total_tagihan - ((float) $fMaster->total_terbayar - $oldNominal);
                            if ($newNominal > $maxAllowed + 0.01) {
                                return redirect()->back()->with('error', "Validasi Ditolak: Nominal pembayaran melebihi sisa tagihan faktur!");
                            }
                            $fMaster->total_terbayar = max(0, (float) $fMaster->total_terbayar + $delta);
                            $fMaster->sisa_piutang = max(0, (float) $fMaster->total_tagihan - (float) $fMaster->total_terbayar);
                            $fMaster->status = $fMaster->sisa_piutang <= 0 ? 'lunas' : ($fMaster->total_terbayar > 0 ? 'cicilan' : 'belum_bayar');
                            $fMaster->status_bayar = $fMaster->sisa_piutang <= 0 ? 'lunas' : 'uang_muka';
                            $fMaster->is_pulled_akuntansi = false;
                            $fMaster->save();
                        }
                    }
                }

                if ($linkedSetoranBsk && $delta != 0) {
                    $linkedSetoranBsk->update(['nominal_titipan' => $newNominal]);
                    if ($linkedSetoranBsk->penugasan_id) {
                        $tugas = PenugasanInkaso::find($linkedSetoranBsk->penugasan_id);
                        if ($tugas) {
                            $tugas->update(['nominal_diterima' => max(0, (float) $tugas->nominal_diterima + $delta)]);
                        }
                    }
                }

                // 2. Update Piutang Agen hanya jika transaksi sudah pernah ditarik Akuntansi
                if ($trx->tipe_transaksi === 'sirkulasi' && $trx->kode_agen_ref && $trx->is_pulled_accounting) {
                    $agen = Agen::where('kode_agen', $trx->kode_agen_ref)->first();
                    if ($agen) {
                        $agen->saldo_piutang = max(0, (float) $agen->saldo_piutang - $delta);
                        $agen->save();
                    }
                }

                // 3. Update Shift Kasir jika ada perubahan nominal
                $shift = ShiftKasir::find($trx->shift_id);
                if ($shift && $delta != 0) {
                    $shift->total_ki = max(0, (float) $shift->total_ki + $delta);
                    $shift->total_masuk = max(0, (float) $shift->total_masuk + $delta);
                    $shift->saldo_akhir_teoritis = (float) $shift->saldo_awal_fisik + (float) $shift->total_ki - (float) $shift->total_ko;
                    $shift->saldo_akhir_fisik = $shift->saldo_akhir_teoritis;
                    $shift->save();
                }

                // 4. Catat Selisih Mutasi KasTransaksi (Treasury) secara immutable agar running saldo_akhir tetap akurat
                if (abs($delta) > 0.001) {
                    KasTransaksi::catatMutasi(
                        $delta > 0 ? 'masuk' : 'keluar',
                        'Koreksi Nominal Kas Masuk',
                        abs($delta),
                        "Koreksi KI {$trx->no_kuitansi} (" . ($delta > 0 ? '+' : '-') . 'Rp ' . number_format(abs($delta), 0, ',', '.') . "): {$request->alasan_koreksi}",
                        $trx,
                        $userId,
                        Carbon::today()->toDateString()
                    );
                }

                // 5. Update Record KasMasuk
                $namaPihak = $request->input('nama_pihak') ?: ($trx->terima_dari ?? $trx->nama_pembayar);
                $keteranganBaru = $request->input('keterangan') ?: $trx->keterangan;
                $auditNote = " [Edit: {$userName} (" . Carbon::now()->format('d/m/Y H:i') . "): " . $request->input('alasan_koreksi') . "]";

                $trx->update([
                    'terima_dari'           => $namaPihak,
                    'nama_pembayar'         => $namaPihak,
                    'jumlah_dibayar'        => $newNominal,
                    'jumlah_diterima'       => $newNominal,
                    'metode_bayar'          => $request->input('metode_bayar', $trx->metode_bayar),
                    'bank_tujuan'           => $request->input('bank_tujuan', $trx->bank_tujuan),
                    'no_referensi_transfer' => $request->input('no_referensi_transfer', $trx->no_referensi_transfer),
                    'no_blanko'             => $request->input('no_blanko', $trx->no_blanko),
                    'penagih_inkaso'        => $request->input('penagih_inkaso', $trx->penagih_inkaso),
                    'keterangan'            => $keteranganBaru . $auditNote,
                ]);

                return redirect()->back()->with('success', "Inputan Kas Masuk ({$trx->no_kuitansi}) berhasil diperbarui! Perubahan data & penyesuaian saldo telah tersimpan.");

            } else {
                // Tipe Dokumen KO (Kas Keluar)
                $trx = KasKeluar::lockForUpdate()->findOrFail($id);

                if ($trx->is_closed) {
                    return redirect()->back()->with('error', "Penolakan Sistem: Transaksi ({$trx->no_bkk}) telah ditutup (Closing Harian / is_closed = true) dan tidak dapat diedit!");
                }

                if ($trx->is_pulled_accounting) {
                    return redirect()->back()->with('error', "Penolakan Sistem: Transaksi ({$trx->no_bkk}) sudah diposting ke GL Accounting. Lakukan Buka Data / Reversal jurnal GL terlebih dahulu!");
                }

                if ($trx->status_void) {
                    return redirect()->back()->with('error', "Penolakan Sistem: Transaksi ({$trx->no_bkk}) sudah berstatus VOID dan tidak dapat diedit!");
                }

                $oldNominal = (float) ($trx->nominal_keluar > 0 ? $trx->nominal_keluar : $trx->jumlah_keluar);
                $newNominal = (float) $request->input('jumlah_nominal', $oldNominal);
                $delta = $newNominal - $oldNominal;

                // Jika terhubung ke Bukti Pengeluaran (BP)
                if ($trx->bp_id) {
                    $bp = BuktiPengeluaran::find($trx->bp_id);
                    if ($bp) {
                        $plafon = (float) (($bp->nominal_acc > 0) ? $bp->nominal_acc : $bp->nominal_pengajuan);
                        if ($plafon > 0 && $newNominal > $plafon) {
                            return redirect()->back()->with('error', "Validasi Ditolak: Nominal pencairan (Rp " . number_format($newNominal, 0, ',', '.') . ") melebihi plafon anggaran BP (Rp " . number_format($plafon, 0, ',', '.') . ")!");
                        }
                        $bp->nominal_cair = $newNominal;
                        $bp->save();
                    }
                }

                // Update Shift Kasir jika ada perubahan nominal
                $shift = ShiftKasir::find($trx->shift_id);
                if ($shift && $delta != 0) {
                    $shift->total_ko = max(0, (float) $shift->total_ko + $delta);
                    $shift->total_keluar = max(0, (float) $shift->total_keluar + $delta);
                    $shift->saldo_akhir_teoritis = (float) $shift->saldo_awal_fisik + (float) $shift->total_ki - (float) $shift->total_ko;
                    $shift->saldo_akhir_fisik = $shift->saldo_akhir_teoritis;
                    $shift->save();
                }

                // Catat Selisih Mutasi KasTransaksi secara immutable
                if (abs($delta) > 0.001) {
                    KasTransaksi::catatMutasi(
                        $delta > 0 ? 'keluar' : 'masuk',
                        'Koreksi Nominal Kas Keluar',
                        abs($delta),
                        "Koreksi KO {$trx->no_bkk} (" . ($delta > 0 ? '+' : '-') . 'Rp ' . number_format(abs($delta), 0, ',', '.') . "): {$request->alasan_koreksi}",
                        $trx,
                        $userId,
                        Carbon::today()->toDateString()
                    );
                }

                // Update Record KasKeluar
                $namaPihak = $request->input('nama_pihak') ?: ($trx->diberikan_kepada ?? $trx->nama_penerima);
                $keteranganBaru = $request->input('keterangan') ?: $trx->keterangan;
                $auditNote = " [Edit: {$userName} (" . Carbon::now()->format('d/m/Y H:i') . "): " . $request->input('alasan_koreksi') . "]";

                $trx->update([
                    'diberikan_kepada' => $namaPihak,
                    'nama_penerima'    => $namaPihak,
                    'jumlah_keluar'    => $newNominal,
                    'nominal_keluar'   => $newNominal,
                    'metode_bayar'     => $request->input('metode_bayar', $trx->metode_bayar),
                    'no_cek'           => $request->input('no_referensi_transfer', $trx->no_cek),
                    'keterangan'       => $keteranganBaru . $auditNote,
                ]);

                return redirect()->back()->with('success', "Inputan Kas Keluar ({$trx->no_bkk}) berhasil diperbarui! Perubahan data & penyesuaian saldo telah tersimpan.");
            }
        });
    }

    /**
     * Process Void / Pembatalan Transaksi Kasir dengan Audit Log & Anti-Tampering
     */
    public function voidTransaksi(Request $request, $id)
    {
        $request->validate([
            'tipe_dokumen' => 'nullable|in:KI,KO',
            'alasan_void'  => 'required|string|min:5',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $userId = Auth::id() ?? 1;
            $tipeDokumen = $request->input('tipe_dokumen', 'KI');

            if ($tipeDokumen === 'KI') {
                $trx = KasMasuk::lockForUpdate()->findOrFail($id);

                if ($trx->is_closed) {
                    return redirect()->back()->with('error', "Penolakan Sistem: Transaksi ({$trx->no_kuitansi}) telah ditutup (Closing Harian / is_closed = true) dan tidak dapat dibatalkan!");
                }

                if ($trx->is_pulled_accounting) {
                    return redirect()->back()->with('error', "Penolakan Sistem: Transaksi ({$trx->no_kuitansi}) sudah ditarik ke GL Accounting dan tidak dapat di-void sebelum Buka Data!");
                }

                if ($trx->status_void) {
                    return redirect()->back()->with('error', "Penolakan Sistem: Transaksi ({$trx->no_kuitansi}) sudah berstatus VOID sebelumnya!");
                }

                $trx->update([
                    'status_void' => true,
                    'void_by'     => $userId,
                    'void_at'     => Carbon::now(),
                    'alasan_void' => $request->alasan_void,
                ]);

                $nominalGross = (float) ($trx->jumlah_dibayar > 0 ? $trx->jumlah_dibayar : $trx->jumlah_diterima);
                $linkedSetoranBsk = SetoranInkasoLapangan::where('kas_masuk_id', $trx->id)->first();
                $deferIklanPiutang = ($trx->tipe_transaksi === 'iklan') && !((bool) $trx->is_pulled_accounting);

                if ($linkedSetoranBsk) {
                    $linkedSetoranBsk->update([
                        'status_approval' => 'rejected',
                        'catatan_kasir'   => "Dibatalkan / Void Kasir ({$request->alasan_void})",
                    ]);
                    if ($linkedSetoranBsk->penugasan_id) {
                        $tugas = PenugasanInkaso::find($linkedSetoranBsk->penugasan_id);
                        if ($tugas) {
                            $tugas->update([
                                'nominal_diterima' => max(0, (float) $tugas->nominal_diterima - $nominalGross),
                                'status_tugas'     => 'berjalan',
                            ]);
                        }
                    }
                }

                // Rollback Piutang jika Iklan non-BSK (untuk BSK Inkaso unpulled, piutang faktur belum pernah dikurangi)
                if ($trx->tipe_transaksi === 'iklan' && $trx->no_faktur_ref && !$deferIklanPiutang) {
                    $koran = TransaksiKoran::where('nofakturkoran', $trx->no_faktur_ref)->first();
                    if ($koran) {
                        $koran->jumlahbayar_transaksikoran = max(0, (float) $koran->jumlahbayar_transaksikoran - $nominalGross);
                        $koran->piutang_transaksikoran = max(0, (float) $koran->totaltagihan_transaksikoran - (float) $koran->jumlahbayar_transaksikoran);
                        $koran->status_order = 'Menunggu_Bayar';
                        if (\Illuminate\Support\Facades\Schema::hasColumn($koran->getTable(), 'siap_cair_kh_insentif')) {
                            $koran->siap_cair_kh_insentif = false;
                        }
                        $koran->save();
                        \App\Services\FakturSyncService::syncFromTransaksi($koran, 'koran', false);
                    }

                    $online = TransaksiOnline::where('nofakturonline', $trx->no_faktur_ref)->first();
                    if ($online) {
                        $online->jumlahbayar_transaksionline = max(0, (float) $online->jumlahbayar_transaksionline - $nominalGross);
                        $online->piutang_transaksionline = max(0, (float) $online->totaltagihan_transaksionline - (float) $online->jumlahbayar_transaksionline);
                        $online->save();
                        \App\Services\FakturSyncService::syncFromTransaksi($online, 'online', false);
                    }

                    $tv = TransaksiPriangan::where('nofakturpriangan', $trx->no_faktur_ref)->first();
                    if ($tv) {
                        $tv->jumlahbayar_transaksipriangan = max(0, (float) $tv->jumlahbayar_transaksipriangan - $nominalGross);
                        $tv->piutang_transaksipriangan = max(0, (float) $tv->totaltagihan_transaksipriangan - (float) $tv->jumlahbayar_transaksipriangan);
                        $tv->save();
                        \App\Services\FakturSyncService::syncFromTransaksi($tv, 'tv', false);
                    }

                    if (!$koran && !$online && !$tv) {
                        $fMaster = Faktur::where('no_faktur', $trx->no_faktur_ref)->first();
                        if ($fMaster) {
                            $fMaster->total_terbayar = max(0, (float) $fMaster->total_terbayar - $nominalGross);
                            $fMaster->sisa_piutang = max(0, (float) $fMaster->total_tagihan - (float) $fMaster->total_terbayar);
                            $fMaster->status = $fMaster->sisa_piutang <= 0 ? 'lunas' : ($fMaster->total_terbayar > 0 ? 'cicilan' : 'belum_bayar');
                            $fMaster->status_bayar = $fMaster->sisa_piutang <= 0 ? 'lunas' : ($fMaster->total_terbayar > 0 ? 'uang_muka' : 'belum_bayar');
                            $fMaster->is_pulled_akuntansi = false;
                            $fMaster->save();
                        }
                    }
                }

                // Rollback Piutang Agen hanya jika transaksi sudah pernah ditarik Akuntansi
                if ($trx->tipe_transaksi === 'sirkulasi' && $trx->kode_agen_ref && $trx->is_pulled_accounting) {
                    $agen = Agen::where('kode_agen', $trx->kode_agen_ref)->first();
                    if ($agen) {
                        $agen->saldo_piutang += ($nominalGross + (float) $trx->potongan_retur);
                        $agen->save();
                    }
                }

                // Ikut void-kan KO penyeimbang (offset pajak / setor bank KO-09) yang terkait dengan kuitansi ini agar saldo shift tetap klop
                $koTerkaitList = KasKeluar::where('status_void', false)
                    ->where(function ($q) use ($trx) {
                        $q->where('no_bp_ref', $trx->no_kuitansi)
                          ->orWhere('keterangan', 'like', "%{$trx->no_kuitansi}%");
                    })
                    ->get();
                $koVoidTotal = 0.0;
                foreach ($koTerkaitList as $koRel) {
                    $koNom = (float) ($koRel->nominal_keluar > 0 ? $koRel->nominal_keluar : $koRel->jumlah_keluar);
                    $koVoidTotal += $koNom;
                    $koRel->update([
                        'status_void' => true,
                        'void_by'     => $userId,
                        'void_at'     => Carbon::now(),
                        'alasan_void' => "Otomatis void karena kuitansi induk {$trx->no_kuitansi} di-void: {$request->alasan_void}",
                    ]);
                }

                // Kurangi shift
                $shift = ShiftKasir::find($trx->shift_id);
                if ($shift) {
                    $shift->total_ki = max(0, (float) $shift->total_ki - $nominalGross);
                    $shift->total_masuk = max(0, (float) $shift->total_masuk - $nominalGross);
                    if ($koVoidTotal > 0) {
                        $shift->total_ko = max(0, (float) $shift->total_ko - $koVoidTotal);
                        $shift->total_keluar = max(0, (float) $shift->total_keluar - $koVoidTotal);
                    }
                    $shift->saldo_akhir_teoritis = (float) $shift->saldo_awal_fisik + (float) $shift->total_ki - (float) $shift->total_ko;
                    $shift->save();
                }

                if ($nominalGross > 0) {
                    KasTransaksi::catatMutasi(
                        'keluar',
                        'Void / Pembatalan Kas Masuk',
                        $nominalGross,
                        "VOID KI {$trx->no_kuitansi}: {$request->alasan_void}",
                        $trx,
                        $userId,
                        Carbon::today()->toDateString()
                    );
                }

                return redirect()->back()->with('success', "Transaksi Kas Masuk ({$trx->no_kuitansi}) berhasil di-VOID dan saldo piutang telah dikembalikan!");

            } else {
                $trx = KasKeluar::lockForUpdate()->findOrFail($id);

                if ($trx->is_closed) {
                    return redirect()->back()->with('error', "Penolakan Sistem: Transaksi ({$trx->no_bkk}) telah ditutup (Closing Harian / is_closed = true) dan tidak dapat dibatalkan!");
                }

                if ($trx->is_pulled_accounting) {
                    return redirect()->back()->with('error', "Penolakan Sistem: Transaksi ({$trx->no_bkk}) sudah diposting ke GL Accounting dan tidak dapat di-void!");
                }

                if ($trx->status_void) {
                    return redirect()->back()->with('error', "Penolakan Sistem: Transaksi ({$trx->no_bkk}) sudah berstatus VOID sebelumnya!");
                }

                $trx->update([
                    'status_void' => true,
                    'void_by'     => $userId,
                    'void_at'     => Carbon::now(),
                    'alasan_void' => $request->alasan_void,
                ]);

                // Kembalikan status BP menjadi approved jika ada
                if ($trx->bp_id) {
                    $bp = BuktiPengeluaran::find($trx->bp_id);
                    if ($bp) {
                        $bp->update(['status' => 'approved', 'dicairkan_oleh' => null, 'dicairkan_at' => null]);
                    }
                }

                $nominalKeluar = (float) ($trx->nominal_keluar > 0 ? $trx->nominal_keluar : $trx->jumlah_keluar);

                // Kurangi shift
                $shift = ShiftKasir::find($trx->shift_id);
                if ($shift) {
                    $shift->total_ko = max(0, (float) $shift->total_ko - $nominalKeluar);
                    $shift->total_keluar = max(0, (float) $shift->total_keluar - $nominalKeluar);
                    $shift->saldo_akhir_teoritis = (float) $shift->saldo_awal_fisik + (float) $shift->total_ki - (float) $shift->total_ko;
                    $shift->save();
                }

                if ($nominalKeluar > 0) {
                    KasTransaksi::catatMutasi(
                        'masuk',
                        'Void / Pembatalan Kas Keluar',
                        $nominalKeluar,
                        "VOID KO {$trx->no_bkk}: {$request->alasan_void}",
                        $trx,
                        $userId,
                        Carbon::today()->toDateString()
                    );
                }

                return redirect()->back()->with('success', "Transaksi Kas Keluar ({$trx->no_bkk}) berhasil di-VOID dan status BP dikembalikan ke Approved!");
            }
        });
    }

    /**
     * Endpoint Cetak Kuitansi Penerimaan (KM/KI) Terproteksi Anti-IDOR & Validasi Status
     */
    public function cetakPenerimaan(Request $request, $id)
    {
        $kasMasuk = KasMasuk::with('kasir')
            ->where('id', $id)
            ->orWhere('no_kuitansi', $id)
            ->orWhere('no_bkm', $id)
            ->firstOrFail();

        if ($kasMasuk->status_void || str_starts_with((string) $kasMasuk->no_kuitansi, 'VOID-') || str_contains((string) $kasMasuk->keterangan, '[VOID')) {
            abort(403, 'Kuitansi Kas Masuk ini telah dibatalkan (VOID) dan tidak sah untuk dicetak.');
        }

        $nominal = (float) ($kasMasuk->jumlah_dibayar > 0 ? $kasMasuk->jumlah_dibayar : $kasMasuk->jumlah_diterima);
        $cetakData = [
            'no_kuitansi'     => $kasMasuk->no_kuitansi ?? $kasMasuk->no_bkm,
            'no_bkm'          => $kasMasuk->no_bkm ?? $kasMasuk->no_kuitansi,
            'kode_bagian'     => $kasMasuk->kode_bagian ?? '01',
            'kode_perkiraan'  => $kasMasuk->kode_perkiraan ?? '1.00.04.01.01.01',
            'faktur'          => $kasMasuk->no_faktur_ref ?? '-',
            'customer'        => $kasMasuk->terima_dari ?? $kasMasuk->nama_pembayar,
            'nominal'         => $nominal,
            'nominal_fisik'   => (float) $kasMasuk->jumlah_diterima,
            'terbilang'       => self::terbilang($nominal),
            'terbilang_gross' => self::terbilang($nominal),
            'metode'          => strtoupper((string) $kasMasuk->metode_bayar),
            'bank'            => $kasMasuk->bank_tujuan ?? '-',
            'no_ref'          => $kasMasuk->no_referensi_transfer ?? '-',
            'penagih'         => $kasMasuk->penagih_inkaso ?? 'Kasir Langsung',
            'is_instansi_tax' => (bool) $kasMasuk->is_instansi_tax,
            'dpp'             => (float) $kasMasuk->nilai_dpp,
            'ppn'             => (float) $kasMasuk->potongan_ppn,
            'pph23'           => (float) $kasMasuk->potongan_pph23,
            'pajak'           => (float) $kasMasuk->potongan_pajak,
            'sisa_piutang'    => (float) $kasMasuk->sisa_piutang,
            'status_bayar'    => ((float) $kasMasuk->sisa_piutang <= 0) ? 'LUNAS' : 'SEBAGIAN / DP',
            'tanggal'         => ($kasMasuk->tanggal_terima ?? $kasMasuk->tgl_transaksi ?? Carbon::now())->translatedFormat('d F Y'),
            'kasir'           => $kasMasuk->kasir->name ?? (Auth::user()->name ?? 'Kasir Kabar Priangan'),
        ];

        return redirect()->route('kasir.utilitas.cetak-ulang', ['search' => $cetakData['no_kuitansi']])
            ->with('cetak_bkm', $cetakData);
    }

    /**
     * Endpoint Cetak Bukti Kas Keluar (BKK/KO) Terproteksi Anti-IDOR & Validasi Status
     */
    public function cetakBkk(Request $request, $id)
    {
        $kasKeluar = KasKeluar::with(['kasir', 'buktiPengeluaran'])
            ->where('id', $id)
            ->orWhere('no_bkk', $id)
            ->firstOrFail();

        if ($kasKeluar->status_void || str_starts_with((string) $kasKeluar->no_bkk, 'VOID-') || str_contains((string) $kasKeluar->keterangan, '[VOID')) {
            abort(403, 'Bukti Kas Keluar (BKK) ini telah dibatalkan (VOID) dan tidak sah untuk dicetak.');
        }

        $nominal = (float) ($kasKeluar->nominal_keluar > 0 ? $kasKeluar->nominal_keluar : $kasKeluar->jumlah_keluar);
        $cetakBkk = [
            'no_bkk'         => $kasKeluar->no_bkk,
            'no_bp'          => $kasKeluar->no_bp_ref ?? '-',
            'no_register'    => $kasKeluar->no_register_anggaran ?? '-',
            'kode_bagian'    => $kasKeluar->kode_bagian ?? '03',
            'kode_perkiraan' => $kasKeluar->kode_perkiraan ?? '6.00.01.00.01.04',
            'nama_perkiraan' => $kasKeluar->nama_perkiraan ?? 'Beban Operasional',
            'divisi'         => $kasKeluar->nama_divisi,
            'penerima'       => $kasKeluar->diberikan_kepada ?? $kasKeluar->nama_penerima,
            'keperluan'      => $kasKeluar->keterangan ?? '-',
            'nominal'        => $nominal,
            'terbilang'      => self::terbilang($nominal),
            'metode'         => strtoupper($kasKeluar->metode_bayar === 'kas_fisik' ? 'Kas Tunai / Fisik' : 'Transfer Bank'),
            'approver'       => 'Pimpinan / Divisi Anggaran',
            'tanggal'        => ($kasKeluar->tanggal_keluar ?? $kasKeluar->tgl_transaksi ?? Carbon::now())->translatedFormat('d F Y'),
            'kasir'          => $kasKeluar->kasir->name ?? (Auth::user()->name ?? 'Kasir Kabar Priangan'),
        ];

        return redirect()->route('kasir.utilitas.cetak-ulang', ['search' => $kasKeluar->no_bkk])
            ->with('cetak_bkk', $cetakBkk);
    }

    /**
     * Utilitas Kontrol: Cetak Ulang Kuitansi (BKM / BKK)
     */
    public function utilitasCetakUlang(Request $request)
    {
        $search = $request->input('search');
        $jenisFilter = $request->input('jenis', 'all');
        $periodeTipe = $request->input('periode_tipe', $request->has('tanggal') && !$request->has('periode_tipe') ? 'hari' : 'semua');
        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $bulan = $request->input('bulan', date('m'));
        $tahun = $request->input('tahun', date('Y'));

        $dokumenList = new Collection();

        // 1. Kas Masuk (KI)
        $masukQ = KasMasuk::with('kasir')->latest('id');
        if ($periodeTipe === 'hari' && !empty($tanggal)) {
            $masukQ->whereDate('tanggal_terima', $tanggal);
        } elseif ($periodeTipe === 'bulan' && !empty($bulan) && !empty($tahun)) {
            $masukQ->whereYear('tanggal_terima', $tahun)->whereMonth('tanggal_terima', $bulan);
        } elseif ($periodeTipe === 'tahun' && !empty($tahun)) {
            $masukQ->whereYear('tanggal_terima', $tahun);
        }

        if ($search) {
            $masukQ->where(function($q) use ($search) {
                $q->where('no_kuitansi', 'like', "%{$search}%")
                  ->orWhere('no_bkm', 'like', "%{$search}%")
                  ->orWhere('terima_dari', 'like', "%{$search}%")
                  ->orWhere('nama_pembayar', 'like', "%{$search}%")
                  ->orWhere('no_faktur_ref', 'like', "%{$search}%");
            });
        }
        foreach ($masukQ->take(50)->get() as $m) {
            $dokumenList->push((object)[
                'id'          => $m->id,
                'no_dokumen'  => $m->no_kuitansi ?? $m->no_bkm,
                'tipe'        => 'KI',
                'jenis_nama'  => 'Kas Masuk (KI - ' . $m->nama_divisi . ')',
                'kode_bagian' => $m->kode_bagian,
                'kode_coa'    => $m->kode_perkiraan,
                'tanggal'     => $m->tanggal_terima ? Carbon::parse($m->tanggal_terima)->format('d/m/Y') : '-',
                'pihak'       => $m->terima_dari ?? $m->nama_pembayar,
                'uraian'      => $m->keterangan ?? "Penerimaan {$m->tipe_transaksi}",
                'nominal'     => (float) $m->jumlah_diterima,
                'metode'      => strtoupper($m->metode_bayar),
                'kasir'       => $m->kasir->name ?? 'Kasir Kabar Priangan',
                'is_void'     => (bool) $m->status_void,
            ]);
        }

        // 2. Kas Keluar (KO)
        $keluarQ = KasKeluar::with('kasir')->latest('id');
        if ($periodeTipe === 'hari' && !empty($tanggal)) {
            $keluarQ->whereDate('tanggal_keluar', $tanggal);
        } elseif ($periodeTipe === 'bulan' && !empty($bulan) && !empty($tahun)) {
            $keluarQ->whereYear('tanggal_keluar', $tahun)->whereMonth('tanggal_keluar', $bulan);
        } elseif ($periodeTipe === 'tahun' && !empty($tahun)) {
            $keluarQ->whereYear('tanggal_keluar', $tahun);
        }

        if ($search) {
            $keluarQ->where(function($q) use ($search) {
                $q->where('no_bkk', 'like', "%{$search}%")
                  ->orWhere('no_register_anggaran', 'like', "%{$search}%")
                  ->orWhere('diberikan_kepada', 'like', "%{$search}%")
                  ->orWhere('nama_penerima', 'like', "%{$search}%");
            });
        }
        foreach ($keluarQ->take(50)->get() as $k) {
            $dokumenList->push((object)[
                'id'          => $k->id,
                'no_dokumen'  => $k->no_bkk,
                'tipe'        => 'KO',
                'jenis_nama'  => 'Kas Keluar (KO - ' . $k->nama_divisi . ')',
                'kode_bagian' => $k->kode_bagian,
                'kode_coa'    => $k->kode_perkiraan,
                'tanggal'     => $k->tanggal_keluar ? Carbon::parse($k->tanggal_keluar)->format('d/m/Y') : '-',
                'pihak'       => $k->diberikan_kepada ?? $k->nama_penerima,
                'uraian'      => $k->keterangan ?? "Pencairan " . ($k->kategori_beban ?? 'Umum'),
                'nominal'     => (float) $k->jumlah_keluar,
                'metode'      => strtoupper($k->metode_bayar === 'kas_fisik' ? 'Kas Fisik' : 'Transfer'),
                'kasir'       => $k->kasir->name ?? 'Kasir Kabar Priangan',
                'is_void'     => (bool) $k->status_void,
            ]);
        }

        if ($jenisFilter !== 'all') {
            $dokumenList = $dokumenList->filter(function($doc) use ($jenisFilter) {
                return $doc->tipe === $jenisFilter;
            });
        }

        return view('pages.kasir.utilitas.cetak-ulang', compact(
            'dokumenList',
            'search',
            'jenisFilter',
            'tanggal',
            'periodeTipe',
            'bulan',
            'tahun'
        ));
    }

    /**
     * Utilitas Kontrol: Menu Buka Kembali Kas (Reopen Shift)
     * Membutuhkan Otorisasi / Perizinan dari Manager Keuangan atau Bagian Keuangan
     */
    public function bukaKasIndex(Request $request)
    {
        $search = $request->input('search');
        $periodeTipe = $request->input('periode_tipe', $request->has('tanggal') && !$request->has('periode_tipe') ? 'hari' : 'semua');
        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $bulan = $request->input('bulan', date('m'));
        $tahun = $request->input('tahun', date('Y'));
        $statusFilter = $request->input('status', 'all');

        $query = ShiftKasir::with(['kasir', 'reopenRequester', 'reopenApprover'])
            ->latest('id');

        if ($periodeTipe === 'hari' && !empty($tanggal)) {
            $query->where(function($q) use ($tanggal) {
                $q->whereDate('tanggal_shift', $tanggal)
                  ->orWhereDate('tgl_shift', $tanggal);
            });
        } elseif ($periodeTipe === 'bulan' && !empty($bulan) && !empty($tahun)) {
            $query->where(function($q) use ($bulan, $tahun) {
                $q->where(function($sub) use ($bulan, $tahun) {
                    $sub->whereYear('tanggal_shift', $tahun)->whereMonth('tanggal_shift', $bulan);
                })->orWhere(function($sub) use ($bulan, $tahun) {
                    $sub->whereYear('tgl_shift', $tahun)->whereMonth('tgl_shift', $bulan);
                });
            });
        } elseif ($periodeTipe === 'tahun' && !empty($tahun)) {
            $query->where(function($q) use ($tahun) {
                $q->whereYear('tanggal_shift', $tahun)
                  ->orWhereYear('tgl_shift', $tahun);
            });
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->whereDate('tanggal_shift', 'like', "%{$search}%")
                  ->orWhereDate('tgl_shift', 'like', "%{$search}%")
                  ->orWhere('catatan_serah_terima', 'like', "%{$search}%")
                  ->orWhere('reopen_reason', 'like', "%{$search}%")
                  ->orWhereHas('kasir', function($sub) use ($search) {
                      $sub->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($statusFilter === 'requested') {
            $query->where('reopen_status', 'requested');
        } elseif ($statusFilter === 'closed') {
            $query->whereIn('status', ['closed', 'ditutup']);
        } elseif ($statusFilter === 'open') {
            $query->whereIn('status', ['open', 'aktif']);
        }

        $shifts = $query->paginate(15);

        $currentUser = Auth::user();
        $isFinanceManager = $currentUser && (
            $currentUser->isAdmin() ||
            in_array($currentUser->role, ['accounting', 'keuangan', 'admin_keuangan', 'kepala_divisi'])
        );

        return view('pages.kasir.utilitas.buka-kas', compact(
            'shifts',
            'search',
            'tanggal',
            'periodeTipe',
            'bulan',
            'tahun',
            'statusFilter',
            'isFinanceManager'
        ));
    }

    /**
     * Pengajuan Buka Kembali Kas oleh Kasir (Berita Acara Re-open Shift)
     */
    public function ajukanBukaKembaliKas(Request $request, $id)
    {
        $shift = ShiftKasir::findOrFail($id);

        if ($shift->status !== 'closed' && $shift->status !== 'ditutup') {
            return redirect()->back()->with('error', 'Hanya shift kasir yang berstatus CLOSED (TUTUP) yang dapat diajukan untuk dibuka kembali!');
        }

        $targetDate = Carbon::parse($shift->tanggal_shift ?? $shift->tgl_shift)->toDateString();
        $periodeTarget = substr($targetDate, 0, 7);
        if (Schema::hasTable('periode_akuntansi') && PeriodeAkuntansi::isPeriodeLocked($periodeTarget)) {
            return redirect()->back()->with('error', "Periode akuntansi {$periodeTarget} sudah ditutup permanen (Close Book). Pengajuan buka kembali kas ditolak.");
        }

        $beritaAcara = $request->input('berita_acara_reopen')
            ?: $request->input('alasan')
            ?: $request->input('alasan_buka_kembali');
        $request->merge(['alasan' => $beritaAcara]);

        $request->validate([
            'alasan' => 'required|string|min:5',
        ]);

        $shift->update([
            'reopen_requested'    => true,
            'reopen_status'       => 'requested',
            'reopen_reason'       => $beritaAcara,
            'berita_acara_reopen' => $beritaAcara,
            'reopen_requested_by' => Auth::id(),
            'reopen_requested_at' => Carbon::now(),
            'reopen_notes'        => null,
        ]);

        // Rekam / sinkronisasi ke tabel memo_unlocks agar tampil di Akuntansi
        MemoUnlock::create([
            'nomor_memo'          => MemoUnlock::generateNomorMemoKasir(),
            'tanggal_target'      => $targetDate,
            'kategori_urgensi'    => 'Buka Shift Kasir',
            'nama_pemasang'       => 'Shift Kasir #' . $shift->id . ' (' . ($shift->kasir->name ?? 'Kasir') . ')',
            'alasan'              => $beritaAcara,
            'tujuan_divisi'       => 'kasir',
            'status_akuntansi'    => 'PENDING',
            'status'              => 'OPEN',
            'diketahui_oleh'      => Auth::user()->name ?? 'Kasir',
            'dibuka_oleh_user_id' => Auth::id(),
            'dibuka_pada'         => Carbon::now(),
        ]);

        if (Schema::hasTable('audit_log_akuntansi')) {
            AuditLogAkuntansi::catat(
                'AJUKAN_CUTOFF',
                'KASIR',
                "Pengajuan Buka Kembali Shift Kasir #{$shift->id} tanggal {$targetDate} oleh " . (Auth::user()->name ?? 'Kasir') . ". Alasan: {$beritaAcara}"
            );
        }

        $tgl = Carbon::parse($shift->tanggal_shift ?? $shift->tgl_shift)->format('d/m/Y');

        return redirect()->back()->with('success', "Pengajuan Berita Acara Buka Kembali Kas tanggal {$tgl} berhasil dikirim! Menunggu ACC resmi dari Accounting / Admin / Manager Keuangan.");
    }

    /**
     * Setujui / Otorisasi Buka Kembali Kas (Hanya oleh / dengan kredensial Accounting / Admin / Manager Keuangan)
     */
    public function setujuiBukaKembaliKas(Request $request, $id)
    {
        $shift = ShiftKasir::findOrFail($id);

        if (!in_array($shift->status, ['closed', 'ditutup'], true)) {
            return redirect()->back()->with('error', 'Shift kasir sudah berstatus TERBUKA dan tidak perlu disetujui ulang.');
        }

        $targetDate = Carbon::parse($shift->tanggal_shift ?? $shift->tgl_shift)->toDateString();
        $periodeTarget = substr($targetDate, 0, 7);
        if (Schema::hasTable('periode_akuntansi') && PeriodeAkuntansi::isPeriodeLocked($periodeTarget)) {
            return redirect()->back()->with('error', "Periode akuntansi {$periodeTarget} sudah ditutup permanen (Close Book). Otorisasi buka kembali kas ditolak.");
        }

        $currentUser = Auth::user();
        $isCurrentFinance = $currentUser && (
            $currentUser->isAdmin() ||
            in_array($currentUser->role, ['accounting', 'keuangan', 'admin_keuangan', 'kepala_divisi'])
        );

        $approver = null;

        // Jika user yang sedang login adalah Accounting / Manager Keuangan / Admin, bisa langsung ACC
        if ($isCurrentFinance) {
            $approver = $currentUser;
        } else {
            // Jika login sebagai Kasir biasa, verifikasi kredensial Accounting / Manager Keuangan yang mendampingi
            $request->validate([
                'manager_email'    => 'required|email',
                'manager_password' => 'required|string',
            ], [
                'manager_email.required'    => 'Email Accounting / Manager Keuangan wajib diisi untuk otorisasi!',
                'manager_password.required' => 'Password Accounting / Manager Keuangan wajib diisi!',
            ]);

            $manager = User::where('email', $request->manager_email)->first();

            if (!$manager || !Hash::check($request->manager_password, $manager->password)) {
                return redirect()->back()->with('error', 'Otorisasi Gagal: Email atau Password Accounting / Manager Keuangan salah!');
            }

            if (!$manager->isAdmin() && !in_array($manager->role, ['accounting', 'keuangan', 'admin_keuangan', 'kepala_divisi'])) {
                return redirect()->back()->with('error', 'Otorisasi Ditolak: Akun tersebut bukan Role Accounting / Admin / Manager Keuangan yang berwenang!');
            }

            $approver = $manager;
        }

        return DB::transaction(function () use ($shift, $approver, $request, $targetDate) {
            // 1. Unpull & Reverse jurnal pembayaran/mutasi/beban tanggal terkait TERLEBIH DAHULU
            // sebelum flag is_pulled_accounting kas_masuks diubah agar rollback Sirkulasi/Beban akurat,
            // sekaligus menahan faktur sementara dari modul Faktur & Inkaso sampai ditarik ulang.
            $catatanAcc = $request->input('catatan', 'Berita Acara Re-open Disetujui oleh ' . $approver->name);
            app(\App\Services\AccountingService::class)->unpullPembayaranByDate(
                $targetDate,
                null,
                "Re-open Shift Kasir #{$shift->id} oleh {$approver->name}: {$catatanAcc}"
            );

            // 2. Ubah status shift kembali menjadi 'open'
            $shift->update([
                'status'              => 'open',
                'reopen_requested'    => false,
                'reopen_status'       => 'approved',
                'reopen_approved_by'  => $approver->id,
                'reopen_approved_at'  => Carbon::now(),
                'reopen_notes'        => $catatanAcc,
            ]);

            // 3. Buka kembali seluruh transaksi kas masuk dan keluar pada shift ini
            KasMasuk::where('shift_id', $shift->id)->update([
                'is_closed'             => false,
                'is_pulled_accounting'  => false,
                'status_tarik_akunting' => false,
            ]);

            KasKeluar::where('shift_id', $shift->id)->update([
                'is_closed'             => false,
                'is_pulled_accounting'  => false,
                'status_tarik_akunting' => false,
            ]);

            // 4. Sinkronisasi status di tabel memo_unlocks
            MemoUnlock::forDivision('kasir')
                ->whereDate('tanggal_target', $targetDate)
                ->where('status_akuntansi', 'PENDING')
                ->latest('id')
                ->first()
                ?->update([
                    'status_akuntansi'        => 'APPROVED',
                    'status'                  => 'OPEN',
                    'direspon_oleh_user_id'   => $approver->id,
                    'diterima_akuntansi_pada' => Carbon::now(),
                    'direspon_pada'           => Carbon::now(),
                    'catatan_akuntansi'       => $catatanAcc,
                ]);

            if (Schema::hasTable('audit_log_akuntansi')) {
                AuditLogAkuntansi::catat(
                    'BUKA_KUNCI',
                    'KASIR',
                    "Persetujuan Buka Kembali Shift Kasir #{$shift->id} tanggal {$targetDate} oleh {$approver->name}. Faktur terkait ditahan & jurnal GL terkait di-reverse. Catatan: {$catatanAcc}"
                );
            }

            $tgl = Carbon::parse($targetDate)->format('d/m/Y');

            return redirect()->back()->with('success', "Kas Harian tanggal {$tgl} BERHASIL DIBUKA KEMBALI berdasarkan Berita Acara yang di-ACC oleh {$approver->name} ({$approver->role})! Jurnal GL terkait telah di-reverse, faktur/piutang ditahan sementara, dan form koreksi kasir aktif kembali.");
        });
    }

    /**
     * Tolak Permohonan Buka Kembali Kas oleh Accounting / Manager Keuangan
     */
    public function tolakBukaKembaliKas(Request $request, $id)
    {
        $shift = ShiftKasir::findOrFail($id);
        $currentUser = Auth::user();

        if (!$currentUser->isAdmin() && !in_array($currentUser->role, ['accounting', 'keuangan', 'admin_keuangan', 'kepala_divisi'])) {
            return redirect()->back()->with('error', 'Anda tidak memiliki wewenang untuk menolak permohonan pembukaan kas!');
        }

        if (!in_array($shift->status, ['closed', 'ditutup'], true) || $shift->reopen_status !== 'requested') {
            return redirect()->back()->with('error', 'Hanya pengajuan buka kembali kas yang sedang menunggu otorisasi (requested) yang dapat ditolak.');
        }

        $request->validate([
            'alasan_penolakan' => 'required|string|min:3',
        ]);

        $shift->update([
            'reopen_requested'   => false,
            'reopen_status'      => 'rejected',
            'reopen_approved_by' => $currentUser->id,
            'reopen_approved_at' => Carbon::now(),
            'reopen_notes'       => 'Ditolak: ' . $request->alasan_penolakan,
        ]);

        // Sinkronisasi penolakan ke tabel memo_unlocks
        $targetDate = Carbon::parse($shift->tanggal_shift ?? $shift->tgl_shift)->toDateString();
        MemoUnlock::forDivision('kasir')
            ->whereDate('tanggal_target', $targetDate)
            ->where('status_akuntansi', 'PENDING')
            ->latest('id')
            ->first()
            ?->update([
                'status_akuntansi'      => 'REJECTED',
                'status'                => 'CLOSED',
                'direspon_oleh_user_id' => $currentUser->id,
                'ditolak_pada'          => Carbon::now(),
                'direspon_pada'         => Carbon::now(),
                'catatan_akuntansi'     => 'Ditolak: ' . $request->alasan_penolakan,
            ]);

        if (Schema::hasTable('audit_log_akuntansi')) {
            AuditLogAkuntansi::catat(
                'TOLAK_KUNCI',
                'KASIR',
                "Penolakan Buka Kembali Shift Kasir #{$shift->id} tanggal {$targetDate} oleh {$currentUser->name}. Alasan: {$request->alasan_penolakan}"
            );
        }

        $tgl = Carbon::parse($targetDate)->format('d/m/Y');

        return redirect()->back()->with('error', "Permohonan Buka Kembali Kas tanggal {$tgl} telah ditolak oleh {$currentUser->name}.");
    }

    /**
     * Riwayat Memo Buka Kembali Kas (Divisi Kasir)
     */
    public function memoHistory(Request $request)
    {
        $query = MemoUnlock::where('tujuan_divisi', 'kasir')->with(['dibukaOleh', 'diresponOleh']);

        $q = trim((string) $request->input('q', ''));
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('nomor_memo', 'like', "%{$q}%")
                    ->orWhere('alasan', 'like', "%{$q}%")
                    ->orWhere('diketahui_oleh', 'like', "%{$q}%")
                    ->orWhere('catatan_akuntansi', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status')) {
            $status = strtoupper((string) $request->status);
            if ($status === 'APPROVED') {
                $query->whereIn('status_akuntansi', ['APPROVED', 'OPEN', 'DISETUJUI']);
            } elseif ($status === 'REJECTED') {
                $query->whereIn('status_akuntansi', ['REJECTED', 'DITOLAK']);
            } else {
                $query->where('status_akuntansi', $status);
            }
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal_target', $request->tanggal);
        }

        $memos = $query->latest('id')->paginate(15)->withQueryString();

        $stats = [
            'total'    => MemoUnlock::where('tujuan_divisi', 'kasir')->count(),
            'pending'  => MemoUnlock::where('tujuan_divisi', 'kasir')->where('status_akuntansi', 'PENDING')->count(),
            'approved' => MemoUnlock::where('tujuan_divisi', 'kasir')->whereIn('status_akuntansi', ['APPROVED', 'OPEN', 'DISETUJUI'])->count(),
            'rejected' => MemoUnlock::where('tujuan_divisi', 'kasir')->whereIn('status_akuntansi', ['REJECTED', 'DITOLAK'])->count(),
        ];

        return view('pages.kasir.memo.history', compact('memos', 'stats'))
            ->with([
                'q'       => $q,
                'status'  => $request->status,
                'tanggal' => $request->tanggal,
            ]);
    }

    /**
     * Cetak Lembar Memo Resmi Pembukaan Kasir Berkop
     */
    public function cetakMemo(string $id)
    {
        $memo = MemoUnlock::with(['dibukaOleh', 'diresponOleh'])->findOrFail($id);
        return view('pages.kasir.memo.cetak', compact('memo'));
    }

    /**
     * API Lookup: Scan Barcode Faktur Iklan (Koran, Online, Priangan TV, Faktur Keuangan)
     */
    public function scanIklan(Request $request)
    {
        $rawCode = trim($request->get('qr', $request->get('barcode', $request->get('q', $request->get('code', '')))));
        if (empty($rawCode)) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan scan QR Code atau masukkan nomor faktur / BSK terlebih dahulu.'
            ], 400);
        }

        // 0. Jika kode berasal dari QR Code BSK Inkaso (BSK-...)
        $setoranBsk = $this->findSetoranByToken($rawCode);
        if ($setoranBsk) {
            if ($setoranBsk->status_approval === 'approved') {
                $waktuApprove = $setoranBsk->approved_at ? $setoranBsk->approved_at->format('d/m/Y H:i') : '-';
                $namaKasir = $setoranBsk->kasir->name ?? 'Kasir';

                return response()->json([
                    'success'         => false,
                    'already_scanned' => true,
                    'is_bsk'          => true,
                    'status_approval' => 'approved',
                    'message'         => "QR Code BSK {$setoranBsk->no_bsk} sudah pernah di-scan dan disetujui oleh {$namaKasir} pada {$waktuApprove} WIB (No. BKM: {$setoranBsk->no_kuitansi_kasir}), sehingga tidak perlu diinput 2 kali.",
                ], 409);
            }

            if ($setoranBsk->status_approval === 'rejected') {
                return response()->json([
                    'success'         => false,
                    'already_scanned' => true,
                    'is_bsk'          => true,
                    'status_approval' => 'rejected',
                    'message'         => "QR Code BSK {$setoranBsk->no_bsk} sebelumnya sudah ditolak oleh kasir ({$setoranBsk->catatan_kasir}).",
                ], 409);
            }

            return response()->json([
                'success' => true,
                'is_bsk'  => true,
                'data'    => $this->formatSetoranInkasoPayload($setoranBsk),
            ]);
        }

        if (preg_match('/BSK-[A-Z0-9_-]+/i', $rawCode, $bskMiss)) {
            return response()->json([
                'success' => false,
                'is_bsk'  => true,
                'message' => "Data QR Code atau nomor BSK '{$bskMiss[0]}' tidak ditemukan.",
            ], 404);
        }

        $code = trim($rawCode);
        if (str_contains($code, '|')) {
            $parsedQr = app(\App\Services\FakturQrService::class)->parseQrPayload($code);
            if (!empty($parsedQr['no_faktur'])) {
                $code = trim((string) $parsedQr['no_faktur']);
            }
        }
        $codeClean = preg_replace('/[^A-Za-z0-9_-]/', '', $code);

        // 0. Cari di PaketIklan jika faktur paket
        if (\Illuminate\Support\Facades\Schema::hasTable('paket_iklan')) {
            $pktScan = \App\Models\PaketIklan::where('nofaktur_paket', $code)
                ->orWhere('nofaktur_paket', $codeClean)
                ->orWhere('nofaktur_paket', 'like', "%{$code}%")
                ->first();
            if ($pktScan) {
                $tglPktScan = $pktScan->tanggal_transaksi ? Carbon::parse($pktScan->tanggal_transaksi)->format('d/m/Y') : Carbon::today()->format('d/m/Y');
                return response()->json([
                    'success' => true,
                    'data' => [
                        'type'          => 'paket',
                        'id'            => $pktScan->id,
                        'no_faktur'     => $pktScan->nofaktur_paket,
                        'faktur'        => $pktScan->nofaktur_paket,
                        'customer'      => $pktScan->nama_pemasang,
                        'nama_klien'    => $pktScan->nama_pemasang,
                        'tanggal_muat'  => $tglPktScan,
                        'tanggalMuat'   => $tglPktScan,
                        'total_tagihan' => (float) $pktScan->total_tagihan,
                        'totalTagihan'  => (float) $pktScan->total_tagihan,
                        'sudah_dibayar' => (float) $pktScan->jumlah_bayar,
                        'sisa_piutang'  => (float) $pktScan->piutang,
                        'sisa'          => (float) $pktScan->piutang,
                        'media'         => 'Paket Media',
                        'sales'         => $pktScan->sales_nama ?? '-',
                        'is_lunas'      => (float) $pktScan->piutang <= 0,
                    ]
                ]);
            }
        }

        // 1. Cari di TransaksiKoran
        $koran = TransaksiKoran::where('nofakturkoran', $code)
            ->orWhere('nofakturkoran', $codeClean)
            ->orWhere('nofakturkoran', 'like', "%{$code}%")
            ->orWhere('id', $code)
            ->first();

        if ($koran) {
            $tglMuat = $koran->tanggal_muatkoran 
                ? Carbon::parse($koran->tanggal_muatkoran)->format('d/m/Y')
                : ($koran->tanggal_transaksikoran ? Carbon::parse($koran->tanggal_transaksikoran)->format('d/m/Y') : Carbon::today()->format('d/m/Y'));
            
            return response()->json([
                'success' => true,
                'data' => [
                    'type'          => 'koran',
                    'id'            => $koran->id,
                    'no_faktur'     => $koran->nofakturkoran,
                    'faktur'        => $koran->nofakturkoran,
                    'customer'      => $koran->nama_pemasangkoran,
                    'nama_klien'    => $koran->nama_pemasangkoran,
                    'tanggal_muat'  => $tglMuat,
                    'tanggalMuat'   => $tglMuat,
                    'total_tagihan' => (float) $koran->totaltagihan_transaksikoran,
                    'totalTagihan'  => (float) $koran->totaltagihan_transaksikoran,
                    'sudah_dibayar' => (float) $koran->jumlahbayar_transaksikoran,
                    'sisa_piutang'  => (float) $koran->piutang_transaksikoran,
                    'sisa'          => (float) $koran->piutang_transaksikoran,
                    'media'         => 'Koran Cetak',
                    'sales'         => $koran->sales_iklankoran ?? '-',
                    'is_lunas'      => (float) $koran->piutang_transaksikoran <= 0
                ]
            ]);
        }

        // 2. Cari di TransaksiOnline
        $online = TransaksiOnline::where('nofakturonline', $code)
            ->orWhere('nofakturonline', $codeClean)
            ->orWhere('nofakturonline', 'like', "%{$code}%")
            ->orWhere('id', $code)
            ->first();

        if ($online) {
            $tglMuat = $online->tanggal_muatiklanonline 
                ? Carbon::parse($online->tanggal_muatiklanonline)->format('d/m/Y')
                : ($online->tanggal_transaksionline ? Carbon::parse($online->tanggal_transaksionline)->format('d/m/Y') : Carbon::today()->format('d/m/Y'));

            return response()->json([
                'success' => true,
                'data' => [
                    'type'          => 'online',
                    'id'            => $online->id,
                    'no_faktur'     => $online->nofakturonline,
                    'faktur'        => $online->nofakturonline,
                    'customer'      => $online->nama_pemasangonline,
                    'nama_klien'    => $online->nama_pemasangonline,
                    'tanggal_muat'  => $tglMuat,
                    'tanggalMuat'   => $tglMuat,
                    'total_tagihan' => (float) $online->totaltagihan_transaksionline,
                    'totalTagihan'  => (float) $online->totaltagihan_transaksionline,
                    'sudah_dibayar' => (float) $online->jumlahbayar_transaksionline,
                    'sisa_piutang'  => (float) $online->piutang_transaksionline,
                    'sisa'          => (float) $online->piutang_transaksionline,
                    'media'         => 'Media Online',
                    'sales'         => $online->sales_iklanonline ?? '-',
                    'is_lunas'      => (float) $online->piutang_transaksionline <= 0
                ]
            ]);
        }

        // 3. Cari di TransaksiPriangan (TV)
        $tv = TransaksiPriangan::where('nofakturpriangan', $code)
            ->orWhere('nofakturpriangan', $codeClean)
            ->orWhere('nofakturpriangan', 'like', "%{$code}%")
            ->orWhere('id', $code)
            ->first();

        if ($tv) {
            $tglMuat = $tv->tanggal_muatiklanpriangan 
                ? Carbon::parse($tv->tanggal_muatiklanpriangan)->format('d/m/Y')
                : ($tv->tanggal_transaksipriangan ? Carbon::parse($tv->tanggal_transaksipriangan)->format('d/m/Y') : Carbon::today()->format('d/m/Y'));

            return response()->json([
                'success' => true,
                'data' => [
                    'type'          => 'tv',
                    'id'            => $tv->id,
                    'no_faktur'     => $tv->nofakturpriangan,
                    'faktur'        => $tv->nofakturpriangan,
                    'customer'      => $tv->nama_pemasangpriangan,
                    'nama_klien'    => $tv->nama_pemasangpriangan,
                    'tanggal_muat'  => $tglMuat,
                    'tanggalMuat'   => $tglMuat,
                    'total_tagihan' => (float) $tv->totaltagihan_transaksipriangan,
                    'totalTagihan'  => (float) $tv->totaltagihan_transaksipriangan,
                    'sudah_dibayar' => (float) $tv->jumlahbayar_transaksipriangan,
                    'sisa_piutang'  => (float) $tv->piutang_transaksipriangan,
                    'sisa'          => (float) $tv->piutang_transaksipriangan,
                    'media'         => 'Priangan TV',
                    'sales'         => $tv->sales_iklanpriangan ?? '-',
                    'is_lunas'      => (float) $tv->piutang_transaksipriangan <= 0
                ]
            ]);
        }

        // 4. Cari di Faktur (Accounting / Invoice)
        $faktur = Faktur::with('customer')
            ->where('no_faktur', $code)
            ->orWhere('no_faktur', $codeClean)
            ->orWhere('no_faktur', 'like', "%{$code}%")
            ->orWhere('id', $code)
            ->first();

        if ($faktur) {
            return response()->json([
                'success' => true,
                'data' => [
                    'type'          => 'faktur',
                    'id'            => $faktur->id,
                    'no_faktur'     => $faktur->no_faktur,
                    'faktur'        => $faktur->no_faktur,
                    'customer'      => $faktur->customer->nama_customer ?? 'Klien Faktur',
                    'nama_klien'    => $faktur->customer->nama_customer ?? 'Klien Faktur',
                    'tanggal_muat'  => Carbon::parse($faktur->tanggal_faktur)->format('d/m/Y'),
                    'tanggalMuat'   => Carbon::parse($faktur->tanggal_faktur)->format('d/m/Y'),
                    'total_tagihan' => (float) $faktur->total_tagihan,
                    'totalTagihan'  => (float) $faktur->total_tagihan,
                    'sudah_dibayar' => (float) $faktur->total_terbayar,
                    'sisa_piutang'  => (float) $faktur->sisa_piutang,
                    'sisa'          => (float) $faktur->sisa_piutang,
                    'media'         => 'Faktur Umum',
                    'sales'         => '-',
                    'is_lunas'      => (float) $faktur->sisa_piutang <= 0
                ]
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => "Data QR Code atau faktur iklan dengan nomor '{$code}' tidak ditemukan."
        ], 404);
    }

    /**
     * API Lookup: Scan Barcode Agen / Surat Jalan Sirkulasi
     */
    public function scanSirkulasi(Request $request)
    {
        $rawCode = trim((string) $request->get('qr', $request->get('barcode', $request->get('q', $request->get('code', '')))));
        if ($rawCode === '') {
            return response()->json([
                'success' => false,
                'message' => 'Kode agen atau barcode tidak boleh kosong.',
            ], 400);
        }

        $code = trim($rawCode);
        $codeClean = preg_replace('/[^A-Za-z0-9_-]/', '', $code);
        $mode = $request->input('mode', 'barcode');
        $periodeInput = trim((string) $request->input('periode', Carbon::now()->format('Y-m')));

        try {
            $carbonPeriode = Carbon::parse($periodeInput . '-01');
            $periodeBulan = $carbonPeriode->format('Y-m');
            $bulanLabel = $carbonPeriode->translatedFormat('F Y');
        } catch (\Exception $e) {
            $periodeBulan = Carbon::now()->format('Y-m');
            $bulanLabel = Carbon::now()->translatedFormat('F Y');
        }

        // 1. Prioritaskan pencocokan exact kode_agen (case-insensitive)
        $agen = Agen::whereRaw('LOWER(kode_agen) = ?', [strtolower($code)])
            ->when($codeClean !== '', fn ($q) => $q->orWhereRaw('LOWER(kode_agen) = ?', [strtolower($codeClean)]))
            ->first();

        $matchedFaktur = null;

        // 2. Jika belum cocok exact kode_agen, cek nomor Faktur Bulanan Sirkulasi atau Faktur Master Sirkulasi
        if (!$agen) {
            $matchedFaktur = SirkulasiFakturBulanan::whereRaw('LOWER(no_faktur) = ?', [strtolower($code)])
                ->when($codeClean !== '', fn ($q) => $q->orWhereRaw('LOWER(no_faktur) = ?', [strtolower($codeClean)]))
                ->orWhere('no_faktur', 'like', "%{$code}%")
                ->first();

            if ($matchedFaktur) {
                $agen = Agen::find($matchedFaktur->agen_id);
                if ($agen) {
                    $periodeBulan = $matchedFaktur->periode_bulan;
                    $bulanLabel = Carbon::parse($matchedFaktur->periode_bulan . '-01')->translatedFormat('F Y');
                }
            } else {
                $fakturMaster = Faktur::with('customer')
                    ->where('kategori', 'sirkulasi')
                    ->where(function ($q) use ($code, $codeClean) {
                        $q->whereRaw('LOWER(no_faktur) = ?', [strtolower($code)]);
                        if ($codeClean !== '') {
                            $q->orWhereRaw('LOWER(no_faktur) = ?', [strtolower($codeClean)]);
                        }
                    })
                    ->first();
                if ($fakturMaster) {
                    $agen = $this->resolveAgenFromFaktur($fakturMaster);
                }
            }
        }

        // 3. Fallback pencarian parsial untuk input manual maupun barcode
        if (!$agen) {
            $candidates = Agen::where(function ($q) use ($code, $codeClean) {
                    $q->where('kode_agen', 'like', "%{$code}%")
                      ->orWhere('nama_agen', 'like', "%{$code}%");
                    if ($codeClean !== '' && $codeClean !== $code) {
                        $q->orWhere('kode_agen', 'like', "%{$codeClean}%");
                    }
                })
                ->orderBy('kode_agen')
                ->take(8)
                ->get();

            if ($candidates->count() === 1) {
                $agen = $candidates->first();
            } elseif ($candidates->count() > 1 && $mode === 'manual') {
                return response()->json([
                    'success'    => false,
                    'multiple'   => true,
                    'message'    => 'Ditemukan beberapa agen yang cocok. Silakan pilih agen dari daftar atau lengkapi kode agen.',
                    'candidates' => $candidates->map(fn ($item) => [
                        'id'        => $item->id,
                        'kode_agen' => $item->kode_agen,
                        'nama_agen' => $item->nama_agen,
                        'wilayah'   => $item->wilayah ?? '-',
                    ])->values(),
                ]);
            } elseif ($candidates->count() > 1) {
                $agen = $candidates->first();
            }
        }

        if (!$agen) {
            return response()->json([
                'success' => false,
                'message' => "Data agen koran dengan kode / barcode '{$code}' tidak ditemukan.",
            ], 404);
        }

        $fakturBerjalan = $matchedFaktur ?: SirkulasiFakturBulanan::where('periode_bulan', $periodeBulan)
            ->where('agen_id', $agen->id)
            ->first();

        $saldoPiutang = $fakturBerjalan ? (float) $fakturBerjalan->sisa_piutang : (float) $agen->saldo_piutang;

        $riwayatAgenQuery = KasMasuk::where(function ($q) {
                $q->where('tipe_transaksi', 'sirkulasi')->orWhere('kode_bagian', '02');
            })
            ->where(function ($q) use ($agen) {
                $q->where('ref_id', $agen->id)
                  ->orWhere('kode_agen_ref', $agen->kode_agen);
            })
            ->where(function ($q) {
                $q->where('status_void', false)->orWhereNull('status_void');
            });

        $unpulledQuery = (clone $riwayatAgenQuery)->where(function ($q) {
            $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting');
        });
        $pendingUnpulledTotal = (float) (clone $unpulledQuery)->sum('jumlah_dibayar');
        $pendingUnpulledCount = (clone $unpulledQuery)->count();

        $riwayatPeriodCount = (clone $riwayatAgenQuery)
            ->where(function ($q) use ($periodeBulan) {
                $year = (int) substr($periodeBulan, 0, 4);
                $month = (int) substr($periodeBulan, 5, 2);
                $q->where(fn ($sub) => $sub->where('tahun_faktur_asal', $year)->where('bulan_faktur_asal', $month))
                  ->orWhere(fn ($sub) => $sub->whereYear('tgl_transaksi', $year)->whereMonth('tgl_transaksi', $month));
            })
            ->count();

        $nextPembayaranKe = $riwayatPeriodCount + 1;
        $riwayatTerakhir = (clone $riwayatAgenQuery)
            ->latest('id')
            ->take(5)
            ->get()
            ->map(fn ($km) => [
                'id'                   => $km->id,
                'no_kuitansi'          => $km->no_kuitansi ?? $km->no_bkm,
                'tanggal'              => ($km->tanggal_terima ?? $km->tgl_transaksi)?->format('d/m/Y') ?? '-',
                'nominal'              => (float) ($km->jumlah_dibayar > 0 ? $km->jumlah_dibayar : $km->jumlah_diterima),
                'metode_bayar'         => strtoupper((string) $km->metode_bayar),
                'keterangan'           => $km->keterangan,
                'is_pulled_accounting' => (bool) $km->is_pulled_accounting,
            ])
            ->values();

        $defaultKeterangan = "Pembayaran ke-{$nextPembayaranKe} setoran koran {$agen->nama_agen} ({$agen->kode_agen}) Periode {$bulanLabel}"
            . ($fakturBerjalan ? " [Faktur: {$fakturBerjalan->no_faktur}]" : '');

        return response()->json([
            'success' => true,
            'data'    => [
                'id'                     => $agen->id,
                'kode'                   => $agen->kode_agen,
                'kode_agen'              => $agen->kode_agen,
                'nama'                   => $agen->nama_agen,
                'nama_agen'              => $agen->nama_agen,
                'kategori'               => $agen->kategori,
                'kategori_label'         => $agen->kategori === '11' ? 'Agen Besar' : 'Sub-Agen',
                'rute_kode'              => $agen->rute_kode ?? 'R-01',
                'wilayah'                => $agen->wilayah ?? '-',
                'jatah_default'          => (int) $agen->jatah_default,
                'plafon_piutang'         => (float) $agen->plafon_piutang,
                'piutang'                => $saldoPiutang,
                'saldo_piutang'          => $saldoPiutang,
                'bulan'                  => $bulanLabel,
                'periode'                => $periodeBulan,
                'is_lunas'               => $saldoPiutang <= 0,
                'no_faktur'              => $fakturBerjalan?->no_faktur,
                'faktur_id'              => $fakturBerjalan?->id,
                'default_keterangan'     => $defaultKeterangan,
                'pending_unpulled_total' => $pendingUnpulledTotal,
                'pending_unpulled_count' => $pendingUnpulledCount,
                'next_pembayaran_ke'     => $nextPembayaranKe,
                'riwayat_terakhir'       => $riwayatTerakhir,
            ],
        ]);
    }

    /**
     * Halaman Approve & Riwayat Setoran Inkaso khusus Modul Iklan.
     */
    public function penerimaanIklanApproveInkaso(Request $request)
    {
        $request->merge(['kategori' => 'iklan']);
        return $this->penerimaanInkaso($request);
    }

    /**
     * Halaman Approve & Riwayat Setoran Inkaso khusus Modul Sirkulasi Koran Agen.
     */
    public function penerimaanSirkulasiApproveInkaso(Request $request)
    {
        $request->merge(['kategori' => 'sirkulasi']);
        return $this->penerimaanInkaso($request);
    }

    /**
     * Endpoint JSON Live Notifikasi Jumlah BSK Inkaso (tanpa refresh halaman).
     */
    public function badgeCountsInkaso()
    {
        $iklanPending = SetoranInkasoLapangan::where('status_approval', 'pending')
            ->whereNotNull('scanned_at')
            ->whereHas('faktur', fn ($q) => $q->where('kategori', 'iklan'))
            ->count();
        $iklanApproved = SetoranInkasoLapangan::where('status_approval', 'approved')
            ->whereHas('faktur', fn ($q) => $q->where('kategori', 'iklan'))
            ->count();
        $sirkulasiPending = SetoranInkasoLapangan::where('status_approval', 'pending')
            ->whereNotNull('scanned_at')
            ->whereHas('faktur', fn ($q) => $q->where('kategori', 'sirkulasi'))
            ->count();
        $sirkulasiApproved = SetoranInkasoLapangan::where('status_approval', 'approved')
            ->whereHas('faktur', fn ($q) => $q->where('kategori', 'sirkulasi'))
            ->count();

        return response()->json([
            'iklan_pending'      => $iklanPending,
            'iklan_approved'     => $iklanApproved,
            'sirkulasi_pending'  => $sirkulasiPending,
            'sirkulasi_approved' => $sirkulasiApproved,
        ]);
    }

    /**
     * Layar Kasir: Halaman Tunggal Approve & Riwayat Setoran Inkaso (QR Code BSK).
     */
    public function penerimaanInkaso(Request $request)
    {
        $userId = Auth::id() ?? 1;
        $shift = ShiftKasir::where('kasir_id', $userId)
            ->whereIn('status', ['open', 'aktif'])
            ->latest('id')
            ->first();

        if (!$shift) {
            $shift = ShiftKasir::whereIn('status', ['open', 'aktif'])->latest('id')->first();
        }

        $activeTab = in_array($request->query('tab'), ['antrean', 'riwayat'], true)
            ? $request->query('tab')
            : 'antrean';
        $kategoriFilter = in_array($request->query('kategori'), ['sirkulasi', 'iklan'], true)
            ? $request->query('kategori')
            : 'semua';

        $pendingQuery = SetoranInkasoLapangan::with(['faktur.customer', 'petugas', 'penugasan', 'kasir'])
            ->where('status_approval', 'pending')
            ->whereNotNull('scanned_at');

        if ($kategoriFilter !== 'semua') {
            $pendingQuery->whereHas('faktur', fn ($q) => $q->where('kategori', $kategoriFilter));
        }

        $pendingSetoran = $pendingQuery
            ->orderByRaw('CASE WHEN scanned_at IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('scanned_at')
            ->orderBy('id', 'asc')
            ->get();

        $scannedPendingBsk = $pendingSetoran
            ->filter(fn ($s) => $s->scanned_at !== null)
            ->map(fn ($s) => $this->formatSetoranInkasoPayload($s))
            ->values();

        $approvedQuery = SetoranInkasoLapangan::with(['faktur.customer', 'petugas', 'kasMasuk', 'kasir'])
            ->where('status_approval', 'approved');

        if ($kategoriFilter !== 'semua') {
            $approvedQuery->whereHas('faktur', fn ($q) => $q->where('kategori', $kategoriFilter));
        }

        $approvedHariIni = $approvedQuery
            ->latest('approved_at')
            ->take(100)
            ->get();

        $totalPendingNominal = (float) $pendingSetoran->sum('nominal_titipan');
        $totalApprovedNominal = (float) $approvedHariIni->sum('nominal_titipan');

        return view('pages.kasir.penerimaan.inkaso', compact(
            'shift',
            'activeTab',
            'kategoriFilter',
            'pendingSetoran',
            'scannedPendingBsk',
            'approvedHariIni',
            'totalPendingNominal',
            'totalApprovedNominal'
        ));
    }

    /**
     * Resolve Agen Sirkulasi dari Faktur (Faktur Bulanan, identitas Customer AGN-..., atau nama agen).
     */
    private function resolveAgenFromFaktur(?Faktur $faktur, ?SirkulasiFakturBulanan $fBulanan = null, ?string $fallbackNama = null): ?Agen
    {
        if ($fBulanan && $fBulanan->agen_id) {
            $agen = Agen::find($fBulanan->agen_id);
            if ($agen) {
                return $agen;
            }
        }

        if ($fBulanan && !empty($fBulanan->kode_agen)) {
            $agen = Agen::whereRaw('LOWER(kode_agen) = ?', [strtolower(trim((string) $fBulanan->kode_agen))])->first();
            if ($agen) {
                return $agen;
            }
        }

        if ($faktur && $faktur->customer) {
            $identitasRaw = trim((string) ($faktur->customer->identitas ?? ''));
            $identitasClean = preg_replace('/^AGN-/i', '', $identitasRaw);
            $namaCustomer = trim((string) ($faktur->customer->nama_customer ?? ''));

            if ($identitasClean !== '') {
                $agen = Agen::whereRaw('LOWER(kode_agen) = ?', [strtolower($identitasClean)])
                    ->orWhere('kode_agen', $identitasRaw)
                    ->first();
                if ($agen) {
                    return $agen;
                }
            }

            if ($namaCustomer !== '') {
                $agen = Agen::whereRaw('LOWER(nama_agen) = ?', [strtolower($namaCustomer)])->first();
                if ($agen) {
                    return $agen;
                }
            }
        }

        $namaFallback = trim((string) $fallbackNama);
        if ($namaFallback !== '') {
            return Agen::whereRaw('LOWER(nama_agen) = ?', [strtolower($namaFallback)])->first();
        }

        return null;
    }

    private function formatSetoranInkasoPayload(SetoranInkasoLapangan $setoran): array
    {
        $faktur = $setoran->faktur;
        $fBulanan = ($faktur && ($faktur->kategori === 'sirkulasi'))
            ? SirkulasiFakturBulanan::where('no_faktur', $faktur->no_faktur)->first()
            : null;
        $agenSirkulasi = ($faktur && ($faktur->kategori === 'sirkulasi'))
            ? $this->resolveAgenFromFaktur($faktur, $fBulanan, $setoran->nama_pembayar)
            : null;

        $riwayatKasFaktur = collect();
        if ($faktur && !empty($faktur->no_faktur)) {
            $riwayatKasFaktur = KasMasuk::where('no_faktur_ref', $faktur->no_faktur)
                ->where(function ($q) {
                    $q->where('status_void', false)->orWhereNull('status_void');
                })
                ->orderBy('id')
                ->get();
        }

        $unpulledPendingFaktur = (float) $riwayatKasFaktur
            ->filter(fn ($km) => !((bool) $km->is_pulled_accounting))
            ->sum(fn ($km) => (float) ($km->jumlah_dibayar ?? $km->jumlah_diterima ?? 0));

        $sisaResmi = (float) ($faktur->sisa_piutang ?? 0);
        $sisaTersedia = max(0, $sisaResmi - $unpulledPendingFaktur);

        $riwayatFormatted = $riwayatKasFaktur->values()->map(function ($km, $idx) {
            $nominal = (float) ($km->jumlah_dibayar ?? $km->jumlah_diterima ?? 0);
            $tgl = $km->tanggal_terima ?? $km->tgl_transaksi;
            $pulled = (bool) $km->is_pulled_accounting;

            return [
                'pembayaran_ke' => $idx + 1,
                'no_bkm'        => $km->no_bkm ?: $km->no_kuitansi,
                'no_bsk'        => $km->no_kuitansi_sementara ?: '-',
                'tanggal'       => $tgl ? Carbon::parse($tgl)->format('d/m/Y') : '-',
                'nominal'       => $nominal,
                'nominal_rp'    => 'Rp ' . number_format($nominal, 0, ',', '.'),
                'metode'        => strtoupper((string) ($km->metode_bayar ?? 'tunai')),
                'kolektor'      => $km->penagih_inkaso ?: '-',
                'pulled'        => $pulled,
                'status_label'  => $pulled ? 'Sudah Ditarik Akuntansi' : 'Menunggu Tarik Akuntansi',
            ];
        })->all();

        $alamatPembayar = trim((string) ($agenSirkulasi?->alamat ?? $faktur?->customer?->alamat ?? ''));
        $teleponPembayar = trim((string) ($agenSirkulasi?->telepon ?? $faktur?->customer?->no_telepon ?? ''));
        $wilayahPembayar = trim((string) ($agenSirkulasi?->wilayah ?? $faktur?->customer?->kota ?? ''));

        $pendingEarlierCount = $faktur
            ? SetoranInkasoLapangan::where('faktur_id', $faktur->id)
                ->where('status_approval', 'pending')
                ->where('id', '<', $setoran->id)
                ->count()
            : 0;

        return [
            'id'                      => $setoran->id,
            'no_bsk'                  => $setoran->no_bsk,
            'status_approval'         => $setoran->status_approval,
            'nominal_titipan'         => (float) $setoran->nominal_titipan,
            'nominal_rp'              => 'Rp ' . number_format($setoran->nominal_titipan, 0, ',', '.'),
            'metode_bayar'            => strtoupper((string) $setoran->metode_bayar),
            'keterangan_angsuran'     => $setoran->keterangan_angsuran ?: '-',
            'waktu_terima'            => $setoran->waktu_terima_lapangan ? $setoran->waktu_terima_lapangan->format('d/m/Y H:i') : '-',
            'scanned_at'              => $setoran->scanned_at ? $setoran->scanned_at->format('d/m/Y H:i') : '-',
            'petugas_nama'            => $setoran->petugas->name ?? 'Petugas Lapangan',
            'no_faktur'               => $faktur->no_faktur ?? '-',
            'tanggal_faktur'          => $faktur?->tanggal_faktur ? Carbon::parse($faktur->tanggal_faktur)->format('d/m/Y') : '-',
            'jatuh_tempo'             => $faktur?->jatuh_tempo ? Carbon::parse($faktur->jatuh_tempo)->format('d/m/Y') : '-',
            'nama_pembayar'           => $agenSirkulasi ? $agenSirkulasi->nama_agen : $setoran->nama_pembayar,
            'kode_agen'               => $agenSirkulasi?->kode_agen ?: ($faktur?->customer?->identitas ?: null),
            'wilayah'                 => $wilayahPembayar !== '' ? $wilayahPembayar : '-',
            'alamat_pembayar'         => $alamatPembayar !== '' ? $alamatPembayar : '-',
            'telepon_pembayar'        => $teleponPembayar !== '' ? $teleponPembayar : '-',
            'total_tagihan'           => (float) ($faktur->total_tagihan ?? 0),
            'total_tagihan_rp'        => 'Rp ' . number_format($faktur->total_tagihan ?? 0, 0, ',', '.'),
            'total_terbayar_resmi'    => (float) ($faktur->total_terbayar ?? 0),
            'total_terbayar_rp'       => 'Rp ' . number_format($faktur->total_terbayar ?? 0, 0, ',', '.'),
            'sisa_piutang_faktur'     => $sisaResmi,
            'sisa_piutang_rp'         => 'Rp ' . number_format($sisaResmi, 0, ',', '.'),
            'unpulled_pending_faktur' => $unpulledPendingFaktur,
            'unpulled_pending_rp'     => 'Rp ' . number_format($unpulledPendingFaktur, 0, ',', '.'),
            'sisa_tersedia_faktur'    => $sisaTersedia,
            'sisa_tersedia_rp'        => 'Rp ' . number_format($sisaTersedia, 0, ',', '.'),
            'pembayaran_ke'           => count($riwayatFormatted) + $pendingEarlierCount + 1,
            'riwayat_pembayaran'      => $riwayatFormatted,
            'kategori'                => $faktur->kategori ?? 'sirkulasi',
            'approve_url'             => route('kasir.penerimaan.inkaso.approve', $setoran->id),
            'reject_url'              => route('kasir.penerimaan.inkaso.reject', $setoran->id),
            'unstage_url'             => route('kasir.penerimaan.inkaso.unstage', $setoran->id),
        ];
    }

    private function findSetoranByToken(string $token): ?SetoranInkasoLapangan
    {
        $cleanToken = trim((string) urldecode($token));
        if (preg_match('/(BSK-[A-Z0-9_-]+)/i', $cleanToken, $matches)) {
            $cleanToken = strtoupper($matches[1]);
        }

        if ($cleanToken === '') {
            return null;
        }

        return SetoranInkasoLapangan::with(['faktur.customer', 'petugas', 'penugasan', 'kasir'])
            ->where(function ($q) use ($cleanToken) {
                $q->whereRaw('LOWER(barcode_token) = ?', [strtolower($cleanToken)])
                  ->orWhereRaw('LOWER(no_bsk) = ?', [strtolower($cleanToken)]);
            })
            ->first();
    }

    /**
     * API Scan Barcode / QR BSK dari Smartphone Inkaso untuk Kasir.
     */
    public function scanBskApi(Request $request, $token)
    {
        $cleanToken = trim((string) urldecode((string) $token));
        $setoran = $this->findSetoranByToken($cleanToken);

        if (!$setoran) {
            return response()->json([
                'success' => false,
                'message' => "Data QR Code atau nomor BSK '{$cleanToken}' tidak ditemukan."
            ], 404);
        }

        // Anti Double-Scan: tolak jika sudah disetujui atau ditolak sebelumnya
        if ($setoran->status_approval === 'approved') {
            $waktuApprove = $setoran->approved_at ? $setoran->approved_at->format('d/m/Y H:i') : '-';
            $namaKasir = $setoran->kasir->name ?? 'Kasir';

            return response()->json([
                'success'         => false,
                'already_scanned' => true,
                'status_approval' => 'approved',
                'message'         => "QR Code BSK {$setoran->no_bsk} sudah pernah di-scan dan disetujui oleh {$namaKasir} pada {$waktuApprove} WIB (No. BKM: {$setoran->no_kuitansi_kasir}).",
                'data'            => [
                    'id'                => $setoran->id,
                    'no_bsk'            => $setoran->no_bsk,
                    'status_approval'   => $setoran->status_approval,
                    'no_kuitansi_kasir' => $setoran->no_kuitansi_kasir,
                    'approved_at'       => $waktuApprove,
                ],
            ], 409);
        }

        if ($setoran->status_approval === 'rejected') {
            return response()->json([
                'success'         => false,
                'already_scanned' => true,
                'status_approval' => 'rejected',
                'message'         => "QR Code BSK {$setoran->no_bsk} sebelumnya sudah ditolak oleh kasir ({$setoran->catatan_kasir}). Silakan minta petugas inkaso membuat ulang bukti setoran.",
                'data'            => [
                    'id'              => $setoran->id,
                    'no_bsk'          => $setoran->no_bsk,
                    'status_approval' => $setoran->status_approval,
                ],
            ], 409);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->formatSetoranInkasoPayload($setoran),
        ]);
    }

    /**
     * Scan BSK Inkaso ke dalam Antrean Tabel Kasir (Scan dulu semua, cek & approve belakangan).
     */
    public function stageBskScan(Request $request)
    {
        $rawToken = trim((string) ($request->input('token', $request->input('barcode', ''))));
        if ($rawToken === '') {
            return response()->json([
                'success' => false,
                'message' => 'Silakan scan QR Code BSK atau masukkan nomor BSK terlebih dahulu.',
            ], 422);
        }

        $setoran = $this->findSetoranByToken($rawToken);
        if (!$setoran) {
            return response()->json([
                'success' => false,
                'message' => "Data QR Code atau nomor BSK '{$rawToken}' tidak ditemukan.",
            ], 404);
        }

        if ($setoran->status_approval === 'approved') {
            $waktuApprove = $setoran->approved_at ? $setoran->approved_at->format('d/m/Y H:i') : '-';
            $namaKasir = $setoran->kasir->name ?? 'Kasir';

            return response()->json([
                'success'         => false,
                'already_scanned' => true,
                'status_approval' => 'approved',
                'message'         => "QR Code BSK {$setoran->no_bsk} sudah pernah di-scan dan disetujui oleh {$namaKasir} pada {$waktuApprove} WIB (No. BKM: {$setoran->no_kuitansi_kasir}).",
            ], 409);
        }

        if ($setoran->status_approval === 'rejected') {
            return response()->json([
                'success'         => false,
                'already_scanned' => true,
                'status_approval' => 'rejected',
                'message'         => "QR Code BSK {$setoran->no_bsk} sebelumnya sudah ditolak oleh kasir ({$setoran->catatan_kasir}).",
            ], 409);
        }

        $alreadyStaged = $setoran->scanned_at !== null;
        if (!$alreadyStaged) {
            $setoran->scanned_by_kasir_id = Auth::id() ?? 1;
            $setoran->scanned_at = Carbon::now();
            $setoran->save();
            $setoran->refresh();
        }

        return response()->json([
            'success'        => true,
            'already_staged' => $alreadyStaged,
            'message'        => $alreadyStaged
                ? "QR Code BSK {$setoran->no_bsk} sudah ada di tabel hasil scan dan siap dicek."
                : "QR Code BSK {$setoran->no_bsk} berhasil masuk ke tabel verifikasi kasir.",
            'data'           => $this->formatSetoranInkasoPayload($setoran),
        ]);
    }

    /**
     * Keluarkan BSK dari daftar antrean hasil scan (tanpa menolak BSK).
     */
    public function unstageBskScan(Request $request, $id)
    {
        $setoran = SetoranInkasoLapangan::findOrFail($id);

        if ($setoran->status_approval !== 'pending') {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "BSK {$setoran->no_bsk} sudah berstatus {$setoran->status_approval}.",
                ], 409);
            }
            return back()->with('error', "BSK {$setoran->no_bsk} sudah diproses ({$setoran->status_approval}).");
        }

        $setoran->scanned_by_kasir_id = null;
        $setoran->scanned_at = null;
        $setoran->save();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "BSK {$setoran->no_bsk} dikeluarkan dari daftar hasil scan.",
            ]);
        }

        return back()->with('success', "BSK {$setoran->no_bsk} dikeluarkan dari daftar hasil scan.");
    }

    private function resolveActiveOpenShiftForInkaso(): ?ShiftKasir
    {
        $userId = Auth::id() ?? 1;
        $shift = ShiftKasir::where('kasir_id', $userId)
            ->whereIn('status', ['open', 'aktif'])
            ->latest('id')
            ->first();

        if (!$shift) {
            $shift = ShiftKasir::whereIn('status', ['open', 'aktif'])->latest('id')->first();
        }

        return $shift;
    }

    private function executeApproveSetoranInkaso(SetoranInkasoLapangan $setoran, ShiftKasir $shift, int $userId, ?string $catatanKasir = null): array
    {
        if ($setoran->status_approval === 'approved') {
            throw new \RuntimeException("QR Code BSK {$setoran->no_bsk} sudah pernah disetujui sebelumnya dengan No. Kuitansi {$setoran->no_kuitansi_kasir}.", 409);
        }

        if ($setoran->status_approval === 'rejected') {
            throw new \RuntimeException("QR Code BSK {$setoran->no_bsk} sudah ditolak sebelumnya dan tidak dapat disetujui.", 409);
        }

        $faktur = Faktur::lockForUpdate()->findOrFail($setoran->faktur_id);
        $nominalSetor = (float) $setoran->nominal_titipan;

        $unpulledPendingFaktur = (float) KasMasuk::where('no_faktur_ref', $faktur->no_faktur)
            ->where(function ($q) {
                $q->where('status_void', false)->orWhereNull('status_void');
            })
            ->where(function ($q) {
                $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting');
            })
            ->sum('jumlah_dibayar');

        $sisaPiutangTersedia = max(0, (float) $faktur->sisa_piutang - $unpulledPendingFaktur);

        if ($nominalSetor > ($sisaPiutangTersedia + 0.01)) {
            throw new \RuntimeException("Nominal setoran {$setoran->no_bsk} (Rp " . number_format($nominalSetor, 0, ',', '.') . ") melebihi sisa piutang faktur {$faktur->no_faktur} yang tersedia (Rp " . number_format($sisaPiutangTersedia, 0, ',', '.') . ").", 422);
        }

        $isSirkulasi = ($faktur->kategori === 'sirkulasi');
        $kodeBagian = $isSirkulasi ? '02' : '01';
        $noKuitansi = KasMasuk::generateNoKuitansi($kodeBagian);

        // Saldo piutang resmi di tabel Faktur & Agen TIDAK diubah saat approve kasir.
        // Perubahan piutang resmi + PembayaranFaktur baru diproses saat Tutup Kasir & ditarik Akuntansi.
        $estimasiSisaPiutang = max(0, $sisaPiutangTersedia - $nominalSetor);

        $agenSirkulasi = null;
        $fBulanan = null;
        if ($isSirkulasi) {
            $fBulanan = SirkulasiFakturBulanan::where('no_faktur', $faktur->no_faktur)->first();
            $agenSirkulasi = $this->resolveAgenFromFaktur($faktur, $fBulanan, $setoran->nama_pembayar);
        }

        $acctService = app(\App\Services\AccountingService::class);
        $akunPiutangSirkulasi = $acctService->getMappedAccount('piutang_sirkulasi');
        $akunPiutangIklan = $acctService->getMappedAccount('piutang_iklan');
        $akunUangMukaIklan = $acctService->getMappedAccount('uang_muka_iklan');
        $kodePerkiraan = $isSirkulasi
            ? $akunPiutangSirkulasi['kode']
            : ($estimasiSisaPiutang <= 0 ? $akunPiutangIklan['kode'] : $akunUangMukaIklan['kode']);
        $namaPerkiraan = $isSirkulasi
            ? $akunPiutangSirkulasi['nama']
            : ($estimasiSisaPiutang <= 0 ? $akunPiutangIklan['nama'] : $akunUangMukaIklan['nama']);
        $fakturDate = $fBulanan
            ? Carbon::parse($fBulanan->periode_bulan . '-01')
            : ($faktur->tanggal_faktur ? Carbon::parse($faktur->tanggal_faktur) : Carbon::today());

        $kasMasuk = KasMasuk::create([
            'no_kuitansi'           => $noKuitansi,
            'no_bkm'                => $noKuitansi,
            'jenis_dokumen'         => $setoran->metode_bayar === 'transfer' ? 'BBM' : 'BKM',
            'shift_id'              => $shift->id,
            'tanggal_terima'        => Carbon::today(),
            'tgl_transaksi'         => Carbon::today(),
            'kode_bagian'           => $kodeBagian,
            'kode_perkiraan'        => $kodePerkiraan,
            'nama_perkiraan'        => $namaPerkiraan,
            'terima_dari'           => $agenSirkulasi ? $agenSirkulasi->nama_agen : $setoran->nama_pembayar,
            'nama_pembayar'         => $agenSirkulasi ? $agenSirkulasi->nama_agen : $setoran->nama_pembayar,
            'penagih_inkaso'        => $setoran->petugas->name ?? 'Petugas Inkaso',
            'no_faktur_ref'         => $faktur->no_faktur,
            'bulan_faktur_asal'     => (int) $fakturDate->month,
            'tahun_faktur_asal'     => (int) $fakturDate->year,
            'kode_agen_ref'         => $agenSirkulasi?->kode_agen,
            'kode_agen_input'       => $agenSirkulasi?->kode_agen,
            'ref_id'                => $agenSirkulasi?->id ?? $faktur->id,
            'ref_type'              => $agenSirkulasi ? 'agen_sirkulasi' : ($isSirkulasi ? 'faktur_sirkulasi' : 'faktur_iklan'),
            'tipe_transaksi'        => $isSirkulasi ? 'sirkulasi' : 'iklan',
            'metode_bayar'          => $setoran->metode_bayar,
            'jumlah_tagihan'        => $faktur->total_tagihan,
            'total_tagihan'         => $faktur->total_tagihan,
            'jumlah_diterima'       => $nominalSetor,
            'jumlah_dibayar'        => $nominalSetor,
            'sisa_piutang'          => $estimasiSisaPiutang,
            'status_bayar'          => $estimasiSisaPiutang <= 0 ? 'lunas' : 'uang_muka',
            'status_pembayaran'     => $estimasiSisaPiutang <= 0 ? 'lunas' : 'sebagian',
            'is_cicilan'            => ($estimasiSisaPiutang > 0),
            'no_kuitansi_sementara' => $setoran->no_bsk,
            'keterangan'            => "Setoran Inkaso ({$setoran->no_bsk}) - " . ($catatanKasir ?: ($setoran->keterangan_angsuran ?: '-')) . " [Kolektor: {$setoran->petugas->name}]",
            'kasir_id'              => $userId,
            'user_id'               => $userId,
            'is_closed'             => false,
            'is_pulled_accounting'  => false,
            'status_tarik_akunting' => false,
        ]);

        $shift->total_ki += $nominalSetor;
        $shift->total_masuk += $nominalSetor;
        $shift->saldo_akhir_teoritis = (float) $shift->saldo_awal_fisik + (float) $shift->total_ki - (float) $shift->total_ko;
        $shift->save();

        KasTransaksi::catatMutasi(
            'masuk',
            $isSirkulasi ? 'Setoran Inkaso Sirkulasi (Mobile)' : 'Setoran Inkaso Iklan (Mobile)',
            $nominalSetor,
            "KI {$noKuitansi} - Setoran Inkaso {$setoran->no_bsk} Faktur {$faktur->no_faktur} ({$setoran->nama_pembayar})",
            $kasMasuk,
            $userId,
            Carbon::today()->toDateString()
        );

        $setoran->update([
            'status_approval'      => 'approved',
            'approved_by_kasir_id' => $userId,
            'approved_at'          => Carbon::now(),
            'no_kuitansi_kasir'    => $noKuitansi,
            'kas_masuk_id'         => $kasMasuk->id,
            'catatan_kasir'        => $catatanKasir ?: ($setoran->keterangan_angsuran ?: 'Diterima kasir.'),
        ]);

        if ($setoran->penugasan_id) {
            $tugas = PenugasanInkaso::find($setoran->penugasan_id);
            if ($tugas) {
                $tugas->update([
                    'status_tugas'    => $tugas->status_tugas === 'selesai' ? 'selesai' : 'berjalan',
                    'hasil_kunjungan' => $estimasiSisaPiutang <= 0 ? 'lunas' : 'cicilan',
                ]);
            }
        }

        $cetakSirkulasi = null;
        if ($isSirkulasi) {
            $jenisDokumen = $setoran->metode_bayar === 'transfer' ? 'BBM' : 'BKM';
            $cetakSirkulasi = [
                'no_kuitansi'           => $noKuitansi,
                'no_bkm'                => $noKuitansi,
                'jenis_dokumen'         => $jenisDokumen,
                'is_cicilan'            => ($estimasiSisaPiutang > 0),
                'no_kuitansi_sementara' => $setoran->no_bsk,
                'no_ko_bank'            => null,
                'kode_bagian'           => '02',
                'kode_perkiraan'        => $kodePerkiraan,
                'kode_agen'             => $agenSirkulasi?->kode_agen ?? ($faktur->customer->identitas ?? '-'),
                'nama_agen'             => $agenSirkulasi ? $agenSirkulasi->nama_agen : $setoran->nama_pembayar,
                'wilayah'               => $agenSirkulasi?->wilayah ?? ($faktur->customer->kota ?? 'Tasikmalaya'),
                'nominal'               => $nominalSetor,
                'terbilang'             => self::terbilang($nominalSetor),
                'metode'                => strtoupper((string) $setoran->metode_bayar),
                'bank'                  => '-',
                'no_ref'                => $setoran->no_bsk,
                'penagih'               => $setoran->petugas->name ?? 'Petugas Inkaso',
                'no_bapr'               => '-',
                'retur_eks'             => 0,
                'nilai_retur'           => 0,
                'tanggal'               => Carbon::now()->translatedFormat('d F Y, H:i'),
                'kasir'                 => Auth::user()->name ?? 'Kasir Kabar Priangan',
                'manager_otorisasi'     => 'Manajer Keuangan',
            ];
        }

        return [
            'setoran'         => $setoran,
            'faktur'          => $faktur,
            'kas_masuk'       => $kasMasuk,
            'is_sirkulasi'    => $isSirkulasi,
            'nominal'         => $nominalSetor,
            'no_kuitansi'     => $noKuitansi,
            'cetak_sirkulasi' => $cetakSirkulasi,
        ];
    }

    /**
     * Kasir Otorisasi / APPROVE Setoran Inkaso Lapangan (Satuan).
     */
    public function approveSetoranInkaso(Request $request, $id)
    {
        $userId = Auth::id() ?? 1;
        $shift = $this->resolveActiveOpenShiftForInkaso();

        if (!$shift) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Shift kasir belum dibuka.'], 422);
            }
            return back()->with('error', 'Shift kasir belum dibuka. Silakan buka shift kasir terlebih dahulu sebelum menerima setoran.');
        }

        try {
            $result = DB::transaction(function () use ($id, $request, $userId, $shift) {
                $setoran = SetoranInkasoLapangan::with(['faktur.customer', 'petugas', 'penugasan'])
                    ->lockForUpdate()
                    ->findOrFail($id);

                return $this->executeApproveSetoranInkaso($setoran, $shift, $userId, $request->catatan_kasir);
            });
        } catch (\RuntimeException $e) {
            $status = in_array($e->getCode(), [409, 422], true) ? $e->getCode() : 422;
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'success'         => false,
                    'already_scanned' => $status === 409,
                    'message'         => $e->getMessage(),
                ], $status);
            }
            return back()->with('error', $e->getMessage());
        }

        $redirect = back()->with('success', "Setoran {$result['setoran']->no_bsk} sebesar Rp " . number_format($result['nominal'], 0, ',', '.') . " berhasil disetujui. Data kas masuk sementara & riwayat tercatat ({$result['no_kuitansi']}). Saldo piutang pada faktur akan diperbarui otomatis setelah Tutup Kasir dan ditarik oleh Akuntansi.")
            ->with('highlight_kas_masuk_id', $result['kas_masuk']->id)
            ->with('highlight_kas_masuk_ids', [$result['kas_masuk']->id]);

        if ($result['cetak_sirkulasi']) {
            $redirect->with('cetak_sirkulasi', $result['cetak_sirkulasi']);
        }

        return $redirect;
    }

    /**
     * Kasir Otorisasi / APPROVE Batch Setoran Inkaso Lapangan dari tabel hasil scan.
     */
    public function approveSetoranInkasoBatch(Request $request)
    {
        $validated = $request->validate([
            'setoran_ids'   => ['required', 'array', 'min:1'],
            'setoran_ids.*' => ['integer', 'distinct'],
            'catatan_kasir' => ['nullable', 'string', 'max:500'],
        ], [
            'setoran_ids.required' => 'Pilih minimal 1 BSK hasil scan untuk di-approve.',
            'setoran_ids.min'      => 'Pilih minimal 1 BSK hasil scan untuk di-approve.',
        ]);

        $userId = Auth::id() ?? 1;
        $shift = $this->resolveActiveOpenShiftForInkaso();

        if (!$shift) {
            return back()->with('error', 'Shift kasir belum dibuka. Silakan buka shift kasir terlebih dahulu sebelum menerima setoran.');
        }

        $ids = array_values(array_unique(array_map('intval', $validated['setoran_ids'])));

        try {
            $batchResults = DB::transaction(function () use ($ids, $shift, $userId, $request) {
                $setorans = SetoranInkasoLapangan::with(['faktur.customer', 'petugas', 'penugasan'])
                    ->whereIn('id', $ids)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($setorans->count() !== count($ids)) {
                    throw new \RuntimeException('Sebagian data BSK tidak ditemukan atau sudah dihapus.', 422);
                }

                $items = [];
                foreach ($setorans as $setoran) {
                    $items[] = $this->executeApproveSetoranInkaso($setoran, $shift, $userId, $request->input('catatan_kasir'));
                }

                return $items;
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $totalNominal = array_sum(array_column($batchResults, 'nominal'));
        $kasMasukIds = array_map(fn ($r) => $r['kas_masuk']->id, $batchResults);
        $lastSirkulasi = collect($batchResults)->pluck('cetak_sirkulasi')->filter()->last();
        $bkmList = implode(', ', array_column($batchResults, 'no_kuitansi'));

        $redirect = back()->with('success', count($batchResults) . " Setoran BSK Inkaso sebesar Rp " . number_format($totalNominal, 0, ',', '.') . " berhasil disetujui sekaligus ({$bkmList}). Data tercatat sebagai kas masuk sementara & riwayat; saldo piutang faktur akan diperbarui setelah Tutup Kasir dan ditarik Akuntansi.")
            ->with('highlight_kas_masuk_ids', $kasMasukIds)
            ->with('highlight_kas_masuk_id', end($kasMasukIds));

        if ($lastSirkulasi) {
            $redirect->with('cetak_sirkulasi', $lastSirkulasi);
        }

        return $redirect;
    }

    /**
     * Kasir Menolak Setoran Inkaso Lapangan (Uang Kurang / Masalah Fisik).
     */
    public function rejectSetoranInkaso(Request $request, $id)
    {
        $request->validate([
            'alasan_penolakan' => 'required|string|max:500',
        ]);

        $userId = Auth::id() ?? 1;

        return DB::transaction(function () use ($request, $id, $userId) {
            $setoran = SetoranInkasoLapangan::with(['faktur', 'petugas'])
                ->lockForUpdate()
                ->findOrFail($id);

            if ($setoran->status_approval !== 'pending') {
                return back()->with('error', "Setoran {$setoran->no_bsk} sudah berstatus {$setoran->status_approval} dan tidak dapat ditolak ulang.");
            }

            $setoran->update([
                'status_approval'      => 'rejected',
                'approved_by_kasir_id' => $userId,
                'approved_at'          => Carbon::now(),
                'catatan_kasir'        => $request->alasan_penolakan,
            ]);

            // Rollback nominal_diterima sementara pada PenugasanInkaso agar tidak double-count & laporan tetap akurat
            if ($setoran->penugasan_id) {
                $tugas = PenugasanInkaso::lockForUpdate()->find($setoran->penugasan_id);
                if ($tugas) {
                    $nominalRollback = max(0, (float) $tugas->nominal_diterima - (float) $setoran->nominal_titipan);
                    $tugas->update([
                        'status_tugas'     => $tugas->status_tugas === 'selesai' ? 'berjalan' : $tugas->status_tugas,
                        'nominal_diterima' => $nominalRollback,
                        'keterangan_hasil' => "BSK {$setoran->no_bsk} ditolak kasir: {$request->alasan_penolakan}",
                    ]);
                }
            }

            return back()->with('warning', "Setoran {$setoran->no_bsk} DITOLAK: {$request->alasan_penolakan}. Berkas dikembalikan ke Petugas Inkaso.");
        });
    }

    /**
     * Hitung total setoran Iklan kasir/inkaso (non-void) untuk sebuah faktur yang masih menunggu ditarik Akuntansi.
     */
    private function getPendingUnpulledIklanTotal(string $noFakturRef, ?int $excludeKmId = null): float
    {
        if (trim($noFakturRef) === '') {
            return 0.0;
        }

        return (float) KasMasuk::where('tipe_transaksi', 'iklan')
            ->where('no_faktur_ref', $noFakturRef)
            ->when($excludeKmId !== null, fn ($q) => $q->where('id', '!=', $excludeKmId))
            ->where(function ($q) {
                $q->where('status_void', false)->orWhereNull('status_void');
            })
            ->where(function ($q) {
                $q->where('is_pulled_accounting', false)->orWhereNull('is_pulled_accounting');
            })
            ->get()
            ->sum(fn ($k) => (float) ($k->jumlah_dibayar > 0 ? $k->jumlah_dibayar : $k->jumlah_diterima));
    }
}
