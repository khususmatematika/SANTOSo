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

        $hariNama = config('santoso.hari');
        $menunggu = \App\Models\PermintaanPerubahanJadwal::where('guru_id', $guru?->id)->where('status', 'menunggu')->pluck('id', 'jadwal_pelajaran_id');

        $jadwalMingguan = $jadwalGuru->map(fn ($j) => [
            'id' => $j->id,
            'hari' => $j->hari,
            'hari_nama' => $hariNama[$j->hari] ?? '?',
            'jam_mulai' => substr($j->jam_mulai, 0, 5),
            'jam_selesai' => substr($j->jam_selesai, 0, 5),
            'ruang' => $j->ruang,
            'kelas' => $j->pembelajaran?->kelas?->nama_kelas ?? '-',
            'mata_pelajaran' => $j->pembelajaran?->mataPelajaran?->nama ?? '-',
            'menunggu' => $menunggu->has($j->id),
        ])->values();

        $permintaanJadwal = \App\Models\PermintaanPerubahanJadwal::with('jadwal.pembelajaran.mataPelajaran', 'jadwal.pembelajaran.kelas')
            ->where('guru_id', $guru?->id)
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'mapel' => ($p->jadwal?->pembelajaran?->mataPelajaran?->nama ?? '-').' '.($p->jadwal?->pembelajaran?->kelas?->nama_kelas ?? ''),
                'lama' => ($hariNama[$p->hari_lama] ?? '?').' '.substr($p->jam_mulai_lama, 0, 5).'-'.substr($p->jam_selesai_lama, 0, 5),
                'baru' => ($hariNama[$p->hari_baru] ?? '?').' '.substr($p->jam_mulai_baru, 0, 5).'-'.substr($p->jam_selesai_baru, 0, 5),
                'alasan' => $p->alasan,
                'status' => $p->status,
                'catatan_admin' => $p->catatan_admin,
            ]);

        return Inertia::render('Guru/Dashboard', [
            'jadwalMingguan' => $jadwalMingguan,
            'permintaanJadwal' => $permintaanJadwal,
            'hariList' => $hariNama,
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
