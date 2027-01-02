<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tamu memilih orang yang ingin ditemui; orang tersebut mendapat notifikasi dan menjawab Temui / Tolak. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buku_tamu_umum', function (Blueprint $table) {
            $table->foreignId('bertemu_user_id')->nullable()->after('bertemu')->constrained('users')->nullOnDelete();
            $table->string('status_temu', 10)->nullable()->after('bertemu_user_id'); // menunggu | ditemui | ditolak
            $table->timestamp('ditanggapi_at')->nullable()->after('status_temu');
            $table->string('catatan_tanggapan', 250)->nullable()->after('ditanggapi_at');
        });
    }

    public function down(): void
    {
        Schema::table('buku_tamu_umum', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bertemu_user_id');
            $table->dropColumn(['status_temu', 'ditanggapi_at', 'catatan_tanggapan']);
        });
    }
};
