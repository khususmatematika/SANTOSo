<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kegiatan_sekolah', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->text('keterangan')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('sasaran', 10)->default('semua'); // semua | tingkat | kelas
            $table->string('tingkat', 2)->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tanggal_mulai', 'tanggal_selesai']);
        });

        Schema::create('kegiatan_sekolah_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_sekolah_id')->constrained('kegiatan_sekolah')->cascadeOnDelete();
            $table->unsignedBigInteger('kelas_reguler_id')->index();
            $table->unique(['kegiatan_sekolah_id', 'kelas_reguler_id'], 'kegiatan_kelas_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kegiatan_sekolah_kelas');
        Schema::dropIfExists('kegiatan_sekolah');
    }
};
