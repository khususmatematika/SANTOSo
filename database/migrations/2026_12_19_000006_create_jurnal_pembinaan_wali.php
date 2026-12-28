<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jurnal_pembinaan_wali', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->enum('semester', ['ganjil', 'genap']);
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->unsignedBigInteger('kelas_reguler_id');
            $table->foreignId('siswa_id')->nullable()->constrained('siswa')->nullOnDelete();
            $table->enum('sasaran', ['individu', 'klasikal'])->default('individu');
            $table->date('tanggal');
            $table->enum('bidang', ['akademik', 'kedisiplinan', 'kehadiran', 'karakter', 'pribadi_keluarga', 'prestasi', 'lainnya'])->default('akademik');
            $table->string('topik', 200);
            $table->text('uraian');
            $table->text('tindakan');
            $table->text('tindak_lanjut')->nullable();
            $table->enum('status', ['selesai', 'dipantau', 'rujuk_bk'])->default('dipantau');
            $table->timestamps();

            $table->index(['guru_id', 'tahun_ajaran_id', 'tanggal']);
            $table->index('siswa_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_pembinaan_wali');
    }
};
