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

        $attributes = [
            'name'     => 'Sistem Kabar Priangan',
            'password' => Hash::make('password'),
            'role'     => 'administrator',
        ];

        if (Schema::hasColumn('users', 'status')) {
            $attributes['status'] = 'active';
        }

        User::firstOrCreate(
            ['email' => 'system@kabarpriangan.co.id'],
            $attributes
        );
    }

    public function down(): void
    {
        // Pertahankan akun sistem agar relasi audit tetap valid
    }
};
