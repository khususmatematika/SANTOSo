<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispensasi_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            // Kosong = seluruh jam pelajaran pada tanggal tersebut.
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->string('alasan', 255);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['siswa_id', 'tanggal_mulai', 'tanggal_selesai'], 'dispensasi_siswa_periode_idx');
        });

        Schema::table('presensi_siswa', function (Blueprint $table) {
            $table->foreignId('dispensasi_id')->nullable()->after('keterangan')->constrained('dispensasi_siswa')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('presensi_siswa', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dispensasi_id');
        });

        Schema::dropIfExists('dispensasi_siswa');
    }
};
