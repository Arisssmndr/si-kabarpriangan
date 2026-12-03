<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('akun_perkiraan')) {
            Schema::table('akun_perkiraan', function (Blueprint $table) {
                if (! Schema::hasColumn('akun_perkiraan', 'kode_bidang')) {
                    $table->string('kode_bidang', 10)->nullable()->index()->after('id');
                }
                if (! Schema::hasColumn('akun_perkiraan', 'nama_bidang')) {
                    $table->string('nama_bidang', 120)->nullable()->index()->after('kode_bidang');
                }
                if (! Schema::hasColumn('akun_perkiraan', 'rab')) {
                    $table->decimal('rab', 15, 2)->default(0)->after('saldo_awal_tanggal');
                }
                if (! Schema::hasColumn('akun_perkiraan', 'realisasi')) {
                    $table->decimal('realisasi', 15, 2)->default(0)->after('rab');
                }
                if (! Schema::hasColumn('akun_perkiraan', 'sisa_rab')) {
                    $table->decimal('sisa_rab', 15, 2)->default(0)->after('realisasi');
                }
            });

            // Lepas unique tunggal kode_perkiraan dulu agar multi-bidang (mis. Bidang 01 & 21) bisa memakai kode sama
            try {
                Schema::table('akun_perkiraan', function (Blueprint $table) {
                    $table->dropUnique('akun_perkiraan_kode_perkiraan_unique');
                });
            } catch (\Throwable) {
                // Index sudah dilepas sebelumnya
            }

            Schema::table('akun_perkiraan', function (Blueprint $table) {
                $table->string('kode_perkiraan', 60)->change();
                $table->string('kategori', 80)->nullable()->default('-')->change();
            });

            try {
                Schema::table('akun_perkiraan', function (Blueprint $table) {
                    $table->unique(['kode_bidang', 'kode_perkiraan'], 'akun_bidang_kode_unique');
                });
            } catch (\Throwable) {
                // Composite unique sudah ada
            }
        }

        if (Schema::hasTable('master_perkiraans')) {
            try {
                Schema::table('master_perkiraans', function (Blueprint $table) {
                    $table->dropUnique('master_perkiraans_kode_unique');
                });
            } catch (\Throwable) {
                // Index sudah dilepas sebelumnya
            }

            try {
                Schema::table('master_perkiraans', function (Blueprint $table) {
                    $table->unique(['kode_bagian', 'kode'], 'master_perkiraan_bagian_kode_unique');
                });
            } catch (\Throwable) {
                // Composite unique sudah ada
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('akun_perkiraan')) {
            try {
                Schema::table('akun_perkiraan', function (Blueprint $table) {
                    $table->dropUnique('akun_bidang_kode_unique');
                });
            } catch (\Throwable) {
            }

            Schema::table('akun_perkiraan', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    'kode_bidang', 'nama_bidang', 'rab', 'realisasi', 'sisa_rab',
                ], fn ($col) => Schema::hasColumn('akun_perkiraan', $col)));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('master_perkiraans')) {
            try {
                Schema::table('master_perkiraans', function (Blueprint $table) {
                    $table->dropUnique('master_perkiraan_bagian_kode_unique');
                });
            } catch (\Throwable) {
            }
        }
    }
};
