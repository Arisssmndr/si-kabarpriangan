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
        $hasStatusColumn = Schema::hasColumn('users', 'status');

        $accounts = [
            ['email' => 'iklan@kabarpriangan.co.id',           'name' => 'Staf Divisi Iklan',          'role' => 'iklan'],
            ['email' => 'sirkulasi@kabarpriangan.co.id',       'name' => 'Staf Divisi Sirkulasi',      'role' => 'sirkulasi'],
            ['email' => 'umum.sdm@kabarpriangan.co.id',        'name' => 'Staf Umum & SDM',            'role' => 'umum_sdm'],
            ['email' => 'accounting@kabarpriangan.co.id',      'name' => 'Staf Divisi Accounting',     'role' => 'accounting'],
            ['email' => 'redaksi@kabarpriangan.co.id',         'name' => 'Staf Divisi Redaksi',        'role' => 'redaksi'],
            ['email' => 'pimpinan@kabarpriangan.co.id',        'name' => 'Sekretariat Pimpinan',       'role' => 'pimpinan'],
            ['email' => 'teknik.redaksi@kabarpriangan.co.id',  'name' => 'Staf Teknik Redaksi',        'role' => 'teknik_redaksi'],
            ['email' => 'bank.penerbitan@kabarpriangan.co.id', 'name' => 'Staf Bank Penerbitan',       'role' => 'bank_penerbitan'],
            ['email' => 'pemasaran@kabarpriangan.co.id',       'name' => 'Staf Divisi Pemasaran',      'role' => 'pemasaran'],
            ['email' => 'beban.lain@kabarpriangan.co.id',      'name' => 'Staf Beban Lain-Lain Usaha', 'role' => 'beban_lain_usaha'],
            ['email' => 'koreksi.kwitansi@kabarpriangan.co.id','name' => 'Staf Koreksi Kwitansi',      'role' => 'koreksi_kwitansi'],
            ['email' => 'hutang.pajak@kabarpriangan.co.id',    'name' => 'Staf Hutang Pajak',          'role' => 'hutang_pajak'],
            ['email' => 'hutang.usaha@kabarpriangan.co.id',    'name' => 'Staf Hutang Hubungan Usaha', 'role' => 'hutang_hubungan_usaha'],
            ['email' => 'hutang.afiliasi@kabarpriangan.co.id', 'name' => 'Staf Hutang Afiliasi',       'role' => 'hutang_afiliasi'],
            ['email' => 'sekretariat@kabarpriangan.co.id',     'name' => 'Staf Sekretariat',           'role' => 'sekretariat'],
            ['email' => 'online@kabarpriangan.co.id',          'name' => 'Staf Divisi Online',         'role' => 'online'],
        ];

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
        // Pertahankan akun user yang sudah terdaftar agar histori pengajuan anggaran tetap utuh.
    }
};
