<?php

namespace App\Console\Commands;

use App\Models\SistemConfig;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AutoTarikPenjualanIklan extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'accounting:auto-tarik-penjualan-iklan 
                            {--date= : Tanggal transaksi iklan yang ditarik (Format: YYYY-MM-DD, default hari ini)}
                            {--force : Paksa penarikan tanpa mengecek batas jam cutoff}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Otomatis menarik omset penjualan iklan multi-kanal dan membukukan jurnal ke GL setelah batas jam cut-off operasional dinamis tercapai (Hybrid Enterprise)';

    /**
     * Execute the console command.
     */
    public function handle(AccountingService $accountingService): int
    {
        $explicitDate = $this->option('date');
        if ($explicitDate !== null) {
            try {
                $parsed = Carbon::createFromFormat('Y-m-d', (string) $explicitDate);
                if (!$parsed || $parsed->format('Y-m-d') !== (string) $explicitDate) {
                    $this->error("Format tanggal --date tidak valid: {$explicitDate}. Gunakan format YYYY-MM-DD.");
                    return Command::INVALID;
                }
                $dates = [$parsed->toDateString()];
            } catch (\Throwable $e) {
                $this->error("Format tanggal --date tidak valid: {$explicitDate}. Gunakan format YYYY-MM-DD.");
                return Command::INVALID;
            }
        } else {
            $dates = [Carbon::yesterday('Asia/Jakarta')->toDateString(), Carbon::today('Asia/Jakarta')->toDateString()];
        }
        $force = (bool) $this->option('force');
        $jamCutoff = class_exists(SistemConfig::class) ? SistemConfig::getJamCutoff() : '14:00';
        $currentTime = Carbon::now('Asia/Jakarta')->format('H:i');

        foreach ($dates as $targetDate) {
            $this->info("Menjalankan penarikan omset penjualan iklan harian ke GL Akuntansi untuk tanggal {$targetDate}...");
            $this->info("Batas jam cut-off iklan: {$jamCutoff} WIB (Waktu server saat ini: {$currentTime} WIB)");

            $result = $accountingService->prosesHitungPenjualanIklan($targetDate, null, isAuto: true, force: $force);

            if ($result['success']) {
                $this->info("Berhasil! {$result['message']}");
                Log::info("Auto-tarik omset penjualan iklan sukses untuk tanggal {$targetDate}: {$result['message']}");
            } else {
                $this->warn("Informasi: {$result['message']}");
            }
        }

        return Command::SUCCESS;
    }
}
