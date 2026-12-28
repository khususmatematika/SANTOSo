<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_cetak', function (Blueprint $table) {
            $table->string('baris_pemerintah')->nullable()->after('logo_kop_path');
            $table->string('baris_dinas')->nullable()->after('baris_pemerintah');
            $table->string('nama_sekolah')->nullable()->after('baris_dinas');
            $table->string('alamat_sekolah')->nullable()->after('nama_sekolah');
            $table->string('kontak_sekolah')->nullable()->after('alamat_sekolah');
            $table->string('nip_kepala_sekolah')->nullable()->after('nama_penandatangan');
            $table->string('kota_penerbitan')->nullable()->after('nip_kepala_sekolah');
            $table->date('tanggal_rapor')->nullable()->after('kota_penerbitan');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_cetak', function (Blueprint $table) {
            $table->dropColumn([
                'baris_pemerintah', 'baris_dinas', 'nama_sekolah', 'alamat_sekolah',
                'kontak_sekolah', 'nip_kepala_sekolah', 'kota_penerbitan', 'tanggal_rapor',
            ]);
        });
    }
};
