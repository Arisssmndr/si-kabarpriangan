<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_perkiraans', function (Blueprint $table) {
            if (Schema::hasIndex('master_perkiraans', 'master_perkiraans_kode_unique')) {
                $table->dropUnique('master_perkiraans_kode_unique');
            }

            if (!Schema::hasIndex('master_perkiraans', 'master_perkiraans_kode_index')) {
                $table->index('kode', 'master_perkiraans_kode_index');
            }

            if (!Schema::hasIndex('master_perkiraans', 'master_perkiraans_bagian_kode_unique')) {
                $table->unique(['kode_bagian', 'kode'], 'master_perkiraans_bagian_kode_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('master_perkiraans', function (Blueprint $table) {
            if (Schema::hasIndex('master_perkiraans', 'master_perkiraans_bagian_kode_unique')) {
                $table->dropUnique('master_perkiraans_bagian_kode_unique');
            }

            if (Schema::hasIndex('master_perkiraans', 'master_perkiraans_kode_index')) {
                $table->dropIndex('master_perkiraans_kode_index');
            }

            if (!Schema::hasIndex('master_perkiraans', 'master_perkiraans_kode_unique')) {
                $table->unique('kode', 'master_perkiraans_kode_unique');
            }
        });
    }
};
