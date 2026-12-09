<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users') || app()->runningUnitTests()) {
            return;
        }

        $defaultPassword = Hash::make('password');

        $accounts = [
            ['email' => 'admin@kabarpriangan.co.id', 'name' => 'Super Administrator', 'role' => 'administrator'],
            ['email' => 'iklan@kabarpriangan.co.id', 'name' => 'Staf Divisi Iklan', 'role' => 'iklan'],
            ['email' => 'keuangan@kabarpriangan.co.id', 'name' => 'Manajer Keuangan', 'role' => 'keuangan'],
            ['email' => 'faktur@kabarpriangan.co.id', 'name' => 'Staf Faktur & Piutang', 'role' => 'faktur'],
            ['email' => 'anggaran@kabarpriangan.co.id', 'name' => 'Staf Pengeluaran & Anggaran', 'role' => 'anggaran'],
            ['email' => 'accounting@kabarpriangan.co.id', 'name' => 'Staf Divisi Accounting', 'role' => 'accounting'],
            ['email' => 'sirkulasi@kabarpriangan.co.id', 'name' => 'Staf Divisi Sirkulasi', 'role' => 'sirkulasi'],
            ['email' => 'kasir@kabarpriangan.co.id', 'name' => 'Staf Divisi Kasir', 'role' => 'kasir'],
            ['email' => 'billing@kabarpriangan.co.id', 'name' => 'Staf Divisi Billing', 'role' => 'billing'],
            ['email' => 'inkaso@kabarpriangan.co.id', 'name' => 'Petugas Inkaso Lapangan', 'role' => 'petugas_inkaso'],
            ['email' => 'ahmad.inkaso@kabarpriangan.co.id', 'name' => 'Ahmad Supardi', 'role' => 'petugas_inkaso'],
            ['email' => 'randi.inkaso@kabarpriangan.co.id', 'name' => 'Randi Kurnia', 'role' => 'petugas_inkaso'],
            ['email' => 'rudi.inkaso@kabarpriangan.co.id', 'name' => 'Rudi Hermawan (Inkaso Lapangan)', 'role' => 'petugas_inkaso'],
            ['email' => 'dadan.inkaso@kabarpriangan.co.id', 'name' => 'Dadan Ramdani (Inkaso Lapangan)', 'role' => 'petugas_inkaso'],
            ['email' => 'sekum@kabarpriangan.co.id', 'name' => 'Staf Sekum & SDM', 'role' => 'sekum'],
            ['email' => 'redaksi@kabarpriangan.co.id', 'name' => 'Staf Divisi Redaksi', 'role' => 'redaksi'],
            ['email' => 'pimpinan@kabarpriangan.co.id', 'name' => 'Sekretariat Pimpinan', 'role' => 'pimpinan'],
            ['email' => 'teknik.redaksi@kabarpriangan.co.id', 'name' => 'Staf Teknik Redaksi', 'role' => 'teknik_redaksi'],
            ['email' => 'online@kabarpriangan.co.id', 'name' => 'Staf Divisi Online', 'role' => 'online'],
        ];

        $hasStatusColumn = Schema::hasColumn('users', 'status');

        foreach ($accounts as $account) {
            $attributes = [
                'name'     => $account['name'],
                'password' => $defaultPassword,
                'role'     => $account['role'],
            ];

            if ($hasStatusColumn) {
                $attributes['status'] = 'active';
            }

            User::firstOrCreate(
                ['email' => $account['email']],
                $attributes
            );
        }
    }

    public function down(): void
    {
        // Pertahankan akun role bawaan agar data transaksi dan audit tetap utuh saat rollback parsial
    }
};
