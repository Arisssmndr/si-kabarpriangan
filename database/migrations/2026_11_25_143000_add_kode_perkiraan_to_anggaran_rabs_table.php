<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('anggaran_rabs')) {
            return;
        }

        if (!Schema::hasColumn('anggaran_rabs', 'kode_perkiraan')) {
            Schema::table('anggaran_rabs', function (Blueprint $table) {
                try {
                    $table->dropUnique('anggaran_rabs_periode_kode_bagian_unique');
                } catch (\Throwable $e) {
                    // Index sudah tidak ada
                }
            });

            Schema::table('anggaran_rabs', function (Blueprint $table) {
                $table->string('kode_perkiraan', 50)->default('')->after('kode_bagian');
                $table->unique(['periode', 'kode_bagian', 'kode_perkiraan'], 'anggaran_rabs_periode_bagian_perkiraan_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('anggaran_rabs') || !Schema::hasColumn('anggaran_rabs', 'kode_perkiraan')) {
            return;
        }

        Schema::table('anggaran_rabs', function (Blueprint $table) {
            try {
                $table->dropUnique('anggaran_rabs_periode_bagian_perkiraan_unique');
            } catch (\Throwable $e) {
            }
            $table->dropColumn('kode_perkiraan');
            $table->unique(['periode', 'kode_bagian'], 'anggaran_rabs_periode_kode_bagian_unique');
        });
    }
};
