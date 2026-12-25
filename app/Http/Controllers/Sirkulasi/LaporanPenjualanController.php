<?php

namespace App\Http\Controllers\Sirkulasi;

use App\Http\Controllers\Controller;
use App\Models\SirkulasiJatahHarian;
use App\Services\SirkulasiDataService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class LaporanPenjualanController extends Controller
{
    public function __construct(protected SirkulasiDataService $sirkulasi)
    {
    }

    /**
     * Laporan Distribusi & Penjualan Eksemplar Sirkulasi (murni eksemplar, tanpa retur/piutang/nominal).
     */
    public function index(Request $request)
    {
        return view('pages.sirkulasi.cetak.penjualan', $this->resolveData($request));
    }

    /**
     * Halaman Cetak Khusus Continuous Form Dot-Matrix Laporan Penjualan Koran.
     */
    public function print(Request $request)
    {
        return view('pages.sirkulasi.cetak.penjualan_print', $this->resolveData($request));
    }

    protected function resolveData(Request $request): array
    {
        $modePeriode = in_array($request->input('mode_periode'), ['bulanan', 'harian', 'rentang'], true)
            ? $request->input('mode_periode')
            : 'bulanan';

        $bulanPilihan = $request->input('bulan', Carbon::now()->format('Y-m'));
        $tanggalPilihan = $request->input('tanggal', Carbon::now()->toDateString());
        $tanggalAwal = $request->input('tanggal_awal', Carbon::parse($bulanPilihan . '-01')->startOfMonth()->toDateString());
        $tanggalAkhir = $request->input('tanggal_akhir', Carbon::parse($bulanPilihan . '-01')->endOfMonth()->toDateString());

        if ($modePeriode === 'harian') {
            $startDate = Carbon::parse($tanggalPilihan)->toDateString();
            $endDate = $startDate;
            $periodeLabel = 'Harian: ' . Carbon::parse($startDate)->translatedFormat('d F Y');
        } elseif ($modePeriode === 'rentang') {
            $startDate = Carbon::parse($tanggalAwal)->toDateString();
            $endDate = Carbon::parse($tanggalAkhir)->toDateString();
            if ($startDate > $endDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }
            $periodeLabel = Carbon::parse($startDate)->translatedFormat('d M Y') . ' - ' . Carbon::parse($endDate)->translatedFormat('d M Y');
        } else {
            $startDate = Carbon::parse($bulanPilihan . '-01')->startOfMonth()->toDateString();
            $endDate = Carbon::parse($bulanPilihan . '-01')->endOfMonth()->toDateString();
            $periodeLabel = Carbon::parse($bulanPilihan . '-01')->translatedFormat('F Y');
        }

        $wilayahFilter = trim((string) $request->input('wilayah', ''));
        $jurusanFilter = trim((string) $request->input('jurusan', ''));
        $statusKirim = $request->input('status_kirim', 'semua');
        $searchQuery = trim((string) $request->input('q', ''));

        $daftarAgenAktif = $this->sirkulasi->getDaftarAgen()->where('status', 'aktif')->values();

        $daftarWilayah = $daftarAgenAktif->pluck('wilayah_nama')
            ->filter(fn ($w) => !empty($w) && $w !== '-')
            ->unique()->sort()->values();

        $daftarJurusan = $daftarAgenAktif->pluck('jurusan_nama')
            ->filter(fn ($j) => !empty($j) && $j !== '-')
            ->unique()->sort()->values();

        $aggByAgen = [];
        if (Schema::hasTable('sirkulasi_jatah_harians')) {
            $rows = SirkulasiJatahHarian::whereBetween('tanggal', [$startDate, $endDate])
                ->selectRaw('agen_id, SUM(langganan) as langganan, SUM(konsinyasi) as konsinyasi, SUM(pengenalan) as pengenalan, SUM(gratis) as gratis')
                ->groupBy('agen_id')
                ->get();
            foreach ($rows as $r) {
                $aggByAgen[(int) $r->agen_id] = [
                    'langganan'  => (int) $r->langganan,
                    'konsinyasi' => (int) $r->konsinyasi,
                    'pengenalan' => (int) $r->pengenalan,
                    'gratis'     => (int) $r->gratis,
                ];
            }
        }

        $rekapPenjualan = $daftarAgenAktif->map(function ($agen) use ($aggByAgen) {
            $row = $aggByAgen[$agen->id] ?? ['langganan' => 0, 'konsinyasi' => 0, 'pengenalan' => 0, 'gratis' => 0];
            $totalKirim = $row['langganan'] + $row['konsinyasi'] + $row['pengenalan'] + $row['gratis'];

            return (object) [
                'id'           => $agen->id,
                'kode_agen'    => $agen->kode_agen,
                'nama_agen'    => $agen->nama_agen,
                'alamat'       => $agen->alamat,
                'telepon'      => $agen->telepon,
                'wilayah'      => $agen->wilayah_nama,
                'kota'         => $agen->kota ?? '-',
                'jurusan'      => $agen->jurusan_nama,
                'kategori'     => $agen->kategori,
                'langganan'    => $row['langganan'],
                'konsinyasi'   => $row['konsinyasi'],
                'pengenalan'   => $row['pengenalan'],
                'gratis'       => $row['gratis'],
                'kirim'        => $totalKirim,
            ];
        })->filter(function ($item) use ($wilayahFilter, $jurusanFilter, $statusKirim, $searchQuery) {
            if ($wilayahFilter !== '' && strcasecmp((string) $item->wilayah, $wilayahFilter) !== 0) {
                return false;
            }
            if ($jurusanFilter !== '' && strcasecmp((string) $item->jurusan, $jurusanFilter) !== 0) {
                return false;
            }
            if ($statusKirim === 'ada' && $item->kirim <= 0) {
                return false;
            }
            if ($statusKirim === 'kosong' && $item->kirim > 0) {
                return false;
            }
            if ($searchQuery !== '') {
                $needle = mb_strtolower($searchQuery);
                $haystack = mb_strtolower($item->kode_agen . ' ' . $item->nama_agen . ' ' . $item->wilayah . ' ' . $item->jurusan);
                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }
            return true;
        })->values();

        $totalLangganan = $rekapPenjualan->sum('langganan');
        $totalKonsinyasi = $rekapPenjualan->sum('konsinyasi');
        $totalPengenalan = $rekapPenjualan->sum('pengenalan');
        $totalGratis = $rekapPenjualan->sum('gratis');
        $totalKirim = $rekapPenjualan->sum('kirim');

        return compact(
            'modePeriode',
            'bulanPilihan',
            'tanggalPilihan',
            'tanggalAwal',
            'tanggalAkhir',
            'periodeLabel',
            'wilayahFilter',
            'jurusanFilter',
            'statusKirim',
            'searchQuery',
            'daftarWilayah',
            'daftarJurusan',
            'rekapPenjualan',
            'totalLangganan',
            'totalKonsinyasi',
            'totalPengenalan',
            'totalGratis',
            'totalKirim'
        );
    }

    /**
     * Pengalihan: Penerbitan Faktur Penjualan Agen berada di Divisi Faktur (Keuangan).
     */
    public function faktur(Request $request, $kode_agen = null)
    {
        $user = auth()->user();
        if ($user && in_array($user->role, ['faktur', 'keuangan', 'admin_keuangan', 'administrator'], true)) {
            return redirect()->route('keuangan.faktur.sirkulasi.index');
        }

        return redirect()->route('sirkulasi.cetak.penjualan')
            ->with('error', 'Menu Faktur Agen berada di Divisi Faktur & Penagihan Piutang oleh Bagian Inkaso.');
    }
}
