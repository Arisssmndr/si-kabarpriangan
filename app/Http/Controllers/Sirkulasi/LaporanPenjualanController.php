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
     * Laporan Distribusi & Penjualan Eksemplar Bulanan Sirkulasi (murni eksemplar, tanpa retur/piutang/nominal).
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
        $bulanPilihan = $request->input('bulan', Carbon::now()->format('Y-m'));
        $startMonth = Carbon::parse($bulanPilihan . '-01')->startOfMonth()->toDateString();
        $endMonth = Carbon::parse($bulanPilihan . '-01')->endOfMonth()->toDateString();

        $daftarAgen = $this->sirkulasi->getDaftarAgen()->where('status', 'aktif')->values();

        $aggByAgen = [];
        if (Schema::hasTable('sirkulasi_jatah_harians')) {
            $rows = SirkulasiJatahHarian::whereBetween('tanggal', [$startMonth, $endMonth])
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

        $rekapPenjualan = $daftarAgen->map(function ($agen) use ($aggByAgen) {
            $row = $aggByAgen[$agen->id] ?? ['langganan' => 0, 'konsinyasi' => 0, 'pengenalan' => 0, 'gratis' => 0];
            $totalKirim = $row['langganan'] + $row['konsinyasi'] + $row['pengenalan'] + $row['gratis'];

            return (object)[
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
        });

        $totalLangganan = $rekapPenjualan->sum('langganan');
        $totalKonsinyasi = $rekapPenjualan->sum('konsinyasi');
        $totalPengenalan = $rekapPenjualan->sum('pengenalan');
        $totalGratis = $rekapPenjualan->sum('gratis');
        $totalKirim = $rekapPenjualan->sum('kirim');

        return compact(
            'bulanPilihan',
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
