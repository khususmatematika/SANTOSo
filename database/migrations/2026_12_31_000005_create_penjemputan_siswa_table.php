<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Siswa dijemput pulang: tatib mengajukan, piket KBM mengonfirmasi; setelah disetujui masuk jurnal guru sebagai sakit/izin mulai jam jemput. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('izin_siswa', function (Blueprint $table) {
            $table->time('jam_mulai')->nullable()->after('tanggal_selesai'); // berlaku mulai jam ini pada tanggal_mulai
        });

        Schema::create('penjemputan_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('jam_jemput');
            $table->string('alasan_jenis', 10); // sakit | keperluan
            $table->string('alasan', 500)->nullable();
            $table->string('nama_penjemput', 150);
            $table->string('status_penjemput', 30);
            $table->string('status', 12)->default('menunggu'); // menunggu | disetujui | ditolak
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('dikonfirmasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dikonfirmasi_at')->nullable();
            $table->string('catatan_konfirmasi', 300)->nullable();
            $table->foreignId('izin_id')->nullable()->constrained('izin_siswa')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penjemputan_siswa');
        Schema::table('izin_siswa', function (Blueprint $table) {
            $table->dropColumn('jam_mulai');
        });
    }
};
