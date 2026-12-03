<?php

namespace App\Console\Commands;

use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AutoTarikPembayaranKasir extends Command
{
    protected $signature = 'accounting:auto-tarik-pembayaran-kasir
                            {--date= : Tanggal penerimaan kasir yang ditarik (Format: YYYY-MM-DD, default hari ini)}';

    protected $description = 'Otomatis menarik pembayaran iklan & setoran sirkulasi dari Kasir ke GL Akuntansi setelah Kasir menutup shift (Hybrid Enterprise)';

    public function handle(AccountingService $accountingService): int
    {
        $explicitDate = $this->option('date');
        $dates = $explicitDate
            ? [$explicitDate]
            : [Carbon::yesterday('Asia/Jakarta')->toDateString(), Carbon::today('Asia/Jakarta')->toDateString()];

        foreach ($dates as $targetDate) {
            $this->info("Menjalankan auto-tarik pembayaran Kasir ke GL untuk tanggal {$targetDate}...");

            $resIklan = $accountingService->prosesHitungPembayaranIklan($targetDate, null, true);
            if ($resIklan['success']) {
                $this->info("[Iklan] {$resIklan['message']}");
                Log::info("Auto-tarik pembayaran iklan sukses ({$targetDate}): {$resIklan['message']}");
            } else {
                $this->line("[Iklan] {$resIklan['message']}");
            }

            $resSirkulasi = $accountingService->prosesHitungPembayaranSirkulasi($targetDate, null, true);
            if ($resSirkulasi['success']) {
                $this->info("[Sirkulasi] {$resSirkulasi['message']}");
                Log::info("Auto-tarik pembayaran sirkulasi sukses ({$targetDate}): {$resSirkulasi['message']}");
            } else {
                $this->line("[Sirkulasi] {$resSirkulasi['message']}");
            }
        }

        return Command::SUCCESS;
    }
}
