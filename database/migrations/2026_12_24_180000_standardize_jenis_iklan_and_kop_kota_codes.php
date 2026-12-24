<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Standardisasi kode jenis_iklan menjadi PREFIX(3: CTK/ONL/PTV) + SEQ(3: 001, 002, ...) berurutan global
        if (Schema::hasTable('jenis_iklan') && Schema::hasTable('kategori_media')) {
            $kategoriMap = DB::table('kategori_media')->pluck('kode', 'id');
            $rows = DB::table('jenis_iklan')->orderBy('kategori_media_id')->orderBy('id')->get();

            // Tahap 1: Hindari bentrok unique constraint dengan prefix sementara
            foreach ($rows as $row) {
                DB::table('jenis_iklan')
                    ->where('id', $row->id)
                    ->update(['kode_jenis' => 'TMP_' . $row->id]);
            }

            // Tahap 2: Tetapkan kode standar seragam 6 karakter dengan urutan global 001..N
            $seq = 1;
            foreach ($rows as $row) {
                $katKode = strtoupper(trim((string) ($kategoriMap[$row->kategori_media_id] ?? 'CTK')));
                $prefix = match (true) {
                    in_array($katKode, ['KRN', 'CTK', 'KORAN', 'CETAK'], true) || str_contains($katKode, 'KORAN') => 'CTK',
                    in_array($katKode, ['ONL', 'ONLINE'], true) || str_contains($katKode, 'ONLINE') => 'ONL',
                    in_array($katKode, ['PTV', 'TV'], true) || str_contains($katKode, 'TV') => 'PTV',
                    default => str_pad(substr($katKode, 0, 3), 3, 'X'),
                };

                $newCode = $prefix . sprintf('%03d', $seq);
                DB::table('jenis_iklan')
                    ->where('id', $row->id)
                    ->update([
                        'kode_jenis' => $newCode,
                        'updated_at' => now(),
                    ]);
                $seq++;
            }
        }

        // 2. Standardisasi kode kop_kota menjadi KOP001, KOP002, ... urut berdasarkan nomor_halaman
        if (Schema::hasTable('kop_kota')) {
            $kops = DB::table('kop_kota')->orderBy('nomor_halaman')->orderBy('id')->get();

            foreach ($kops as $kop) {
                DB::table('kop_kota')
                    ->where('id', $kop->id)
                    ->update(['kode' => 'TMP_' . $kop->id]);
            }

            $seq = 1;
            foreach ($kops as $kop) {
                DB::table('kop_kota')
                    ->where('id', $kop->id)
                    ->update([
                        'kode'       => 'KOP' . sprintf('%03d', $seq),
                        'updated_at' => now(),
                    ]);
                $seq++;
            }
        }
    }

    public function down(): void
    {
        // Tidak membalikkan kode lama karena standardisasi ID DBMS bersifat permanen
    }
};
