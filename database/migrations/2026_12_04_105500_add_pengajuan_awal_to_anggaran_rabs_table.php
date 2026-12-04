<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('anggaran_rabs', function (Blueprint $table) {
            if (!Schema::hasColumn('anggaran_rabs', 'pengajuan_awal')) {
                $table->decimal('pengajuan_awal', 15, 2)->default(0)->after('divisi');
            }
            if (!Schema::hasColumn('anggaran_rabs', 'rab_ditetapkan')) {
                $table->boolean('rab_ditetapkan')->default(false)->after('plafon_anggaran');
            }
            if (!Schema::hasColumn('anggaran_rabs', 'usulan_keterangan')) {
                $table->text('usulan_keterangan')->nullable()->after('keterangan');
            }
            if (!Schema::hasColumn('anggaran_rabs', 'diusulkan_oleh')) {
                $table->foreignId('diusulkan_oleh')->nullable()->after('usulan_keterangan')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('anggaran_rabs', 'diusulkan_at')) {
                $table->timestamp('diusulkan_at')->nullable()->after('diusulkan_oleh');
            }
            if (!Schema::hasColumn('anggaran_rabs', 'disetujui_rab_oleh')) {
                $table->foreignId('disetujui_rab_oleh')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('anggaran_rabs', 'disetujui_rab_at')) {
                $table->timestamp('disetujui_rab_at')->nullable()->after('disetujui_rab_oleh');
            }
        });

        Schema::table('anggaran_rabs', function (Blueprint $table) {
            $table->decimal('plafon_anggaran', 15, 2)->nullable()->default(null)->change();
        });

        // Tandai data RAB eksisting yang sudah memiliki nilai plafon sebagai sudah ditetapkan
        DB::table('anggaran_rabs')
            ->whereNotNull('plafon_anggaran')
            ->update(['rab_ditetapkan' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('anggaran_rabs')->whereNull('plafon_anggaran')->update(['plafon_anggaran' => 0]);

        Schema::table('anggaran_rabs', function (Blueprint $table) {
            $table->decimal('plafon_anggaran', 15, 2)->nullable(false)->default(0)->change();

            foreach (['diusulkan_oleh', 'disetujui_rab_oleh'] as $fkCol) {
                if (Schema::hasColumn('anggaran_rabs', $fkCol)) {
                    $table->dropForeign([$fkCol]);
                }
            }

            $dropCols = array_values(array_filter([
                'pengajuan_awal',
                'rab_ditetapkan',
                'usulan_keterangan',
                'diusulkan_oleh',
                'diusulkan_at',
                'disetujui_rab_oleh',
                'disetujui_rab_at',
            ], fn (string $col) => Schema::hasColumn('anggaran_rabs', $col)));

            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
