<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('password');

        $users = [
            [
                'email'    => 'system@kabarpriangan.co.id',
                'name'     => 'Sistem Kabar Priangan',
                'password' => $defaultPassword,
                'role'     => 'administrator',
                'status'   => 'active',
            ],
            [
                'email'    => 'admin@kabarpriangan.co.id',
                'name'     => 'Super Administrator',
                'password' => $defaultPassword,
                'role'     => 'administrator',
            ],
            [
                'email'    => 'iklan@kabarpriangan.co.id',
                'name'     => 'Staf Divisi Iklan',
                'password' => $defaultPassword,
                'role'     => 'iklan',
            ],
            [
                'email'    => 'keuangan@kabarpriangan.co.id',
                'name'     => 'Manajer Keuangan',
                'password' => $defaultPassword,
                'role'     => 'keuangan', 
            ],
            [
                'email'    => 'faktur@kabarpriangan.co.id',
                'name'     => 'Staf Faktur & Piutang',
                'password' => $defaultPassword,
                'role'     => 'faktur',
                'status'   => 'active',
            ],
            [
                'email'    => 'anggaran@kabarpriangan.co.id',
                'name'     => 'Staf Pengeluaran & Anggaran',
                'password' => $defaultPassword,
                'role'     => 'anggaran',
                'status'   => 'active',
            ],
            [
                'email'    => 'accounting@kabarpriangan.co.id',
                'name'     => 'Staf Divisi Accounting',
                'password' => $defaultPassword,
                'role'     => 'accounting',
            ],
            [
                'email'    => 'sirkulasi@kabarpriangan.co.id',
                'name'     => 'Staf Divisi Sirkulasi',
                'password' => $defaultPassword,
                'role'     => 'sirkulasi',
            ],
            [
                'email'    => 'kasir@kabarpriangan.co.id',
                'name'     => 'Staf Divisi Kasir',
                'password' => $defaultPassword,
                'role'     => 'kasir',
                'status'   => 'active',
            ],
            [
                'email'    => 'billing@kabarpriangan.co.id',
                'name'     => 'Staf Divisi Billing',
                'password' => $defaultPassword,
                'role'     => 'billing',
                'status'   => 'active',
            ],
            [
                'email'    => 'inkaso@kabarpriangan.co.id',
                'name'     => 'Petugas Inkaso Lapangan',
                'password' => $defaultPassword,
                'role'     => 'petugas_inkaso',
                'status'   => 'active',
            ],
            [
                'email'    => 'ahmad.inkaso@kabarpriangan.co.id',
                'name'     => 'Ahmad Supardi',
                'password' => $defaultPassword,
                'role'     => 'petugas_inkaso',
                'status'   => 'active',
            ],
            [
                'email'    => 'randi.inkaso@kabarpriangan.co.id',
                'name'     => 'Randi Kurnia',
                'password' => $defaultPassword,
                'role'     => 'petugas_inkaso',
                'status'   => 'active',
            ],
            [
                'email'    => 'sekum@kabarpriangan.co.id',
                'name'     => 'Staf Sekum & SDM',
                'password' => $defaultPassword,
                'role'     => 'sekum',
                'status'   => 'active',
            ],
            [
                'email'    => 'redaksi@kabarpriangan.co.id',
                'name'     => 'Staf Divisi Redaksi',
                'password' => $defaultPassword,
                'role'     => 'redaksi',
                'status'   => 'active',
            ],
            [
                'email'    => 'pimpinan@kabarpriangan.co.id',
                'name'     => 'Sekretariat Pimpinan',
                'password' => $defaultPassword,
                'role'     => 'pimpinan',
                'status'   => 'active',
            ],
            [
                'email'    => 'teknik.redaksi@kabarpriangan.co.id',
                'name'     => 'Staf Teknik Redaksi',
                'password' => $defaultPassword,
                'role'     => 'teknik_redaksi',
                'status'   => 'active',
            ],
            [
                'email'    => 'online@kabarpriangan.co.id',
                'name'     => 'Staf Divisi Online',
                'password' => $defaultPassword,
                'role'     => 'online',
                'status'   => 'active',
            ],
            // User pengujian lama diperbarui menjadi role iklan agar sinkron dengan modul iklan yang sudah dikerjakan
            [
                'email'    => 'test@example.com',
                'name'     => 'Test User Iklan',
                'password' => $defaultPassword,
                'role'     => 'iklan',
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name'     => $data['name'],
                    'password' => $data['password'],
                    'role'     => $data['role'],
                    'status'   => $data['status'] ?? 'active',
                ]
            );
        }

        $this->call([
            MasterPerkiraanSeeder::class,
            KategoriDanJenisIklanSeeder::class,
            DivisiIklanMasterSeeder::class,
            SampleTransaksiSeeder::class,
            KeuanganModuleSeeder::class,
            KasirIntegrasiSeeder::class,
        ]);
    }
}
