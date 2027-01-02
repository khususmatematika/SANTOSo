<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensi_ekstra_siswa', function (Blueprint $table) {
            $table->unsignedBigInteger('izin_id')->nullable()->after('catatan_tatib')->index();
        });
    }

    public function down(): void
    {
        Schema::table('presensi_ekstra_siswa', function (Blueprint $table) {
            $table->dropColumn('izin_id');
        });
    }
};
