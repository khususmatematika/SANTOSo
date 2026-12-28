<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKelas;
use App\Models\Nilai;
use App\Models\Pembelajaran;
use App\Models\TahunAjaran;
use App\Models\TujuanPembelajaran;
use App\Services\Jurnal\JurnalGuruService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly JurnalGuruService $jurnalService)
    {
    }

    public function index(): Response
    {
        $guru = auth()->user()->guru;
        $tahunAjaranAktif = TahunAjaran::aktif();

        $pembelajarans = Pembelajaran::with(['mataPelajaran', 'kelas'])
            ->where('guru_id', $guru?->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->where('semester', $tahunAjaranAktif?->semester_aktif)
            ->get()
            ->map(function (Pembelajaran $p) use ($tahunAjaranAktif) {
                $totalSiswa = AnggotaKelas::where('kelas_type', $p->kelas_type)
                    ->where('kelas_id', $p->kelas_id)
                    ->where('tahun_ajaran_id', $p->tahun_ajaran_id)
                    ->count();

                $siswaLengkap = Nilai::where('pembelajaran_id', $p->id)
                    ->where('status', 'lengkap')
                    ->count();

                $jumlahTp = TujuanPembelajaran::where('mata_pelajaran_id', $p->mata_pelajaran_id)
                    ->where('tahun_ajaran_id', $p->tahun_ajaran_id)
                    ->where('tingkat', $p->kelas?->tingkat)
                    ->where('semester', $p->semester)
                    ->where('kelas_type', $p->kelas_type)
                    ->count();

                return [
                    'id' => $p->id,
                    'mata_pelajaran' => $p->mataPelajaran->nama,
                    'kelas_nama' => $p->kelas?->nama_kelas ?? '(kelas dihapus)',
                    'kelas_type' => $p->kelas_type,
                    'total_siswa' => $totalSiswa,
                    'jumlah_tp' => $jumlahTp,
                    'progress' => $totalSiswa > 0 ? (int) round($siswaLengkap / $totalSiswa * 100) : 0,
                ];
            })
            ->sortBy('mata_pelajaran')
            ->values();

        $stats = [
            'total_kelas' => $pembelajarans->count(),
            'total_mapel' => $pembelajarans->pluck('mata_pelajaran')->unique()->count(),
            'total_siswa' => $pembelajarans->sum('total_siswa'),
            'rata_rata_progress' => $pembelajarans->count() > 0 ? (int) round($pembelajarans->avg('progress')) : 0,
        ];

        $jadwalGuru = $this->jurnalService->jadwalGuru($guru, $tahunAjaranAktif);
        $jadwalHariIni = $this->jurnalService->jadwalTanggal($jadwalGuru, today());
        $rekapBulan = $this->jurnalService->rekap($guru, $tahunAjaranAktif, today()->format('Y-m'));
        $belumTerisi = $this->jurnalService->belumTerisi($jadwalGuru, $tahunAjaranAktif);

        return Inertia::render('Guru/Dashboard', [
            'labelHariIni' => today()->locale('id')->translatedFormat('l, d F Y'),
            'jadwalHariIni' => $jadwalHariIni,
            'rekapJurnal' => [
                'bulan_label' => today()->locale('id')->translatedFormat('F Y'),
                'total' => $rekapBulan->count(),
                'hadir' => $rekapBulan->sum('hadir'),
                'tidak_masuk' => $rekapBulan->sum('tidak_masuk'),
                'dispen' => $rekapBulan->sum('dispen'),
                'belum_terisi' => $belumTerisi->count(),
                'terbaru' => $rekapBulan->take(5)->values(),
            ],
            'stats' => $stats,
            'pembelajarans' => $pembelajarans,
            'tahunAjaranAktif' => $tahunAjaranAktif,
        ]);
    }
}
