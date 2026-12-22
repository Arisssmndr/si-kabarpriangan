<?php

namespace App\Http\Controllers\Sirkulasi;

use App\Http\Controllers\Controller;
use App\Models\SistemConfig;
use App\Services\SirkulasiDataService;
use Illuminate\Http\Request;

class WilayahController extends Controller
{
    public function __construct(protected SirkulasiDataService $sirkulasi)
    {
    }

    /**
     * Tabel Wilayah Pemasaran (dapat dikelola oleh Sirkulasi, Akuntansi, & Admin).
     */
    public function index(Request $request)
    {
        $wilayahList = $this->sirkulasi->getDaftarWilayah();
        $totalAgen = $wilayahList->sum('total_agen');

        return view('pages.sirkulasi.tabel.wilayah', compact('wilayahList', 'totalAgen'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode'       => 'required|string|max:10',
            'nama'       => 'required|string|max:100',
            'inisial'    => 'required|string|max:30',
            'keterangan' => 'nullable|string|max:255',
            'tipe'       => 'required|in:Komersil,Non-Komersil (Gratis)',
        ]);

        $rows = $this->sirkulasi->getDaftarWilayah()->map(fn ($w) => [
            'kode'       => $w->kode,
            'nama'       => $w->nama,
            'inisial'    => $w->inisial,
            'keterangan' => $w->keterangan,
            'tipe'       => $w->tipe,
        ])->values()->all();

        $kode = trim((string) $request->kode);
        if (collect($rows)->contains(fn ($r) => $r['kode'] === $kode)) {
            return redirect()->route('sirkulasi.tabel.wilayah')->with('error', "Kode wilayah {$kode} sudah ada.");
        }

        $rows[] = [
            'kode'       => $kode,
            'nama'       => trim((string) $request->nama),
            'inisial'    => strtoupper(trim((string) $request->inisial)),
            'keterangan' => trim((string) ($request->keterangan ?? '-')) ?: '-',
            'tipe'       => $request->tipe,
        ];

        SistemConfig::set('sirkulasi_wilayah_master', json_encode(array_values($rows)), 'Master wilayah pemasaran sirkulasi');

        return redirect()->route('sirkulasi.tabel.wilayah')->with('success', "Wilayah {$request->nama} berhasil ditambahkan.");
    }

    public function update(Request $request, string $kode)
    {
        $request->validate([
            'nama'       => 'required|string|max:100',
            'inisial'    => 'required|string|max:30',
            'keterangan' => 'nullable|string|max:255',
            'tipe'       => 'required|in:Komersil,Non-Komersil (Gratis)',
        ]);

        $rows = $this->sirkulasi->getDaftarWilayah()->map(function ($w) use ($kode, $request) {
            if ($w->kode === $kode) {
                return [
                    'kode'       => $w->kode,
                    'nama'       => trim((string) $request->nama),
                    'inisial'    => strtoupper(trim((string) $request->inisial)),
                    'keterangan' => trim((string) ($request->keterangan ?? '-')) ?: '-',
                    'tipe'       => $request->tipe,
                ];
            }
            return [
                'kode'       => $w->kode,
                'nama'       => $w->nama,
                'inisial'    => $w->inisial,
                'keterangan' => $w->keterangan,
                'tipe'       => $w->tipe,
            ];
        })->values()->all();

        SistemConfig::set('sirkulasi_wilayah_master', json_encode($rows), 'Master wilayah pemasaran sirkulasi');

        return redirect()->route('sirkulasi.tabel.wilayah')->with('success', "Wilayah {$request->nama} berhasil diperbarui.");
    }

    public function destroy(string $kode)
    {
        $rows = $this->sirkulasi->getDaftarWilayah()
            ->reject(fn ($w) => $w->kode === $kode)
            ->map(fn ($w) => [
                'kode'       => $w->kode,
                'nama'       => $w->nama,
                'inisial'    => $w->inisial,
                'keterangan' => $w->keterangan,
                'tipe'       => $w->tipe,
            ])->values()->all();

        SistemConfig::set('sirkulasi_wilayah_master', json_encode($rows), 'Master wilayah pemasaran sirkulasi');

        return redirect()->route('sirkulasi.tabel.wilayah')->with('success', "Wilayah kode {$kode} berhasil dihapus.");
    }
}
