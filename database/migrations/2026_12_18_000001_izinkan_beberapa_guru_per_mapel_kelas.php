<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satu kelas boleh memiliki lebih dari satu guru untuk mapel yang sama
 * (mis. PABP dengan beberapa guru, atau Matematika yang dipecah dua guru).
 * Keunikan sekarang per mapel + kelas + GURU + semester + tahun ajaran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembelajaran', function (Blueprint $table) {
            // dibuat lebih dulu agar foreign key tetap punya indeks pendukung
            $table->unique(
                ['mata_pelajaran_id', 'kelas_type', 'kelas_id', 'guru_id', 'semester', 'tahun_ajaran_id'],
                'pembelajaran_unique_guru'
            );
        });

        Schema::table('pembelajaran', function (Blueprint $table) {
            $table->dropUnique('pembelajaran_unique');
        });
    }

    public function down(): void
    {
        Schema::table('pembelajaran', function (Blueprint $table) {
            $table->unique(
                ['mata_pelajaran_id', 'kelas_type', 'kelas_id', 'semester', 'tahun_ajaran_id'],
                'pembelajaran_unique'
            );
        });

        Schema::table('pembelajaran', function (Blueprint $table) {
            $table->dropUnique('pembelajaran_unique_guru');
        });
    }
};
