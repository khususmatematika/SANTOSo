<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rujukan_bk_wali', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('kelas_reguler_id')->constrained('kelas_reguler')->cascadeOnDelete();
            $table->foreignId('bk_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('penanganan_bk_id')->nullable()->constrained('penanganan_bk')->nullOnDelete();
            $table->text('pesan');
            $table->string('status', 20)->default('baru'); // baru | ditindaklanjuti
            $table->text('tanggapan_wali')->nullable();
            $table->timestamp('ditindaklanjuti_at')->nullable();
            $table->timestamps();

            $table->index(['kelas_reguler_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rujukan_bk_wali');
    }
};
