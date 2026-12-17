<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('akun_perkiraan')) {
            return;
        }

        Schema::table('akun_perkiraan', function (Blueprint $table) {
            if (!Schema::hasColumn('akun_perkiraan', 'level')) {
                $table->unsignedTinyInteger('level')->default(5)->after('kepala');
                $table->index('level', 'idx_akun_perkiraan_level');
            }
            if (!Schema::hasColumn('akun_perkiraan', 'kode_induk')) {
                $table->string('kode_induk', 60)->nullable()->after('kode_perkiraan');
                $table->index('kode_induk', 'idx_akun_perkiraan_kode_induk');
            }
            if (!Schema::hasColumn('akun_perkiraan', 'is_header')) {
                $table->boolean('is_header')->default(false)->after('status_aktif');
                $table->index('is_header', 'idx_akun_perkiraan_is_header');
            }
        });

        // Backfill level, kode_induk, dan is_header untuk seluruh COA eksisting
        $rows = DB::table('akun_perkiraan')->get(['id', 'kode_perkiraan', 'nama_perkiraan']);
        foreach ($rows as $row) {
            $clean = trim((string) $row->kode_perkiraan, ". \t\n\r\0\x0B");
            $segments = array_values(array_filter(explode('.', $clean), static fn ($s) => $s !== ''));
            $level = max(1, min(9, count($segments) ?: 1));

            $parent = null;
            if (count($segments) > 1) {
                $parentSegments = $segments;
                array_pop($parentSegments);
                $parent = implode('.', $parentSegments);
            }

            $isHeader = ($level <= 4 && $clean !== '99') || trim((string) $row->nama_perkiraan) === '-';

            DB::table('akun_perkiraan')
                ->where('id', $row->id)
                ->update([
                    'level'      => $level,
                    'kode_induk' => $parent,
                    'is_header'  => $isHeader,
                ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('akun_perkiraan')) {
            return;
        }

        Schema::table('akun_perkiraan', function (Blueprint $table) {
            if (Schema::hasColumn('akun_perkiraan', 'is_header')) {
                $table->dropIndex('idx_akun_perkiraan_is_header');
                $table->dropColumn('is_header');
            }
            if (Schema::hasColumn('akun_perkiraan', 'kode_induk')) {
                $table->dropIndex('idx_akun_perkiraan_kode_induk');
                $table->dropColumn('kode_induk');
            }
            if (Schema::hasColumn('akun_perkiraan', 'level')) {
                $table->dropIndex('idx_akun_perkiraan_level');
                $table->dropColumn('level');
            }
        });
    }
};
