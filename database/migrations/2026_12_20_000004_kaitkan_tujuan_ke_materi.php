<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu materi dapat memiliki satu atau lebih tujuan pembelajaran.
        // Tujuan lama tetap ada (materi_pembelajaran_id kosong) dan dapat dikaitkan ke materi dari halaman Materi.
        Schema::table('tujuan_pembelajaran', function (Blueprint $table) {
            $table->foreignId('materi_pembelajaran_id')->nullable()->after('mata_pelajaran_id')
                ->constrained('materi_pembelajaran')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tujuan_pembelajaran', function (Blueprint $table) {
            $table->dropConstrainedForeignId('materi_pembelajaran_id');
        });
    }
};
