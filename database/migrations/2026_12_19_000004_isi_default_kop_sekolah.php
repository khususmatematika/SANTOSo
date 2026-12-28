<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $default = [
            'baris_pemerintah' => 'PEMERINTAH PROVINSI JAWA TIMUR',
            'baris_dinas' => 'DINAS PENDIDIKAN',
            'nama_sekolah' => 'SMA NEGERI 1 TUREN',
            'alamat_sekolah' => 'Jalan Mayjend Panjaitan 65 Turen, Malang 65175, Telp (0341) 824711',
            'kontak_sekolah' => 'Laman: www.smanegeri1turen.sch.id, pos-el: admin@smanegeri1turen.sch.id',
            'nama_penandatangan' => 'Agus Harianto, M.Pd.',
            'nip_kepala_sekolah' => '197008272005011007',
            'jabatan_penandatangan' => 'Kepala Sekolah',
            'kota_penerbitan' => 'Turen',
        ];

        $baris = DB::table('pengaturan_cetak')->where('id', 1)->first();

        if (! $baris) {
            DB::table('pengaturan_cetak')->insert(['id' => 1, ...$default, 'created_at' => now(), 'updated_at' => now()]);

            return;
        }

        // Hanya mengisi kolom yang masih kosong; data yang sudah diisi admin tidak ditimpa.
        $isi = [];
        foreach ($default as $kolom => $nilai) {
            if (blank($baris->{$kolom} ?? null)) {
                $isi[$kolom] = $nilai;
            }
        }

        if ($isi) {
            DB::table('pengaturan_cetak')->where('id', 1)->update($isi);
        }
    }

    public function down(): void
    {
    }
};
