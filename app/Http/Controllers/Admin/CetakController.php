<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KelasReguler;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\Cetak\LegerExcelService;
use App\Services\Cetak\LegerPdfService;
use App\Services\Cetak\RaporPdfService;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CetakController extends Controller
{
    /** Menu gabungan Cetak Rapor & Leger: satu daftar kelas dengan aksi leger dan rapor. */
    public function index(): Response
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        $kelasList = KelasReguler::where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->with('anggotaKelas.siswa')
            ->get()
            ->map(fn (KelasReguler $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'tingkat' => $k->tingkat,
                'siswa' => $k->anggotaKelas->filter(fn ($a) => $a->siswa)->map(fn ($a) => [
                    'id' => $a->siswa->id,
                    'nama' => $a->siswa->nama,
                    'nis' => $a->siswa->nis,
                ])->values(),
            ]);

        return Inertia::render('Admin/Cetak/Index', [
            'kelasList' => $kelasList,
            'tahunAjaranAktif' => $tahunAjaranAktif,
        ]);
    }

    public function legerDownload(KelasReguler $kelasReguler, LegerPdfService $service): HttpResponse
    {
        return $service->generate($kelasReguler);
    }

    public function legerDownloadExcel(KelasReguler $kelasReguler, LegerExcelService $service)
    {
        return $service->generate($kelasReguler);
    }

    public function raporDownload(KelasReguler $kelasReguler, Siswa $siswa, RaporPdfService $service): HttpResponse
    {
        return $service->generate($kelasReguler, $siswa);
    }

    public function raporDownloadSekelas(KelasReguler $kelasReguler, RaporPdfService $service): HttpResponse
    {
        return $service->generateSekelas($kelasReguler);
    }
}
