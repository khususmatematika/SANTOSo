<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jurnal_mengajar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->enum('semester', ['ganjil', 'genap']);
            $table->foreignId('jadwal_pelajaran_id')->nullable()->constrained('jadwal_pelajaran')->nullOnDelete();
            $table->foreignId('pembelajaran_id')->constrained('pembelajaran')->cascadeOnDelete();
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('materi');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['jadwal_pelajaran_id', 'tanggal'], 'jurnal_jadwal_tanggal_unique');
            $table->index(['tahun_ajaran_id', 'tanggal']);
            $table->index(['pembelajaran_id', 'tanggal']);
        });

        Schema::create('presensi_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jurnal_mengajar_id')->constrained('jurnal_mengajar')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            // status = status final (setelah verifikasi tatib), status_awal = isian guru
            $table->enum('status', ['hadir', 'tidak_masuk', 'dispen', 'sakit', 'izin', 'alpa'])->default('hadir');
            $table->enum('status_awal', ['hadir', 'tidak_masuk', 'dispen'])->default('hadir');
            $table->string('keterangan')->nullable();      // keterangan dari guru
            $table->string('catatan_tatib')->nullable();   // catatan verifikasi tatib
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->timestamps();

            $table->unique(['jurnal_mengajar_id', 'siswa_id'], 'presensi_jurnal_siswa_unique');
            $table->index(['siswa_id', 'tahun_ajaran_id', 'status'], 'presensi_siswa_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi_siswa');
        Schema::dropIfExists('jurnal_mengajar');
    }
};
