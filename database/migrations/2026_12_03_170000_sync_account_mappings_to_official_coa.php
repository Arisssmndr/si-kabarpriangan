<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sinkronisasi baris accounting_account_mappings yang masih memakai
     * kode legacy 7-segmen (.00001 / .00002 / 06270) agar mengikuti Master COA
     * resmi PT Berkah Pikiran Rakyat (AkunPerkiraanSeeder).
     */
    public function up(): void
    {
        if (!Schema::hasTable('accounting_account_mappings')) {
            return;
        }

        $updates = [
            'kas_operasional' => [
                'legacy'         => ['1.00.00.01.01.00.00001'],
                'kode_perkiraan' => '1.00.00.01.01',
                'nama_perkiraan' => 'KAS SK PRI',
            ],
            'bank_bca' => [
                'legacy'         => ['1.00.01.01.01.00.00001'],
                'kode_perkiraan' => '1.00.01.01.01.05',
                'nama_perkiraan' => 'BANK BCA Cab Tasikmalaya',
            ],
            'bank_bjb' => [
                'legacy'         => ['1.00.01.01.01.00.06270'],
                'kode_perkiraan' => '1.00.01.01.01.00',
                'nama_perkiraan' => 'BANK JABAR TSM A/C 6270-SETOR',
            ],
            'piutang_iklan' => [
                'legacy'         => ['1.00.04.01.01.01.00001'],
                'kode_perkiraan' => '1.00.04.01.01.01',
                'nama_perkiraan' => 'IKLAN SK.PRI',
            ],
            'piutang_sirkulasi' => [
                'legacy'         => ['1.00.04.01.01.00.00002'],
                'kode_perkiraan' => '1.00.04.01.01.00',
                'nama_perkiraan' => 'SIRKULASI SK.PRI',
            ],
            'uang_muka_iklan' => [
                'legacy'         => ['2.00.01.01.01.01.00001'],
                'kode_perkiraan' => '2.00.01.01.01.01',
                'nama_perkiraan' => 'HUTANG IKLAN',
            ],
            'ppn_keluaran' => [
                'legacy'         => ['2.00.03.01.01.00.00001'],
                'kode_perkiraan' => '2.00.03.01.01.00.01',
                'nama_perkiraan' => 'Hutang PPn Iklan SK PRI',
            ],
            'utang_pph23' => [
                'legacy'         => ['2.00.03.01.03.00.00001'],
                'kode_perkiraan' => '2.00.03.01.01.01',
                'nama_perkiraan' => 'Hutang PPh',
            ],
            'utang_usaha_ap' => [
                'legacy'         => ['2.00.05.01.01.00.00001'],
                'kode_perkiraan' => '2.00.00.01.01',
                'nama_perkiraan' => 'HUTANG USAHA SK PRI',
            ],
            'beban_admin_bank' => [
                'legacy'         => ['6.00.01.01.01.00.00001'],
                'kode_perkiraan' => '6.00.01.01.01.02.02.05',
                'nama_perkiraan' => 'BY.ADM.BANK',
            ],
            'pendapatan_bunga_bank' => [
                'legacy'         => ['7.00.01.01.01.00.00001'],
                'kode_perkiraan' => '7.00.01.01.01',
                'nama_perkiraan' => 'JASA GIRO / TABUNGAN',
            ],
        ];

        foreach ($updates as $key => $cfg) {
            DB::table('accounting_account_mappings')
                ->where('mapping_key', $key)
                ->whereIn('kode_perkiraan', $cfg['legacy'])
                ->update([
                    'kode_perkiraan' => $cfg['kode_perkiraan'],
                    'nama_perkiraan' => $cfg['nama_perkiraan'],
                    'updated_at'     => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Tidak membalikkan ke kode legacy 7-segmen.
    }
};
