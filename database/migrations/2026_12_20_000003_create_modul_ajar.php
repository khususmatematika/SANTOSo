<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modul_ajar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->foreignId('materi_pembelajaran_id')->constrained('materi_pembelajaran')->cascadeOnDelete();
            $table->string('catatan', 500)->nullable();
            $table->string('file_path');
            $table->string('file_nama');
            $table->unsignedBigInteger('file_ukuran')->default(0);
            $table->timestamps();

            // Satu modul per guru untuk setiap materi (unggah ulang = mengganti).
            $table->unique(['guru_id', 'materi_pembelajaran_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modul_ajar');
    }
};
