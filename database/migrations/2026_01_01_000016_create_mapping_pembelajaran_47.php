<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mapping_pembelajaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->enum('tingkat', ['10', '11', '12']);
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->string('kelompok')->nullable();
            $table->unsignedInteger('nomor_urut')->nullable();
            $table->timestamps();

            $table->unique(['tingkat', 'mata_pelajaran_id', 'tahun_ajaran_id'], 'mapping_pembelajaran_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mapping_pembelajaran');
    }
};
