<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('jurnal_gab_masters')) {
            Schema::create('jurnal_gab_masters', function (Blueprint $table) {
                $table->id();
                $table->string('kode_gab', 20)->unique();
                $table->string('nama_gab', 120);
                $table->unsignedInteger('jurnal_id_kode')->default(4);
                $table->string('buku_nama', 120)->nullable();
                $table->string('referensi_prefixes', 255)->nullable();
                $table->string('sumber_default', 40)->nullable();
                $table->string('format_keterangan', 180)->nullable();
                $table->string('format_keterangan_tahunan', 180)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('kas_bagian_masters')) {
            Schema::create('kas_bagian_masters', function (Blueprint $table) {
                $table->id();
                $table->string('kode_bagian', 10)->unique();
                $table->string('nama_bagian', 120);
                $table->string('nama_divisi', 120);
                $table->string('divisi_aliases', 255)->nullable();
                $table->string('arah', 10)->default('BOTH');
                $table->string('kode_gab_ki', 20)->nullable();
                $table->string('kode_gab_ko', 20)->nullable();
                $table->string('default_coa_kode', 60)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table) {
                if (!Schema::hasColumn('customers', 'kode_coa_piutang')) {
                    $table->string('kode_coa_piutang', 60)->nullable()->after('tipe');
                }
                if (!Schema::hasColumn('customers', 'kode_coa_uang_muka')) {
                    $table->string('kode_coa_uang_muka', 60)->nullable()->after('kode_coa_piutang');
                }
            });
        }

        if (Schema::hasTable('agens')) {
            Schema::table('agens', function (Blueprint $table) {
                if (!Schema::hasColumn('agens', 'kode_coa_piutang')) {
                    $table->string('kode_coa_piutang', 60)->nullable()->after('saldo_piutang');
                }
                if (!Schema::hasColumn('agens', 'kode_coa_uang_muka')) {
                    $table->string('kode_coa_uang_muka', 60)->nullable()->after('kode_coa_piutang');
                }
            });
        }

        if (Schema::hasTable('jenis_iklan')) {
            Schema::table('jenis_iklan', function (Blueprint $table) {
                if (!Schema::hasColumn('jenis_iklan', 'kode_coa_pendapatan')) {
                    $table->string('kode_coa_pendapatan', 60)->nullable()->after('tarif_dasar');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('jenis_iklan') && Schema::hasColumn('jenis_iklan', 'kode_coa_pendapatan')) {
            Schema::table('jenis_iklan', fn (Blueprint $table) => $table->dropColumn('kode_coa_pendapatan'));
        }
        if (Schema::hasTable('agens')) {
            Schema::table('agens', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('agens', 'kode_coa_piutang') ? 'kode_coa_piutang' : null,
                    Schema::hasColumn('agens', 'kode_coa_uang_muka') ? 'kode_coa_uang_muka' : null,
                ]));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('customers', 'kode_coa_piutang') ? 'kode_coa_piutang' : null,
                    Schema::hasColumn('customers', 'kode_coa_uang_muka') ? 'kode_coa_uang_muka' : null,
                ]));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
        Schema::dropIfExists('kas_bagian_masters');
        Schema::dropIfExists('jurnal_gab_masters');
    }
};
