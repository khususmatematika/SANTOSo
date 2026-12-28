<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poin_prestasi', function (Blueprint $table) {
            $table->id();
            $table->enum('tingkat', ['sekolah', 'kecamatan', 'kabupaten', 'provinsi', 'nasional', 'internasional']);
            $table->enum('jenis', ['perorangan', 'beregu']);
            $table->unsignedSmallInteger('poin')->default(0);
            $table->timestamps();

            $table->unique(['tingkat', 'jenis']);
        });

        $perorangan = ['sekolah' => 5, 'kecamatan' => 10, 'kabupaten' => 15, 'provinsi' => 25, 'nasional' => 40, 'internasional' => 60];
        $beregu = ['sekolah' => 3, 'kecamatan' => 6, 'kabupaten' => 9, 'provinsi' => 15, 'nasional' => 25, 'internasional' => 40];

        foreach (['perorangan' => $perorangan, 'beregu' => $beregu] as $jenis => $daftar) {
            foreach ($daftar as $tingkat => $poin) {
                DB::table('poin_prestasi')->insert([
                    'tingkat' => $tingkat, 'jenis' => $jenis, 'poin' => $poin,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        Schema::create('prestasi_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->enum('semester', ['ganjil', 'genap']);
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->string('nama_prestasi', 200);
            $table->enum('bidang', ['akademik', 'olahraga', 'seni', 'keagamaan', 'lainnya'])->default('akademik');
            $table->enum('tingkat', ['sekolah', 'kecamatan', 'kabupaten', 'provinsi', 'nasional', 'internasional']);
            $table->enum('jenis', ['perorangan', 'beregu']);
            $table->string('nama_tim', 150)->nullable();
            $table->string('peringkat', 100);
            $table->string('penyelenggara', 200)->nullable();
            $table->date('tanggal');
            $table->string('piagam_path');
            $table->string('piagam_nama');
            $table->boolean('gunakan_poin')->default(false);
            $table->unsignedSmallInteger('poin_usulan')->default(0);
            $table->enum('status', ['menunggu_wali', 'ditolak_wali', 'disetujui_wali', 'menunggu_tatib', 'poin_disetujui', 'poin_ditolak'])->default('menunggu_wali');
            $table->foreignId('diverifikasi_wali_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_wali_at')->nullable();
            $table->text('catatan_wali')->nullable();
            $table->unsignedSmallInteger('poin_diterapkan')->default(0);
            $table->foreignId('diputuskan_tatib_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputuskan_tatib_at')->nullable();
            $table->text('catatan_tatib')->nullable();
            $table->timestamps();

            $table->index(['siswa_id', 'tahun_ajaran_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prestasi_siswa');
        Schema::dropIfExists('poin_prestasi');
    }
};
