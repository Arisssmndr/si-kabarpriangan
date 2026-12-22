<?php

namespace App\Http\Controllers\Sirkulasi;

use App\Http\Controllers\Controller;
use App\Models\AuditLogAkuntansi;
use App\Models\DailyCutoff;
use App\Models\SistemConfig;
use App\Services\SirkulasiDataService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class PengaturanController extends Controller
{
    public function __construct(protected SirkulasiDataService $sirkulasi)
    {
    }

    /**
     * Halaman Tarif & Pengaturan Operasional Sirkulasi.
     */
    public function index()
    {
        $settings = $this->sirkulasi->getConfig();
        $isPastCutoff = now()->format('H:i') >= $settings['jam_cutoff'];
        $canManageTarif = $this->sirkulasi->canManageAgen();

        return view('pages.sirkulasi.pengaturan.index', compact('settings', 'isPastCutoff', 'canManageTarif'));
    }

    /**
     * Simpan perubahan Tarif & Pengaturan Operasional Sirkulasi.
     */
    public function update(Request $request)
    {
        if (!$this->sirkulasi->canManageAgen()) {
            return redirect()->route('sirkulasi.pengaturan.index')
                ->with('error', 'Mode Baca: Pengaturan tarif harga koran hanya dapat diubah oleh Divisi Akuntansi atau Administrator.');
        }
        $cleanNumber = fn($val) => (int) preg_replace('/[^0-9]/', '', (string) $val);

        $request->merge([
            'sirkulasi_harga_eceran'     => $cleanNumber($request->input('sirkulasi_harga_eceran')),
            'sirkulasi_harga_langganan'  => $cleanNumber($request->input('sirkulasi_harga_langganan')),
        ]);

        $validated = $request->validate([
            'sirkulasi_harga_eceran'       => 'required|integer|min:100',
            'sirkulasi_harga_langganan'    => 'required|integer|min:100',
            'sirkulasi_jam_cutoff'         => 'required|date_format:H:i',
        ]);

        $labels = [
            'sirkulasi_harga_eceran'       => 'Tarif jual konsinyasi/eceran koran per eksemplar',
            'sirkulasi_harga_langganan'    => 'Tarif langganan rutin per eksemplar',
            'sirkulasi_jam_cutoff'         => 'Batas waktu (Cut-Off) input oplah distribusi harian',
        ];

        foreach ($validated as $key => $val) {
            SistemConfig::set($key, $val, $labels[$key] ?? null);
        }

        $this->reopenAutoClosedTodayIfNeeded($validated['sirkulasi_jam_cutoff']);

        if (class_exists(AuditLogAkuntansi::class) && Schema::hasTable('audit_log_akuntansi')) {
            $operator = auth()->user()?->name ?? 'Admin Sirkulasi';
            AuditLogAkuntansi::catat('PENGATURAN_SIRKULASI', 'SIRKULASI', "Perbaruan tarif & operasional sirkulasi (Cut-off {$validated['sirkulasi_jam_cutoff']} WIB) oleh {$operator}");
        }

        return redirect()->route('sirkulasi.pengaturan.index')
            ->with('success', 'Tarif koran dan pengaturan operasional Sirkulasi berhasil diperbarui dan langsung berlaku.');
    }

    /**
     * Update Cepat Jam Cut-Off Harian Sirkulasi oleh Admin / Manajer.
     */
    public function updateCutoffTime(Request $request)
    {
        if (!$this->sirkulasi->canManageAgen()) {
            return redirect()->route('sirkulasi.pengaturan.index')
                ->with('error', 'Mode Baca: Pengaturan tarif & kebijakan Sirkulasi hanya dapat diubah oleh Divisi Akuntansi atau Administrator.');
        }

        $validated = $request->validate([
            'sirkulasi_jam_cutoff' => 'required|date_format:H:i',
        ]);

        $newCutoff = $validated['sirkulasi_jam_cutoff'];
        SistemConfig::set('sirkulasi_jam_cutoff', $newCutoff, 'Batas waktu (Cut-Off) input oplah distribusi harian');

        $this->reopenAutoClosedTodayIfNeeded($newCutoff);

        if (class_exists(AuditLogAkuntansi::class) && Schema::hasTable('audit_log_akuntansi')) {
            $operator = auth()->user()?->name ?? 'Admin Sirkulasi';
            AuditLogAkuntansi::catat('PENGATURAN_CUTOFF', 'SIRKULASI', "Perubahan jam Cut-Off sirkulasi harian menjadi {$newCutoff} WIB oleh {$operator}");
        }

        return back()->with('success', "Jam Cut-Off Sirkulasi Harian berhasil diperbarui menjadi {$newCutoff} WIB.");
    }

    protected function reopenAutoClosedTodayIfNeeded(string $newCutoff): void
    {
        SirkulasiDataService::reopenAutoClosedTodayIfNeeded($newCutoff);
    }
}
