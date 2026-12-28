<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas_pilihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->string('nama_kelas');
            $table->foreignId('jenis_rombel_id')->constrained('jenis_rombel');
            $table->enum('tingkat', ['10', '11', '12']);
            $table->foreignId('guru_pengajar_id')->nullable()->constrained('guru')->nullOnDelete();
            $table->timestamps();

            $table->unique(['nama_kelas', 'tahun_ajaran_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas_pilihan');
    }
};
