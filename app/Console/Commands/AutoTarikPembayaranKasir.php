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

            $resMutasi = $accountingService->prosesHitungMutasiKasBankLainnya($targetDate, null, true);
            if ($resMutasi['success']) {
                $this->info("[Kas/Bank] {$resMutasi['message']}");
                Log::info("Auto-tarik mutasi kas/bank sukses ({$targetDate}): {$resMutasi['message']}");
            } else {
                $this->line("[Kas/Bank] {$resMutasi['message']}");
            }
        }

        return Command::SUCCESS;
    }
}
