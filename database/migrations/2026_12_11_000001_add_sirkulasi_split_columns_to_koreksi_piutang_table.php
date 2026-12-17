<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('koreksi_piutang', function (Blueprint $table) {
            if (!Schema::hasColumn('koreksi_piutang', 'periode_tagihan')) {
                $table->string('periode_tagihan', 7)->nullable()->after('tanggal_koreksi')->index();
            }
            if (!Schema::hasColumn('koreksi_piutang', 'kirim_langganan_eks')) {
                $table->unsignedInteger('kirim_langganan_eks')->default(0)->after('saldo_setelah_koreksi');
            }
            if (!Schema::hasColumn('koreksi_piutang', 'terjual_langganan_eks')) {
                $table->unsignedInteger('terjual_langganan_eks')->default(0)->after('kirim_langganan_eks');
            }
            if (!Schema::hasColumn('koreksi_piutang', 'harga_langganan')) {
                $table->decimal('harga_langganan', 12, 2)->default(0)->after('terjual_langganan_eks');
            }
            if (!Schema::hasColumn('koreksi_piutang', 'nominal_koreksi_langganan')) {
                $table->decimal('nominal_koreksi_langganan', 15, 2)->default(0)->after('harga_langganan');
            }
            if (!Schema::hasColumn('koreksi_piutang', 'kirim_eceran_eks')) {
                $table->unsignedInteger('kirim_eceran_eks')->default(0)->after('eksemplar_langganan');
            }
            if (!Schema::hasColumn('koreksi_piutang', 'terjual_eceran_eks')) {
                $table->unsignedInteger('terjual_eceran_eks')->default(0)->after('kirim_eceran_eks');
            }
            if (!Schema::hasColumn('koreksi_piutang', 'harga_eceran')) {
                $table->decimal('harga_eceran', 12, 2)->default(0)->after('terjual_eceran_eks');
            }
            if (!Schema::hasColumn('koreksi_piutang', 'nominal_koreksi_eceran')) {
                $table->decimal('nominal_koreksi_eceran', 15, 2)->default(0)->after('harga_eceran');
            }
        });
    }

    public function down(): void
    {
        Schema::table('koreksi_piutang', function (Blueprint $table) {
            $cols = [
                'periode_tagihan',
                'kirim_langganan_eks',
                'terjual_langganan_eks',
                'harga_langganan',
                'nominal_koreksi_langganan',
                'kirim_eceran_eks',
                'terjual_eceran_eks',
                'harga_eceran',
                'nominal_koreksi_eceran',
            ];
            $existing = array_values(array_filter($cols, fn ($c) => Schema::hasColumn('koreksi_piutang', $c)));
            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
