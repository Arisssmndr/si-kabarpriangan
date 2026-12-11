<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jurnal_umum_detail') && !Schema::hasColumn('jurnal_umum_detail', 'partner_nama')) {
            Schema::table('jurnal_umum_detail', function (Blueprint $table) {
                $table->string('partner_nama', 150)->nullable()->after('nama_perkiraan');
                $table->index('partner_nama', 'idx_jud_partner_nama');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('jurnal_umum_detail') && Schema::hasColumn('jurnal_umum_detail', 'partner_nama')) {
            Schema::table('jurnal_umum_detail', function (Blueprint $table) {
                $table->dropIndex('idx_jud_partner_nama');
                $table->dropColumn('partner_nama');
            });
        }
    }
};
