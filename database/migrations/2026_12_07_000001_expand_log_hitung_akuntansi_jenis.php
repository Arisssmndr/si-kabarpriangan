<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('log_hitung_akuntansi')) {
            Schema::table('log_hitung_akuntansi', function (Blueprint $table) {
                $table->string('jenis', 50)->change();
            });
        }
    }

    public function down(): void
    {
        // Keep widened column type to prevent truncating 'mutasi_kas_bank' logs
    }
};
