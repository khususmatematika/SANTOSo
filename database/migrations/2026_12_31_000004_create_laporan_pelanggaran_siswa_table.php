<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Siswa melaporkan sendiri pelanggarannya lewat HP; tatib yang menerima (menjadi catatan pelanggaran) atau menolak. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_pelanggaran_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('jenis_pelanggaran_id')->nullable()->constrained('jenis_pelanggaran')->nullOnDelete();
            $table->date('tanggal');
            $table->string('uraian', 600);
            $table->string('status', 15)->default('menunggu'); // menunggu | diterima | ditolak
            $table->foreignId('ditinjau_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditinjau_at')->nullable();
            $table->string('catatan_tinjau', 300)->nullable();
            $table->foreignId('pelanggaran_siswa_id')->nullable()->constrained('pelanggaran_siswa')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'tahun_ajaran_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_pelanggaran_siswa');
    }
};
