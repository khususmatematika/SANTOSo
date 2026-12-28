<?php

namespace App\Services\TahunAjaran;

use App\Models\AnggotaKelas;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;

class RolloverTahunAjaranService
{
    /**
     * Menandai siswa kelas reguler tingkat 12 sebagai lulus, dan menghitung
     * berapa siswa tingkat 10-11 yang siap naik tingkat.
     *
     * Siswa TIDAK otomatis dipindah ke kelas baru secara 1:1, karena
     * pembagian kelas baru (mis. X-1 bisa pecah jadi XI-1 dan XI-2)
     * adalah keputusan Admin. Admin memasukkan siswa ke kelas baru
     * lewat menu Data Kelas > Import Anggota (fitur yang sama seperti
     * import biasa), menggunakan NIS siswa yang sudah "siap naik tingkat".
     *
     * @return array{lulus: int, naik_tingkat: int}
     */
    public function rollover(TahunAjaran $dari, TahunAjaran $ke): array
    {
        $hasil = ['lulus' => 0, 'naik_tingkat' => 0];

        DB::transaction(function () use ($dari, &$hasil) {
            $anggotaRegulerLama = AnggotaKelas::where('tahun_ajaran_id', $dari->id)
                ->where('kelas_type', 'reguler')
                ->with(['kelas', 'siswa'])
                ->get();

            foreach ($anggotaRegulerLama as $anggota) {
                $kelasLama = $anggota->kelas;

                if (! $kelasLama || ! $anggota->siswa) {
                    continue;
                }

                if ($kelasLama->tingkat === '12') {
                    $anggota->siswa->update(['status' => 'lulus']);
                    $hasil['lulus']++;
                } else {
                    $hasil['naik_tingkat']++;
                }
            }
        });

        return $hasil;
    }
}
