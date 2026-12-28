<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembelajaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->string('kelas_type');
            $table->unsignedBigInteger('kelas_id');
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->enum('semester', ['ganjil', 'genap']);
            $table->timestamps();

            $table->unique(
                ['mata_pelajaran_id', 'kelas_type', 'kelas_id', 'semester', 'tahun_ajaran_id'],
                'pembelajaran_unique'
            );
            $table->index(['kelas_type', 'kelas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembelajaran');
    }
};
