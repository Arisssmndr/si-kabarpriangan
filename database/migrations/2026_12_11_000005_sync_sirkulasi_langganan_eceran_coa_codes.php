<?php

use App\Models\AkunPerkiraan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('akun_perkiraan')) {
            $accounts = [
                [
                    'kode_bidang'    => '02',
                    'nama_bidang'    => 'BIDANG 02 SIRKULASI',
                    'kode_perkiraan' => '4.00.04.01.01.00',
                    'nama_perkiraan' => 'Pendapatan Sirkulasi Langganan',
                ],
                [
                    'kode_bidang'    => '02',
                    'nama_bidang'    => 'BIDANG 02 SIRKULASI',
                    'kode_perkiraan' => '4.00.04.01.01.01',
                    'nama_perkiraan' => 'Pendapatan Sirkulasi Eceran',
                ],
                [
                    'kode_bidang'    => '02',
                    'nama_bidang'    => 'BIDANG 02 SIRKULASI',
                    'kode_perkiraan' => '4.00.05.01.02.00',
                    'nama_perkiraan' => 'Retur Sirkulasi Langganan',
                ],
                [
                    'kode_bidang'    => '02',
                    'nama_bidang'    => 'BIDANG 02 SIRKULASI',
                    'kode_perkiraan' => '4.00.05.01.02.01',
                    'nama_perkiraan' => 'Retur Sirkulasi Eceran',
                ],
            ];

            foreach ($accounts as $acc) {
                $exists = AkunPerkiraan::where('kode_perkiraan', $acc['kode_perkiraan'])->exists();
                if (!$exists) {
                    AkunPerkiraan::create([
                        'kode_bidang'    => $acc['kode_bidang'],
                        'nama_bidang'    => $acc['nama_bidang'],
                        'kode_perkiraan' => $acc['kode_perkiraan'],
                        'nama_perkiraan' => $acc['nama_perkiraan'],
                        'kepala'         => AkunPerkiraan::deriveKepalaFromKode($acc['kode_perkiraan']),
                        'kategori'       => $acc['nama_bidang'],
                        'saldo_normal'   => AkunPerkiraan::deriveSaldoNormalFromKode($acc['kode_perkiraan']),
                        'saldo_awal'     => 0,
                        'entitas'        => 'Kabar Priangan',
                        'status_aktif'   => true,
                    ]);
                }
            }
        }

        if (Schema::hasTable('accounting_account_mappings')) {
            $upgrades = [
                'pendapatan_sirkulasi_langganan' => [
                    'old_kode' => '4.00.04.01.01.00.00001',
                    'new_kode' => '4.00.04.01.01.00',
                    'new_nama' => 'Pendapatan Sirkulasi Langganan',
                ],
                'pendapatan_sirkulasi_eceran' => [
                    'old_kode' => '4.00.04.01.01.00.00001',
                    'new_kode' => '4.00.04.01.01.01',
                    'new_nama' => 'Pendapatan Sirkulasi Eceran',
                ],
                'retur_sirkulasi_langganan' => [
                    'old_kode' => '4.00.05.01.02.00.00001',
                    'new_kode' => '4.00.05.01.02.00',
                    'new_nama' => 'Retur Sirkulasi Langganan',
                ],
                'retur_sirkulasi_eceran' => [
                    'old_kode' => '4.00.05.01.02.00.00001',
                    'new_kode' => '4.00.05.01.02.01',
                    'new_nama' => 'Retur Sirkulasi Eceran',
                ],
            ];

            foreach ($upgrades as $key => $cfg) {
                DB::table('accounting_account_mappings')
                    ->where('mapping_key', $key)
                    ->where('kode_perkiraan', $cfg['old_kode'])
                    ->update([
                        'kode_perkiraan' => $cfg['new_kode'],
                        'nama_perkiraan' => $cfg['new_nama'],
                        'updated_at'     => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Pertahankan akun perkiraan dan mapping agar tidak merusak histori jurnal yang sudah terposting.
    }
};
