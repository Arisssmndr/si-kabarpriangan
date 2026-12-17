<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sirkulasi_jatah_harians')) {
            Schema::create('sirkulasi_jatah_harians', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->index();
                $table->unsignedBigInteger('agen_id')->index();
                $table->integer('langganan')->default(0);
                $table->integer('konsinyasi')->default(0);
                $table->integer('gratis')->default(0);
                $table->integer('pengenalan')->default(0);
                $table->integer('insidentil')->default(0);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['tanggal', 'agen_id'], 'sirkulasi_jatah_tanggal_agen_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sirkulasi_jatah_harians');
    }
};
