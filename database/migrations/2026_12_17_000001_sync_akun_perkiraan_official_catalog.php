<?php

use App\Models\AkunPerkiraan;
use Database\Seeders\AkunPerkiraanSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('akun_perkiraan')) {
            return;
        }

        foreach (AkunPerkiraanSeeder::officialCatalog() as $row) {
            $kode = $row['kode_perkiraan'];
            AkunPerkiraan::updateOrCreate(
                [
                    'kode_bidang'    => $row['kode_bidang'],
                    'kode_perkiraan' => $kode,
                ],
                [
                    'nama_bidang'    => $row['nama_bidang'],
                    'kode_induk'     => AkunPerkiraan::deriveParentKodeFromKode($kode),
                    'nama_perkiraan' => $row['nama_perkiraan'],
                    'kepala'         => AkunPerkiraan::deriveKepalaFromKode($kode),
                    'level'          => AkunPerkiraan::deriveLevelFromKode($kode),
                    'kategori'       => $row['nama_bidang'],
                    'saldo_normal'   => AkunPerkiraan::deriveSaldoNormalFromKode($kode),
                    'entitas'        => 'Kabar Priangan',
                    'status_aktif'   => true,
                    'is_header'      => AkunPerkiraan::deriveIsHeaderFromKode($kode, $row['nama_perkiraan']),
                ]
            );
        }
    }

    public function down(): void
    {
        // Sinkronisasi katalog resmi tidak perlu dihapus saat rollback.
    }
};
