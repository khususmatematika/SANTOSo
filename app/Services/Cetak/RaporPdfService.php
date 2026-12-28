<?php

namespace App\Services\Cetak;

use App\Models\AnggotaKelas;
use App\Models\KelasReguler;
use App\Models\MappingPembelajaran;
use App\Models\Nilai;
use App\Models\NilaiTp;
use App\Models\PengaturanCetak;
use App\Models\Pembelajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\TujuanPembelajaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\Response;

class RaporPdfService
{
    public function generate(KelasReguler $kelasReguler, Siswa $siswa): Response
    {
        $tahunAjaranAktif = TahunAjaran::aktif();
        $pengaturan = PengaturanCetak::instance();
        $kelasReguler->loadMissing('waliKelas.user');

        $mappingList = $this->ambilMapping($tahunAjaranAktif?->id, $kelasReguler->tingkat);
        $pembelajaranMap = $this->ambilPembelajaranMap($kelasReguler, $tahunAjaranAktif?->id);
        $tpMap = $this->ambilTpMap($tahunAjaranAktif?->id, $kelasReguler->tingkat, $tahunAjaranAktif?->semester_aktif);
        $nilaiList = $this->susunNilaiSiswa($siswa, $mappingList, $pembelajaranMap, $tpMap);

        $pdf = Pdf::loadView('cetak.rapor', [
            'kelasReguler' => $kelasReguler,
            'siswa' => $siswa,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'pengaturan' => $pengaturan,
            'nilaiList' => $nilaiList,
            'tanggalRapor' => $this->formatTanggalIndonesia($pengaturan->tanggal_rapor),
        ])->setPaper('a4', 'portrait');

        return $pdf->download("rapor_{$siswa->nama}.pdf");
    }

    public function generateSekelas(KelasReguler $kelasReguler): Response
    {
        $tahunAjaranAktif = TahunAjaran::aktif();
        $pengaturan = PengaturanCetak::instance();
        $kelasReguler->loadMissing('waliKelas.user');

        $mappingList = $this->ambilMapping($tahunAjaranAktif?->id, $kelasReguler->tingkat);
        $pembelajaranMap = $this->ambilPembelajaranMap($kelasReguler, $tahunAjaranAktif?->id);
        $tpMap = $this->ambilTpMap($tahunAjaranAktif?->id, $kelasReguler->tingkat, $tahunAjaranAktif?->semester_aktif);

        $siswaList = AnggotaKelas::where('kelas_type', 'reguler')
            ->where('kelas_id', $kelasReguler->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->with('siswa')
            ->get()
            ->pluck('siswa')
            ->filter()
            ->sortBy('nama')
            ->values();

        $rapors = $siswaList->map(fn (Siswa $siswa) => [
            'siswa' => $siswa,
            'nilaiList' => $this->susunNilaiSiswa($siswa, $mappingList, $pembelajaranMap, $tpMap),
        ]);

        $pdf = Pdf::loadView('cetak.rapor-sekelas', [
            'kelasReguler' => $kelasReguler,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'pengaturan' => $pengaturan,
            'rapors' => $rapors,
            'tanggalRapor' => $this->formatTanggalIndonesia($pengaturan->tanggal_rapor),
        ])->setPaper('a4', 'portrait');

        return $pdf->download("rapor_{$kelasReguler->nama_kelas}.pdf");
    }

    private function ambilMapping(?int $tahunAjaranId, string $tingkat)
    {
        return MappingPembelajaran::where('tahun_ajaran_id', $tahunAjaranId)
            ->where('tingkat', $tingkat)
            ->whereNotNull('nomor_urut')
            ->orderBy('nomor_urut')
            ->with('mataPelajaran')
            ->get();
    }

    private function ambilPembelajaranMap(KelasReguler $kelasReguler, ?int $tahunAjaranId)
    {
        return Pembelajaran::where('kelas_type', 'reguler')
            ->where('kelas_id', $kelasReguler->id)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->get()
            ->keyBy('mata_pelajaran_id');
    }

    /**
     * Kelompokkan Tujuan Pembelajaran per mata pelajaran, khusus kelas reguler.
     */
    private function ambilTpMap(?int $tahunAjaranId, string $tingkat, ?string $semester)
    {
        return TujuanPembelajaran::where('tahun_ajaran_id', $tahunAjaranId)
            ->where('tingkat', $tingkat)
            ->where('semester', $semester)
            ->where('kelas_type', 'reguler')
            ->orderBy('urutan')
            ->get()
            ->groupBy('mata_pelajaran_id');
    }

    private function susunNilaiSiswa(Siswa $siswa, $mappingList, $pembelajaranMap, $tpMap): array
    {
        $nilaiList = [];

        foreach ($mappingList as $mapping) {
            $pembelajaran = $pembelajaranMap->get($mapping->mata_pelajaran_id);

            $nilai = $pembelajaran
                ? Nilai::where('siswa_id', $siswa->id)->where('pembelajaran_id', $pembelajaran->id)->first()
                : null;

            $tpListMapel = $tpMap->get($mapping->mata_pelajaran_id, collect());

            $tpDenganNilai = $tpListMapel->map(function (TujuanPembelajaran $tp) use ($siswa, $pembelajaran) {
                $nilaiTp = $pembelajaran
                    ? NilaiTp::where('siswa_id', $siswa->id)
                        ->where('pembelajaran_id', $pembelajaran->id)
                        ->where('tujuan_pembelajaran_id', $tp->id)
                        ->value('nilai')
                    : null;

                return [
                    'deskripsi' => $tp->deskripsi,
                    'nilai' => $nilaiTp,
                ];
            })->values()->all();

            $nilaiList[] = [
                'mapel' => $mapping->mataPelajaran->nama,
                'nilai_akhir' => $nilai?->nilai_akhir,
                'deskripsi' => $nilai?->deskripsi_capaian,
                'tp_list' => $tpDenganNilai,
            ];
        }

        return $nilaiList;
    }

    private function formatTanggalIndonesia($tanggal): string
    {
        if (! $tanggal) {
            return '..........................';
        }

        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $date = Carbon::parse($tanggal);

        return $date->day . ' ' . $bulan[(int) $date->month] . ' ' . $date->year;
    }
}
