<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sinkronisasi data master_perkiraans milik Role Anggaran mengikuti
     * 17 bidang resmi & MasterPerkiraanSeeder dari dev-riki.
     */
    public function up(): void
    {
        if (!Schema::hasTable('master_perkiraans')) {
            return;
        }

        // Hapus bidang lama yang tidak termasuk 17 bidang resmi Anggaran (11, 12, 13, 15)
        DB::table('master_perkiraans')
            ->whereIn('kode_bagian', ['11', '12', '13', '15'])
            ->delete();

        $seeder = new \Database\Seeders\MasterPerkiraanSeeder();
        $seeder->run();
    }

    public function down(): void
    {
        // Tidak membalikkan sinkronisasi Master Perkiraan Anggaran.
    }
};
