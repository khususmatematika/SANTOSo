<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggota_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->string('kelas_type'); // 'reguler' atau 'pilihan' (lihat morph map)
            $table->unsignedBigInteger('kelas_id');
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['siswa_id', 'kelas_type', 'kelas_id', 'tahun_ajaran_id'], 'anggota_kelas_unique');
            $table->index(['kelas_type', 'kelas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggota_kelas');
    }
};
