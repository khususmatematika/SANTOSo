<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kegiatan Ekstra dan BI boleh lebih dari satu hari per minggu: kolom hari berisi daftar angka, mis. "3,5". */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kegiatan_ekstra', function (Blueprint $table) {
            $table->string('hari', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Tidak dikembalikan ke satu hari (akan memotong data).
    }
};
