<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nilai semester lalu hasil impor leger/e-rapor (semester 1-5 sejak kelas X).
        Schema::create('nilai_lama', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->string('mapel', 150);
            $table->unsignedTinyInteger('semester');
            $table->decimal('nilai', 5, 2);
            $table->timestamps();

            $table->unique(['siswa_id', 'mapel', 'semester']);
        });

        // Pengaturan potensi eligible per jenjang: X, XI, XII.
        Schema::create('eligible_pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('level', 4)->unique();
            $table->json('bobot')->nullable();
            $table->decimal('kuota', 5, 2)->nullable();
            $table->json('exclude')->nullable();
            $table->timestamps();
        });

        // Siswa yang dinyatakan tidak ikut pemeringkatan (diisi BK).
        Schema::create('eligible_tidak_ikut', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->unique()->constrained('siswa')->cascadeOnDelete();
            $table->string('alasan', 300);
            $table->foreignId('oleh_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eligible_tidak_ikut');
        Schema::dropIfExists('eligible_pengaturan');
        Schema::dropIfExists('nilai_lama');
    }
};
