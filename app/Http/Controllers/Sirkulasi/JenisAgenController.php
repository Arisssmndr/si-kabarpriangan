<?php

namespace App\Http\Controllers\Sirkulasi;

use App\Http\Controllers\Controller;
use App\Models\SistemConfig;
use App\Services\SirkulasiDataService;
use Illuminate\Http\Request;

class JenisAgenController extends Controller
{
    public function __construct(protected SirkulasiDataService $sirkulasi)
    {
    }

    /**
     * Tabel Klasifikasi / Jenis Agen (dapat dikelola oleh Sirkulasi, Akuntansi, & Admin).
     */
    public function index(Request $request)
    {
        $jenisList = $this->sirkulasi->getDaftarJenisAgen();
        $agenList = $this->sirkulasi->getDaftarAgen();

        return view('pages.sirkulasi.tabel.jenis-agen', compact('jenisList', 'agenList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode'              => 'required|string|max:10',
            'nama'              => 'required|string|max:100',
            'sistem_distribusi' => 'nullable|string|max:150',
            'harga_satuan'      => 'required|numeric|min:0',
            'ketentuan'         => 'nullable|string|max:255',
            'status_aturan'     => 'nullable|string|max:60',
        ]);

        $rows = $this->sirkulasi->getDaftarJenisAgen()->map(fn ($j) => [
            'kode'              => $j->kode,
            'nama'              => $j->nama,
            'harga_satuan'      => $j->harga_satuan,
            'ketentuan'         => $j->ketentuan,
            'sistem_distribusi' => $j->sistem_distribusi,
            'badge_color'       => $j->badge_color,
            'status_aturan'     => $j->status_aturan,
        ])->values()->all();

        $kode = trim((string) $request->kode);
        if (collect($rows)->contains(fn ($r) => $r['kode'] === $kode)) {
            return redirect()->route('sirkulasi.tabel.jenis-agen')->with('error', "Kode jenis agen {$kode} sudah ada.");
        }

        $rows[] = [
            'kode'              => $kode,
            'nama'              => trim((string) $request->nama),
            'harga_satuan'      => (int) $request->harga_satuan,
            'ketentuan'         => trim((string) ($request->ketentuan ?? '-')) ?: '-',
            'sistem_distribusi' => trim((string) ($request->sistem_distribusi ?? '-')) ?: '-',
            'badge_color'       => 'blue',
            'status_aturan'     => trim((string) ($request->status_aturan ?? 'Aktif')) ?: 'Aktif',
        ];

        SistemConfig::set('sirkulasi_jenis_agen_master', json_encode(array_values($rows)), 'Master klasifikasi jenis agen sirkulasi');

        return redirect()->route('sirkulasi.tabel.jenis-agen')->with('success', "Klasifikasi agen {$request->nama} berhasil ditambahkan.");
    }

    public function update(Request $request, string $kode)
    {
        $request->validate([
            'nama'              => 'required|string|max:100',
            'sistem_distribusi' => 'nullable|string|max:150',
            'harga_satuan'      => 'required|numeric|min:0',
            'ketentuan'         => 'nullable|string|max:255',
            'status_aturan'     => 'nullable|string|max:60',
        ]);

        $rows = $this->sirkulasi->getDaftarJenisAgen()->map(function ($j) use ($kode, $request) {
            if ($j->kode === $kode) {
                return [
                    'kode'              => $j->kode,
                    'nama'              => trim((string) $request->nama),
                    'harga_satuan'      => (int) $request->harga_satuan,
                    'ketentuan'         => trim((string) ($request->ketentuan ?? '-')) ?: '-',
                    'sistem_distribusi' => trim((string) ($request->sistem_distribusi ?? '-')) ?: '-',
                    'badge_color'       => $j->badge_color,
                    'status_aturan'     => trim((string) ($request->status_aturan ?? $j->status_aturan)) ?: $j->status_aturan,
                ];
            }
            return [
                'kode'              => $j->kode,
                'nama'              => $j->nama,
                'harga_satuan'      => $j->harga_satuan,
                'ketentuan'         => $j->ketentuan,
                'sistem_distribusi' => $j->sistem_distribusi,
                'badge_color'       => $j->badge_color,
                'status_aturan'     => $j->status_aturan,
            ];
        })->values()->all();

        SistemConfig::set('sirkulasi_jenis_agen_master', json_encode($rows), 'Master klasifikasi jenis agen sirkulasi');

        return redirect()->route('sirkulasi.tabel.jenis-agen')->with('success', "Klasifikasi agen {$request->nama} berhasil diperbarui.");
    }

    public function destroy(string $kode)
    {
        $rows = $this->sirkulasi->getDaftarJenisAgen()
            ->reject(fn ($j) => $j->kode === $kode)
            ->map(fn ($j) => [
                'kode'              => $j->kode,
                'nama'              => $j->nama,
                'harga_satuan'      => $j->harga_satuan,
                'ketentuan'         => $j->ketentuan,
                'sistem_distribusi' => $j->sistem_distribusi,
                'badge_color'       => $j->badge_color,
                'status_aturan'     => $j->status_aturan,
            ])->values()->all();

        SistemConfig::set('sirkulasi_jenis_agen_master', json_encode($rows), 'Master klasifikasi jenis agen sirkulasi');

        return redirect()->route('sirkulasi.tabel.jenis-agen')->with('success', "Klasifikasi agen kode {$kode} berhasil dihapus.");
    }
}
