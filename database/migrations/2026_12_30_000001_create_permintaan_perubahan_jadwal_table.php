<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan_perubahan_jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_pelajaran_id')->constrained('jadwal_pelajaran')->cascadeOnDelete();
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();

            // Jadwal saat diajukan (arsip, supaya riwayat tetap terbaca walau jadwal sudah berubah)
            $table->unsignedTinyInteger('hari_lama');
            $table->time('jam_mulai_lama');
            $table->time('jam_selesai_lama');
            $table->string('ruang_lama', 50)->nullable();

            // Jadwal yang diusulkan guru
            $table->unsignedTinyInteger('hari_baru');
            $table->time('jam_mulai_baru');
            $table->time('jam_selesai_baru');
            $table->string('ruang_baru', 50)->nullable();

            $table->text('alasan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak', 'dibatalkan'])->default('menunggu');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_perubahan_jadwal');
    }
};
