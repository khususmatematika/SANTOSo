<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tanggal mulai dan selesai tiap semester (hanya informasi dan peringatan, tidak mengganti semester aktif otomatis). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tahun_ajarans', function (Blueprint $table) {
            $table->date('ganjil_mulai')->nullable();
            $table->date('ganjil_selesai')->nullable();
            $table->date('genap_mulai')->nullable();
            $table->date('genap_selesai')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tahun_ajarans', function (Blueprint $table) {
            $table->dropColumn(['ganjil_mulai', 'ganjil_selesai', 'genap_mulai', 'genap_selesai']);
        });
    }
};
