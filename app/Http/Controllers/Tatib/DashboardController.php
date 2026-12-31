<?php

namespace App\Http\Controllers\Tatib;

use App\Http\Controllers\Controller;
use App\Models\PanggilanSiswa;
use App\Models\PelanggaranSiswa;
use App\Models\PresensiSiswa;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use App\Services\Kesiswaan\RekapPoinService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(RekapPoinService $rekap, KelasService $kelasService): Response
    {
        $ta = TahunAjaran::aktif();
        $taId = $ta?->id;

        $belumDiverifikasi = PresensiSiswa::where('tahun_ajaran_id', $taId)
            ->where('status_awal', 'tidak_masuk')
            ->where('status', 'tidak_masuk')
            ->count();

        $pelanggaranHariIni = PelanggaranSiswa::where('tahun_ajaran_id', $taId)
            ->whereDate('tanggal', today())
            ->count();

        $poinMenunggu = PelanggaranSiswa::where('tahun_ajaran_id', $taId)->where('status_poin', PelanggaranSiswa::POIN_MENUNGGU)->count();

        $panggilanAktif = PanggilanSiswa::where('tahun_ajaran_id', $taId)->where('status', 'dipanggil')->count();

        $melampaui = $taId ? $rekap->siswaMelampauiSp($taId) : collect();
        $peta = $taId ? $kelasService->petaKelasReguler($melampaui->pluck('siswa.id')->all(), $taId) : [];

        return Inertia::render('Tatib/Dashboard', [
            'stats' => [
                'belum_diverifikasi' => $belumDiverifikasi,
                'pelanggaran_hari_ini' => $pelanggaranHariIni,
                'panggilan_aktif' => $panggilanAktif,
                'poin_menunggu' => $poinMenunggu,
                'siswa_sp' => $melampaui->count(),
            ],
            'siswaSp' => $melampaui->take(8)->map(fn ($r) => [
                'id' => $r['siswa']->id,
                'nama' => $r['siswa']->nama,
                'kelas' => $peta[$r['siswa']->id] ?? '-',
                'total' => $r['total'],
                'sp' => $r['sp']->nama,
            ])->values(),
        ]);
    }
}
