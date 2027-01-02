<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Memindahkan berkas unggahan lama (RPP, modul ajar, lampiran tugas, piagam) dari disk publik ke disk privat. */
return new class extends Migration
{
    public function up(): void
    {
        $peta = [
            ['rpp', 'file_path'],
            ['modul_ajar', 'file_path'],
            ['tugas_pengganti', 'lampiran_path'],
            ['prestasi_siswa', 'piagam_path'],
        ];

        $publik = Storage::disk('public');
        $privat = Storage::disk('local');

        foreach ($peta as [$tabel, $kolom]) {
            DB::table($tabel)->whereNotNull($kolom)->orderBy('id')->each(function ($baris) use ($kolom, $publik, $privat) {
                $path = $baris->{$kolom};
                if (! $path || ! $publik->exists($path)) {
                    return;
                }

                $aliran = $publik->readStream($path);
                if ($aliran) {
                    $privat->writeStream($path, $aliran);
                    if (is_resource($aliran)) {
                        fclose($aliran);
                    }
                }

                if ($privat->exists($path)) {
                    $publik->delete($path);
                }
            });
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan ke penyimpanan publik demi keamanan.
    }
};
