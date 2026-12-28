<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materi_pembelajaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->string('tingkat', 2);
            $table->enum('kelas_type', ['reguler', 'pilihan'])->default('reguler');
            $table->enum('semester', ['ganjil', 'genap']);
            $table->string('judul', 500);
            $table->unsignedInteger('urutan')->default(1);
            $table->foreignId('dibuat_oleh_guru_id')->nullable()->constrained('guru')->nullOnDelete();
            $table->timestamps();

            $table->index(['mata_pelajaran_id', 'tahun_ajaran_id', 'tingkat', 'semester'], 'materi_lookup');
        });

        Schema::table('jurnal_mengajar', function (Blueprint $table) {
            $table->foreignId('materi_pembelajaran_id')->nullable()->after('tujuan_pembelajaran_id')
                ->constrained('materi_pembelajaran')->nullOnDelete();
        });

        Schema::create('rpp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->string('tingkat', 2)->nullable();
            $table->enum('semester', ['ganjil', 'genap']);
            $table->string('judul', 255);
            $table->text('keterangan')->nullable();
            $table->string('file_path');
            $table->string('file_nama');
            $table->unsignedBigInteger('file_ukuran')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rpp');
        Schema::table('jurnal_mengajar', function (Blueprint $table) {
            $table->dropConstrainedForeignId('materi_pembelajaran_id');
        });
        Schema::dropIfExists('materi_pembelajaran');
    }
};
