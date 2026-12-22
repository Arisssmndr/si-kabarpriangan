<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('agens') && !Schema::hasColumn('agens', 'kota')) {
            Schema::table('agens', function (Blueprint $table) {
                $table->string('kota', 100)->nullable()->after('wilayah');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('agens') && Schema::hasColumn('agens', 'kota')) {
            Schema::table('agens', function (Blueprint $table) {
                $table->dropColumn('kota');
            });
        }
    }
};
