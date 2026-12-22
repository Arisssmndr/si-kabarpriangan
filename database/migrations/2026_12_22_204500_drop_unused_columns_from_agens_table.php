<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('agens')) {
            $cols = array_values(array_filter(
                ['induk_agen', 'jatah_default', 'plafon_piutang'],
                fn (string $col) => Schema::hasColumn('agens', $col)
            ));

            if (!empty($cols)) {
                Schema::table('agens', function (Blueprint $table) use ($cols) {
                    $table->dropColumn($cols);
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('agens')) {
            Schema::table('agens', function (Blueprint $table) {
                if (!Schema::hasColumn('agens', 'induk_agen')) {
                    $table->string('induk_agen', 150)->nullable()->after('kategori');
                }
                if (!Schema::hasColumn('agens', 'jatah_default')) {
                    $table->integer('jatah_default')->default(0)->after('telepon');
                }
                if (!Schema::hasColumn('agens', 'plafon_piutang')) {
                    $table->decimal('plafon_piutang', 15, 2)->default(0)->after('jatah_default');
                }
            });
        }
    }
};
