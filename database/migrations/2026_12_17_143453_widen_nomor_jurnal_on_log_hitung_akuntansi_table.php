<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('log_hitung_akuntansi', function (Blueprint $table) {
            $table->string('nomor_jurnal', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('log_hitung_akuntansi', function (Blueprint $table) {
            $table->string('nomor_jurnal', 35)->nullable()->change();
        });
    }
};
