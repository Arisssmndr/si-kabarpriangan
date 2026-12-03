<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jurnal_umum_detail')) {
            Schema::table('jurnal_umum_detail', function (Blueprint $table) {
                $table->string('kode_perkiraan', 60)->change();
                if (! Schema::hasColumn('jurnal_umum_detail', 'kode_bidang')) {
                    $table->string('kode_bidang', 10)->nullable()->index()->after('akun_perkiraan_id');
                }
            });
        }

        if (Schema::hasTable('log_hitung_akuntansi')) {
            Schema::table('log_hitung_akuntansi', function (Blueprint $table) {
                if (! Schema::hasColumn('log_hitung_akuntansi', 'nomor_jurnal')) {
                    $table->string('nomor_jurnal', 35)->nullable()->after('status');
                }
            });
        }

        $columnAlterations = [
            'koreksi_piutang'             => ['kode_perkiraan'],
            'accounting_account_mappings' => ['kode_perkiraan'],
            'rekonsiliasi_banks'          => ['kode_perkiraan_bank'],
            'aset_tetaps'                 => ['kode_perkiraan_aset'],
            'vendor_tagihans'             => ['kode_perkiraan_beban', 'kode_perkiraan_utang'],
            'vendor_pembayarans'          => ['kode_perkiraan_kas_bank'],
        ];

        foreach ($columnAlterations as $tableName => $columns) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $columns) {
                foreach ($columns as $col) {
                    if (Schema::hasColumn($tableName, $col)) {
                        $table->string($col, 60)->change();
                    }
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('jurnal_umum_detail') && Schema::hasColumn('jurnal_umum_detail', 'kode_bidang')) {
            Schema::table('jurnal_umum_detail', function (Blueprint $table) {
                $table->dropColumn('kode_bidang');
            });
        }

        if (Schema::hasTable('log_hitung_akuntansi') && Schema::hasColumn('log_hitung_akuntansi', 'nomor_jurnal')) {
            Schema::table('log_hitung_akuntansi', function (Blueprint $table) {
                $table->dropColumn('nomor_jurnal');
            });
        }
    }
};
