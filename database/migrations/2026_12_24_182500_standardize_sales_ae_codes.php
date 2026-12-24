<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sales_ae')) {
            return;
        }

        $rows = DB::table('sales_ae')->orderBy('id')->get();

        // Tahap 1: Prefix sementara untuk mencegah bentrok unique constraint
        foreach ($rows as $row) {
            DB::table('sales_ae')
                ->where('id', $row->id)
                ->update(['kode_ae' => 'TMP_' . $row->id]);
        }

        // Tahap 2: Kode standar DBMS seragam 6 karakter AE0001, AE0002, ...
        $seq = 1;
        foreach ($rows as $row) {
            DB::table('sales_ae')
                ->where('id', $row->id)
                ->update([
                    'kode_ae'    => 'AE' . sprintf('%04d', $seq),
                    'updated_at' => now(),
                ]);
            $seq++;
        }
    }

    public function down(): void
    {
        // Standardisasi kode DBMS bersifat permanen
    }
};
