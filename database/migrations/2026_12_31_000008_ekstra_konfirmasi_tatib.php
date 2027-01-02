<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Presensi Ekstra dan BI: pembina menandai hadir / tidak masuk; tatib mengonfirmasi sakit / izin / alpa (seperti kehadiran KBM). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensi_ekstra_siswa', function (Blueprint $table) {
            $table->string('status', 15)->default('hadir')->change();
            $table->string('status_awal', 15)->default('hadir')->after('status');
            $table->string('catatan_tatib', 255)->nullable()->after('keterangan');
            $table->foreignId('diverifikasi_oleh')->nullable()->after('catatan_tatib')->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable()->after('diverifikasi_oleh');
        });

        // Data dari patch sebelumnya: yang bukan hadir dianggap sudah final (sudah ditetapkan pembina/tatib).
        DB::table('presensi_ekstra_siswa')->where('status', '!=', 'hadir')->update(['status_awal' => 'tidak_masuk', 'diverifikasi_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('presensi_ekstra_siswa', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diverifikasi_oleh');
            $table->dropColumn(['status_awal', 'catatan_tatib', 'diverifikasi_at']);
        });
    }
};
