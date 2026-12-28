<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_pelanggaran', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->enum('kategori', ['ringan', 'sedang', 'berat'])->default('ringan');
            $table->unsignedSmallInteger('poin');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('tingkat_sp', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50);
            $table->unsignedInteger('ambang_poin')->unique();
            $table->text('tindakan')->nullable();
            $table->timestamps();
        });

        Schema::create('pelanggaran_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->enum('semester', ['ganjil', 'genap']);
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('jenis_pelanggaran_id')->constrained('jenis_pelanggaran')->restrictOnDelete();
            $table->date('tanggal');
            $table->unsignedSmallInteger('poin'); // snapshot poin saat dicatat
            $table->text('keterangan')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['siswa_id', 'tahun_ajaran_id']);
            $table->index(['tahun_ajaran_id', 'tanggal']);
        });

        Schema::create('pembinaan_bk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('tingkat_sp_id')->constrained('tingkat_sp')->cascadeOnDelete();
            $table->date('tanggal');
            $table->text('catatan');
            $table->enum('status', ['proses', 'selesai'])->default('proses');
            $table->foreignId('bk_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['siswa_id', 'tahun_ajaran_id', 'tingkat_sp_id'], 'pembinaan_siswa_sp_index');
        });

        Schema::create('panggilan_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('kelas_reguler_id')->nullable()->constrained('kelas_reguler')->nullOnDelete();
            $table->enum('dari', ['tatib', 'bk']);
            $table->foreignId('dipanggil_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('alasan')->nullable();
            $table->enum('status', ['dipanggil', 'selesai', 'batal'])->default('dipanggil');
            $table->timestamp('dipanggil_at');
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'dipanggil_at']);
            $table->index(['siswa_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('panggilan_siswa');
        Schema::dropIfExists('pembinaan_bk');
        Schema::dropIfExists('pelanggaran_siswa');
        Schema::dropIfExists('tingkat_sp');
        Schema::dropIfExists('jenis_pelanggaran');
    }
};
