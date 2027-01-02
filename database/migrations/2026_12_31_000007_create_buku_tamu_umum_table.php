<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Buku tamu umum sekolah (dicatat piket KBM). Berbeda dengan buku tamu perizinan siswa milik tatib. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buku_tamu_umum', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('instansi', 150)->nullable();
            $table->string('no_hp', 30)->nullable();
            $table->unsignedSmallInteger('jumlah_tamu')->default(1);
            $table->string('bertemu', 150)->nullable();
            $table->string('keperluan', 400);
            $table->timestamp('jam_datang')->useCurrent();
            $table->timestamp('jam_pulang')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('jam_datang');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buku_tamu_umum');
    }
};
