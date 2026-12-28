<?php

namespace App\Services\Cetak;

use App\Models\AnggotaKelas;
use App\Models\KelasReguler;
use App\Models\MappingPembelajaran;
use App\Models\Nilai;
use App\Models\Pembelajaran;
use App\Models\TahunAjaran;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LegerExcelService
{
    public function generate(KelasReguler $kelasReguler): StreamedResponse
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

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

        $namaFile = 'leger_' . str($kelasReguler->nama_kelas)->slug() . '.xlsx';

        return response()->streamDownload(function () use ($mappingList, $siswaList, $pembelajaranMap) {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $header = ['No', 'NIS', 'Nama'];
            foreach ($mappingList as $mapping) {
                $header[] = $mapping->mataPelajaran->nama_singkat ?? $mapping->mataPelajaran->nama;
            }
            $writer->addRow(Row::fromValues($header));

            foreach ($siswaList as $index => $siswa) {
                $row = [$index + 1, $siswa->nis, $siswa->nama];

                foreach ($mappingList as $mapping) {
                    $pembelajaran = $pembelajaranMap->get($mapping->mata_pelajaran_id);
                    $nilai = $pembelajaran
                        ? Nilai::where('siswa_id', $siswa->id)->where('pembelajaran_id', $pembelajaran->id)->first()
                        : null;
                    $row[] = $nilai?->nilai_akhir ?? '';
                }

                $writer->addRow(Row::fromValues($row));
            }

            $writer->close();
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
