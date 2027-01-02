<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Peran "Ekstra dan BI": kegiatan ekstrakurikuler/Pramuka/Bakat Istimewa, anggota, dan presensi oleh pembina (dikoreksi/direkap tatib). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kegiatan_ekstra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->string('nama', 120);
            $table->string('jenis', 20)->default('ekstrakurikuler'); // ekstrakurikuler | pramuka | bakat_istimewa
            $table->unsignedTinyInteger('hari')->nullable(); // 1=Senin ... 7=Minggu
            $table->string('keterangan', 300)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('kegiatan_ekstra_pembina', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_ekstra_id')->constrained('kegiatan_ekstra')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unique(['kegiatan_ekstra_id', 'user_id']);
        });

        Schema::create('kegiatan_ekstra_anggota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_ekstra_id')->constrained('kegiatan_ekstra')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->unique(['kegiatan_ekstra_id', 'siswa_id']);
        });

        Schema::create('presensi_ekstra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_ekstra_id')->constrained('kegiatan_ekstra')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('materi', 300)->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['kegiatan_ekstra_id', 'tanggal']);
        });

        Schema::create('presensi_ekstra_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('presensi_ekstra_id')->constrained('presensi_ekstra')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->string('status', 10)->default('hadir'); // hadir | sakit | izin | alpa
            $table->string('keterangan', 250)->nullable();
            $table->foreignId('dikoreksi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dikoreksi_at')->nullable();
            $table->unique(['presensi_ekstra_id', 'siswa_id']);
        });

        // Role baru (seeder tidak perlu dijalankan ulang di server).
        if (Schema::hasTable('roles') && class_exists(\Spatie\Permission\Models\Role::class)) {
            \Spatie\Permission\Models\Role::findOrCreate('ekstra_bi', 'web');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi_ekstra_siswa');
        Schema::dropIfExists('presensi_ekstra');
        Schema::dropIfExists('kegiatan_ekstra_anggota');
        Schema::dropIfExists('kegiatan_ekstra_pembina');
        Schema::dropIfExists('kegiatan_ekstra');
    }
};
