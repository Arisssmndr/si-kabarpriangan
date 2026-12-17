<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('setoran_inkaso_lapangans')) {
            return;
        }

        Schema::table('setoran_inkaso_lapangans', function (Blueprint $table) {
            if (!Schema::hasColumn('setoran_inkaso_lapangans', 'scanned_by_kasir_id')) {
                $table->unsignedBigInteger('scanned_by_kasir_id')->nullable()->index()->after('waktu_terima_lapangan');
            }
            if (!Schema::hasColumn('setoran_inkaso_lapangans', 'scanned_at')) {
                $table->dateTime('scanned_at')->nullable()->index()->after('scanned_by_kasir_id');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('setoran_inkaso_lapangans')) {
            return;
        }

        Schema::table('setoran_inkaso_lapangans', function (Blueprint $table) {
            $cols = array_filter(['scanned_by_kasir_id', 'scanned_at'], fn ($col) => Schema::hasColumn('setoran_inkaso_lapangans', $col));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
