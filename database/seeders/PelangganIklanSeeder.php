<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Pelanggan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PelangganIklanSeeder extends Seeder
{
    /**
     * Hapus data pemasang/pelanggan lama dan isi 10 data baru
     * dengan format kode PGN{YY}{0001} (contoh: PGN260001), reset tiap tahun.
     */
    public function run(): void
    {
        $yy = now('Asia/Jakarta')->format('y');

        $daftarPemasang = [
            [
                'nama_instansi' => 'Bagian Protokol & Komunikasi Pimpinan Pemkot Tasikmalaya',
                'jenis_klien'   => 'Pemda',
                'npwp_nik'      => '00.123.456.7-425.000',
                'alamat'        => 'Jl. Letnan Harun No. 1, Bale Kota Tasikmalaya',
                'kontak_pic'    => 'Hendra Wijaya',
                'no_telp'       => '0265-331001',
                'email'         => 'prokopim@tasikmalayakota.go.id',
                'credit_limit'  => 50000000,
            ],
            [
                'nama_instansi' => 'PT Bank BJB Kantor Cabang Tasikmalaya',
                'jenis_klien'   => 'Swasta',
                'npwp_nik'      => '01.304.221.8-425.000',
                'alamat'        => 'Jl. Mayor Utarya No. 30, Kota Tasikmalaya',
                'kontak_pic'    => 'Rina Marlina',
                'no_telp'       => '0265-331880',
                'email'         => 'bjb.tasik@bankbjb.co.id',
                'credit_limit'  => 75000000,
            ],
            [
                'nama_instansi' => 'Bank Indonesia Kantor Perwakilan Tasikmalaya',
                'jenis_klien'   => 'BUMN',
                'npwp_nik'      => '00.001.112.3-425.000',
                'alamat'        => 'Jl. Sutisna Senjaya No. 19, Kota Tasikmalaya',
                'kontak_pic'    => 'Dedi Kurniawan',
                'no_telp'       => '0265-332100',
                'email'         => 'bi.tasikmalaya@bi.go.id',
                'credit_limit'  => 100000000,
            ],
            [
                'nama_instansi' => 'Asia Plaza Tasikmalaya (PT Asia Sanprima Jaya)',
                'jenis_klien'   => 'Swasta',
                'npwp_nik'      => '02.445.889.1-425.000',
                'alamat'        => 'Jl. KHZ. Mustofa No. 326, Kota Tasikmalaya',
                'kontak_pic'    => 'Susi Susanti',
                'no_telp'       => '0265-235000',
                'email'         => 'promo@asiaplaza.co.id',
                'credit_limit'  => 40000000,
            ],
            [
                'nama_instansi' => 'Universitas Siliwangi (UNSIL)',
                'jenis_klien'   => 'Pemda',
                'npwp_nik'      => '00.334.556.2-425.000',
                'alamat'        => 'Jl. Siliwangi No. 24, Kahuripan, Kota Tasikmalaya',
                'kontak_pic'    => 'Asep Saepudin',
                'no_telp'       => '0265-330634',
                'email'         => 'humas@unsil.ac.id',
                'credit_limit'  => 35000000,
            ],
            [
                'nama_instansi' => 'RSUD dr. Soekardjo Kota Tasikmalaya',
                'jenis_klien'   => 'Pemda',
                'npwp_nik'      => '00.221.998.4-425.000',
                'alamat'        => 'Jl. Rumah Sakit No. 33, Kota Tasikmalaya',
                'kontak_pic'    => 'dr. Agus Santoso',
                'no_telp'       => '0265-331683',
                'email'         => 'humas@rsudsoekardjo.id',
                'credit_limit'  => 30000000,
            ],
            [
                'nama_instansi' => 'Diskominfo Kabupaten Ciamis',
                'jenis_klien'   => 'Pemda',
                'npwp_nik'      => '00.556.778.9-442.000',
                'alamat'        => 'Jl. Jenderal Sudirman No. 16, Kab. Ciamis',
                'kontak_pic'    => 'Yudi Permana',
                'no_telp'       => '0265-771015',
                'email'         => 'diskominfo@ciamiskab.go.id',
                'credit_limit'  => 45000000,
            ],
            [
                'nama_instansi' => 'Duta Com Advertising Agency',
                'jenis_klien'   => 'Agensi',
                'npwp_nik'      => '03.112.334.5-425.000',
                'alamat'        => 'Jl. Tentara Pelajar No. 48, Kota Tasikmalaya',
                'kontak_pic'    => 'Rizky Pratama',
                'no_telp'       => '0812-2345-8899',
                'email'         => 'order@dutacom.id',
                'credit_limit'  => 25000000,
            ],
            [
                'nama_instansi' => 'KPU Kabupaten Garut',
                'jenis_klien'   => 'Pemda',
                'npwp_nik'      => '00.778.112.6-443.000',
                'alamat'        => 'Jl. Suherman No. 147, Tarogong Kaler, Kab. Garut',
                'kontak_pic'    => 'Dadan Ramdani',
                'no_telp'       => '0262-232445',
                'email'         => 'sekretariat@kpu-garut.go.id',
                'credit_limit'  => 50000000,
            ],
            [
                'nama_instansi' => 'Budi Santoso (Walk-in / Perorangan)',
                'jenis_klien'   => 'Perorangan',
                'npwp_nik'      => '3278011205880001',
                'alamat'        => 'Jl. Mitra Batik No. 88, Kota Tasikmalaya',
                'kontak_pic'    => 'Budi Santoso',
                'no_telp'       => '0852-2311-4455',
                'email'         => 'budisantoso@gmail.com',
                'credit_limit'  => 0,
            ],
        ];

        DB::transaction(function () use ($daftarPemasang, $yy) {
            Schema::disableForeignKeyConstraints();
            if (Schema::hasTable('pelanggan')) {
                DB::table('pelanggan')->delete();
            }
            if (Schema::hasTable('customers')) {
                DB::table('customers')->where('tipe', 'iklan')->delete();
            }
            Schema::enableForeignKeyConstraints();

            foreach ($daftarPemasang as $idx => $item) {
                $kode = 'PGN' . $yy . str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT);
                Pelanggan::create([
                    'kode_pelanggan' => $kode,
                    'nama_instansi'  => $item['nama_instansi'],
                    'jenis_klien'    => $item['jenis_klien'],
                    'npwp_nik'       => $item['npwp_nik'],
                    'alamat'         => $item['alamat'],
                    'kontak_pic'     => $item['kontak_pic'],
                    'no_telp'        => $item['no_telp'],
                    'email'          => $item['email'],
                    'credit_limit'   => $item['credit_limit'],
                    'is_active'      => true,
                ]);
            }
        });
    }
}
