<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Isi Buku Tata Tertib (bab A-N, catatan tahapan, tanggal berlaku) yang dapat disunting admin. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buku_tatib_bab', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 10)->default('bab'); // bab | catatan | meta
            $table->string('huruf', 5)->nullable();
            $table->string('judul');
            $table->string('ikon', 40)->nullable();
            $table->unsignedSmallInteger('urut')->default(0);
            $table->json('blok')->nullable();
            $table->timestamps();
        });

        $data = json_decode(file_get_contents(database_path('data/buku_tatib.json')), true);
        $now = now();

        foreach ($data['bab'] as $b) {
            DB::table('buku_tatib_bab')->insert([
                'jenis' => 'bab', 'huruf' => $b['huruf'], 'judul' => $b['judul'], 'ikon' => $b['ikon'], 'urut' => $b['urut'],
                'blok' => json_encode($b['blok'], JSON_UNESCAPED_UNICODE), 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        DB::table('buku_tatib_bab')->insert([
            'jenis' => 'catatan', 'judul' => 'Catatan Tahapan Pembinaan', 'urut' => 0,
            'blok' => json_encode([['ol' => $data['catatan']]], JSON_UNESCAPED_UNICODE), 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('buku_tatib_bab')->insert([
            'jenis' => 'meta', 'judul' => $data['berlaku'], 'urut' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('buku_tatib_bab');
    }
};
