<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fakturs') && Schema::hasColumn('fakturs', 'saldo_awal_piutang')) {
            Schema::table('fakturs', function (Blueprint $table) {
                $table->dropColumn('saldo_awal_piutang');
            });
        }

        if (Schema::hasTable('log_hitung_akuntansi')) {
            DB::table('log_hitung_akuntansi')
                ->where('jenis', 'saldo_awal_sirkulasi')
                ->delete();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('fakturs') && !Schema::hasColumn('fakturs', 'saldo_awal_piutang')) {
            Schema::table('fakturs', function (Blueprint $table) {
                $table->decimal('saldo_awal_piutang', 15, 2)->default(0)->after('sisa_piutang');
            });
        }
    }
};
