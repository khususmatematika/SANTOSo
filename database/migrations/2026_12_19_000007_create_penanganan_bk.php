<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penanganan_bk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jurnal_pembinaan_id')->unique()->constrained('jurnal_pembinaan_wali')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->enum('status', ['baru', 'diproses', 'selesai'])->default('baru');
            $table->foreignId('bk_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('ringkasan_wali')->nullable();
            $table->timestamp('diterima_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'tahun_ajaran_id']);
        });

        Schema::create('sesi_konseling_bk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penanganan_bk_id')->constrained('penanganan_bk')->cascadeOnDelete();
            $table->date('tanggal');
            $table->text('catatan');
            $table->text('tindak_lanjut')->nullable();
            $table->foreignId('bk_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_konseling_bk');
        Schema::dropIfExists('penanganan_bk');
    }
};
