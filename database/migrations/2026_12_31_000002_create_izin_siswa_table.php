<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Buku tamu perizinan: orang tua/wali datang melapor siswa sakit atau izin; otomatis masuk jurnal guru dan verifikasi kehadiran. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('izin_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->string('nama_tamu');
            $table->string('status_tamu', 30);
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->string('jenis', 10); // sakit | izin
            $table->string('keterangan', 500)->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps(); // created_at = waktu kunjungan

            $table->index(['siswa_id', 'tanggal_mulai', 'tanggal_selesai'], 'izin_siswa_tanggal_index');
        });

        Schema::table('presensi_siswa', function (Blueprint $table) {
            $table->foreignId('izin_id')->nullable()->after('dispensasi_id')->constrained('izin_siswa')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('presensi_siswa', function (Blueprint $table) {
            $table->dropConstrainedForeignId('izin_id');
        });
        Schema::dropIfExists('izin_siswa');
    }
};
