<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Jurnal ekstra: kolom catatan kegiatan (selain materi) pada tiap pertemuan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensi_ekstra', function (Blueprint $table) {
            $table->string('catatan', 500)->nullable()->after('materi');
        });
    }

    public function down(): void
    {
        Schema::table('presensi_ekstra', function (Blueprint $table) {
            $table->dropColumn('catatan');
        });
    }
};
