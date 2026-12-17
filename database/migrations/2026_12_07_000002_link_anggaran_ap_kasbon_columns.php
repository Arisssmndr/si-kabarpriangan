<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vendor_tagihans')) {
            Schema::table('vendor_tagihans', function (Blueprint $table) {
                if (! Schema::hasColumn('vendor_tagihans', 'kode_bidang')) {
                    $table->string('kode_bidang', 10)->nullable()->index()->after('kategori_beban');
                }
            });
        }

        if (Schema::hasTable('dp_kasbons')) {
            Schema::table('dp_kasbons', function (Blueprint $table) {
                if (! Schema::hasColumn('dp_kasbons', 'kas_keluar_id')) {
                    $table->unsignedBigInteger('kas_keluar_id')->nullable()->after('bp_id');
                }
                if (! Schema::hasColumn('dp_kasbons', 'jurnal_umum_id')) {
                    $table->unsignedBigInteger('jurnal_umum_id')->nullable()->after('kas_keluar_id');
                }
                if (! Schema::hasColumn('dp_kasbons', 'jurnal_lpj_id')) {
                    $table->unsignedBigInteger('jurnal_lpj_id')->nullable()->after('jurnal_umum_id');
                }
                if (! Schema::hasColumn('dp_kasbons', 'nominal_lpj')) {
                    $table->decimal('nominal_lpj', 15, 2)->nullable()->after('nominal');
                }
                if (! Schema::hasColumn('dp_kasbons', 'kode_perkiraan_beban')) {
                    $table->string('kode_perkiraan_beban', 60)->nullable()->after('keperluan');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vendor_tagihans') && Schema::hasColumn('vendor_tagihans', 'kode_bidang')) {
            Schema::table('vendor_tagihans', function (Blueprint $table) {
                $table->dropColumn('kode_bidang');
            });
        }

        if (Schema::hasTable('dp_kasbons')) {
            Schema::table('dp_kasbons', function (Blueprint $table) {
                foreach (['kas_keluar_id', 'jurnal_umum_id', 'jurnal_lpj_id', 'nominal_lpj', 'kode_perkiraan_beban'] as $col) {
                    if (Schema::hasColumn('dp_kasbons', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
