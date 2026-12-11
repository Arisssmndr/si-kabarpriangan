<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jurnal_umum')) {
            Schema::table('jurnal_umum', function (Blueprint $table) {
                if (!Schema::hasColumn('jurnal_umum', 'tanggal_entry')) {
                    $table->date('tanggal_entry')->nullable()->after('tanggal');
                    $table->index('tanggal_entry', 'idx_ju_tanggal_entry');
                }
                if (!Schema::hasColumn('jurnal_umum', 'kode_jurnal_gab')) {
                    $table->string('kode_jurnal_gab', 12)->nullable()->after('sumber');
                    $table->index('kode_jurnal_gab', 'idx_ju_kode_gab');
                }
                if (!Schema::hasColumn('jurnal_umum', 'no_urut_jurnal')) {
                    $table->unsignedInteger('no_urut_jurnal')->nullable()->after('no_jurnal');
                    $table->index('no_urut_jurnal', 'idx_ju_no_urut');
                }
                if (!Schema::hasColumn('jurnal_umum', 'jurnal_id_kode')) {
                    $table->unsignedSmallInteger('jurnal_id_kode')->default(4)->after('kode_jurnal_gab');
                }
                if (!Schema::hasColumn('jurnal_umum', 'source_type')) {
                    $table->string('source_type', 120)->nullable()->after('referensi');
                    $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
                    $table->index(['source_type', 'source_id'], 'idx_ju_source');
                }
            });
        }

        if (Schema::hasTable('jurnal_umum_detail')) {
            Schema::table('jurnal_umum_detail', function (Blueprint $table) {
                if (!Schema::hasColumn('jurnal_umum_detail', 'nomor_bukti')) {
                    $table->string('nomor_bukti', 80)->nullable()->after('kode_perkiraan');
                    $table->index('nomor_bukti', 'idx_jud_nomor_bukti');
                }
                if (!Schema::hasColumn('jurnal_umum_detail', 'tanggal_transaksi')) {
                    $table->date('tanggal_transaksi')->nullable()->after('nomor_bukti');
                }
                if (!Schema::hasColumn('jurnal_umum_detail', 'no_jurnal_baris')) {
                    $table->unsignedInteger('no_jurnal_baris')->nullable()->after('urutan');
                }
                if (!Schema::hasColumn('jurnal_umum_detail', 'kode_gab_baris')) {
                    $table->string('kode_gab_baris', 12)->nullable()->after('no_jurnal_baris');
                }
                if (!Schema::hasColumn('jurnal_umum_detail', 'source_type')) {
                    $table->string('source_type', 120)->nullable()->after('kode_gab_baris');
                    $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
                    $table->index(['source_type', 'source_id'], 'idx_jud_source');
                }
            });
        }

        // Backfill data jurnal_umum eksisting secara relasional
        if (Schema::hasTable('jurnal_umum')) {
            $journals = DB::table('jurnal_umum')->get(['id', 'no_jurnal', 'tanggal', 'approved_at', 'created_at', 'tipe', 'sumber', 'referensi']);
            foreach ($journals as $j) {
                $tglEntry = $j->approved_at
                    ? substr((string) $j->approved_at, 0, 10)
                    : ($j->created_at ? substr((string) $j->created_at, 0, 10) : $j->tanggal);

                $noUrut = null;
                if (preg_match('/(\d+)$/', (string) $j->no_jurnal, $m)) {
                    $noUrut = (int) $m[1];
                }

                $gab = self::resolveGab((string) $j->sumber, (string) $j->tipe, (string) $j->referensi);

                DB::table('jurnal_umum')->where('id', $j->id)->update([
                    'tanggal_entry'   => $tglEntry,
                    'no_urut_jurnal'  => $noUrut,
                    'kode_jurnal_gab' => $gab,
                    'jurnal_id_kode'  => 4,
                ]);

                if (Schema::hasTable('jurnal_umum_detail')) {
                    DB::table('jurnal_umum_detail')
                        ->where('jurnal_umum_id', $j->id)
                        ->update([
                            'nomor_bukti'       => DB::raw("COALESCE(nomor_bukti, " . DB::getPdo()->quote((string) ($j->referensi ?: $j->no_jurnal)) . ")"),
                            'tanggal_transaksi' => DB::raw("COALESCE(tanggal_transaksi, " . DB::getPdo()->quote((string) $j->tanggal) . ")"),
                            'no_jurnal_baris'   => $noUrut,
                            'kode_gab_baris'    => $gab,
                        ]);
                }
            }
        }
    }

    private static function resolveGab(string $sumber, string $tipe, string $ref): string
    {
        $refUpper = strtoupper($ref);
        if ($tipe === 'pembalik' || str_starts_with($refUpper, 'REV-')) {
            return 'REV';
        }
        if (str_starts_with($refUpper, 'CLOSE-')) {
            return 'CLS';
        }
        if (str_starts_with($refUpper, 'CN-IKL')) {
            return 'CN_I';
        }
        if (str_starts_with($refUpper, 'CN-SIR') || str_starts_with($refUpper, 'BAPR-')) {
            return 'CN_S';
        }
        if (str_starts_with($refUpper, 'MUAT/')) {
            return 'JP_I';
        }
        if (str_starts_with($refUpper, 'SIRK-')) {
            return 'JP_S';
        }
        if (str_starts_with($refUpper, 'KAS-IKL') || str_starts_with($refUpper, 'KI-01')) {
            return 'BY_I';
        }
        if (str_starts_with($refUpper, 'SETOR-SIRK') || str_starts_with($refUpper, 'KI-02')) {
            return 'BY_S';
        }
        if (str_starts_with($refUpper, 'REKON-') || str_starts_with($refUpper, 'KI-09') || str_starts_with($refUpper, 'KO-09')) {
            return 'TR_B';
        }
        if ($sumber === 'iklan') {
            return 'JP_I';
        }
        if ($sumber === 'sirkulasi') {
            return 'JP_S';
        }
        if ($tipe === 'memorial') {
            return 'MEM';
        }
        return 'TR_L';
    }

    public function down(): void
    {
        if (Schema::hasTable('jurnal_umum_detail')) {
            Schema::table('jurnal_umum_detail', function (Blueprint $table) {
                if (Schema::hasColumn('jurnal_umum_detail', 'source_type')) {
                    $table->dropIndex('idx_jud_source');
                    $table->dropColumn(['source_type', 'source_id']);
                }
                foreach (['kode_gab_baris', 'no_jurnal_baris', 'tanggal_transaksi'] as $col) {
                    if (Schema::hasColumn('jurnal_umum_detail', $col)) {
                        $table->dropColumn($col);
                    }
                }
                if (Schema::hasColumn('jurnal_umum_detail', 'nomor_bukti')) {
                    $table->dropIndex('idx_jud_nomor_bukti');
                    $table->dropColumn('nomor_bukti');
                }
            });
        }

        if (Schema::hasTable('jurnal_umum')) {
            Schema::table('jurnal_umum', function (Blueprint $table) {
                if (Schema::hasColumn('jurnal_umum', 'source_type')) {
                    $table->dropIndex('idx_ju_source');
                    $table->dropColumn(['source_type', 'source_id']);
                }
                if (Schema::hasColumn('jurnal_umum', 'jurnal_id_kode')) {
                    $table->dropColumn('jurnal_id_kode');
                }
                if (Schema::hasColumn('jurnal_umum', 'no_urut_jurnal')) {
                    $table->dropIndex('idx_ju_no_urut');
                    $table->dropColumn('no_urut_jurnal');
                }
                if (Schema::hasColumn('jurnal_umum', 'kode_jurnal_gab')) {
                    $table->dropIndex('idx_ju_kode_gab');
                    $table->dropColumn('kode_jurnal_gab');
                }
                if (Schema::hasColumn('jurnal_umum', 'tanggal_entry')) {
                    $table->dropIndex('idx_ju_tanggal_entry');
                    $table->dropColumn('tanggal_entry');
                }
            });
        }
    }
};
