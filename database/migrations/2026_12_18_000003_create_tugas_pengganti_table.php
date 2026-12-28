<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tugas_pengganti', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->foreignId('jadwal_pelajaran_id')->constrained('jadwal_pelajaran')->cascadeOnDelete();
            $table->foreignId('pembelajaran_id')->constrained('pembelajaran')->cascadeOnDelete();
            $table->date('tanggal');
            $table->enum('alasan', ['sakit', 'izin', 'dinas_luar', 'lainnya'])->default('izin');
            $table->string('judul', 200);
            $table->text('instruksi');
            $table->string('tautan', 500)->nullable();
            $table->string('lampiran_path')->nullable();
            $table->string('lampiran_nama')->nullable();
            $table->timestamps();

            $table->unique(['jadwal_pelajaran_id', 'tanggal'], 'tugas_jadwal_tanggal_unique');
            $table->index(['tanggal', 'pembelajaran_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tugas_pengganti');
    }
};
