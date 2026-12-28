<?php

namespace App\Services\Cetak;

use App\Models\AnggotaKelas;
use App\Models\KelasReguler;
use App\Models\MappingPembelajaran;
use App\Models\Nilai;
use App\Models\PengaturanCetak;
use App\Models\Pembelajaran;
use App\Models\TahunAjaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class LegerPdfService
{
    public function generate(KelasReguler $kelasReguler): Response
    {
        $tahunAjaranAktif = TahunAjaran::aktif();
        $pengaturan = PengaturanCetak::instance();

        $mappingList = MappingPembelajaran::where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->where('tingkat', $kelasReguler->tingkat)
            ->whereNotNull('nomor_urut')
            ->orderBy('nomor_urut')
            ->with('mataPelajaran')
            ->get();

        $pembelajaranMap = Pembelajaran::where('kelas_type', 'reguler')
            ->where('kelas_id', $kelasReguler->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->get()
            ->keyBy('mata_pelajaran_id');

        $siswaList = AnggotaKelas::where('kelas_type', 'reguler')
            ->where('kelas_id', $kelasReguler->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->with('siswa')
            ->get()
            ->pluck('siswa')
            ->filter()
            ->sortBy('nama')
            ->values();

        $nilaiMatrix = [];

        foreach ($siswaList as $siswa) {
            $row = ['siswa' => $siswa, 'nilai' => []];

            foreach ($mappingList as $mapping) {
                $pembelajaran = $pembelajaranMap->get($mapping->mata_pelajaran_id);

                $nilai = $pembelajaran
                    ? Nilai::where('siswa_id', $siswa->id)->where('pembelajaran_id', $pembelajaran->id)->first()
                    : null;

                $row['nilai'][] = $nilai?->nilai_akhir;
            }

            $nilaiMatrix[] = $row;
        }

        $pdf = Pdf::loadView('cetak.leger', [
            'kelasReguler' => $kelasReguler,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'pengaturan' => $pengaturan,
            'mappingList' => $mappingList,
            'nilaiMatrix' => $nilaiMatrix,
        ])->setPaper('a4', 'landscape');

        return $pdf->download("leger_{$kelasReguler->nama_kelas}.pdf");
    }
}
