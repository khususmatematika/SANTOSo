<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu baris pengaturan: bobot nilai rapor vs prestasi (sertifikat) dalam penentuan eligible.
        Schema::create('eligible_prestasi_pengaturan', function (Blueprint $table) {
            $table->id();
            $table->boolean('aktif')->default(false);
            $table->decimal('bobot_rapor', 5, 2)->default(90);
            $table->decimal('bobot_prestasi', 5, 2)->default(10);
            $table->decimal('skor_maks', 6, 2)->default(100);
            $table->json('bidang')->nullable();
            $table->json('matriks')->nullable();
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eligible_prestasi_pengaturan');
    }
};
