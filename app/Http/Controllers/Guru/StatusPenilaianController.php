<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKelas;
use App\Models\Nilai;
use App\Models\Pembelajaran;
use App\Models\TahunAjaran;
use Inertia\Inertia;
use Inertia\Response;

class StatusPenilaianController extends Controller
{
    public function index(): Response
    {
        $guru = auth()->user()->guru;
        $tahunAjaranAktif = TahunAjaran::aktif();

        $pembelajarans = Pembelajaran::with(['mataPelajaran', 'kelas'])
            ->where('guru_id', $guru?->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->where('semester', $tahunAjaranAktif?->semester_aktif)
            ->get()
            ->map(function (Pembelajaran $p) {
                $totalSiswa = AnggotaKelas::where('kelas_type', $p->kelas_type)
                    ->where('kelas_id', $p->kelas_id)
                    ->where('tahun_ajaran_id', $p->tahun_ajaran_id)
                    ->count();

                $siswaLengkap = Nilai::where('pembelajaran_id', $p->id)
                    ->where('status', 'lengkap')
                    ->count();

                return [
                    'mata_pelajaran' => $p->mataPelajaran->nama,
                    'kelas_nama' => $p->kelas?->nama_kelas ?? '(kelas dihapus)',
                    'kelas_type' => $p->kelas_type,
                    'total_siswa' => $totalSiswa,
                    'siswa_lengkap' => $siswaLengkap,
                    'progress' => $totalSiswa > 0 ? (int) round($siswaLengkap / $totalSiswa * 100) : 0,
                ];
            })
            ->sort(fn ($a, $b) => strnatcasecmp($a['mata_pelajaran'], $b['mata_pelajaran']) ?: strnatcasecmp($a['kelas_nama'], $b['kelas_nama']))
            ->values();

        return Inertia::render('Guru/StatusPenilaian/Index', [
            'pembelajarans' => $pembelajarans,
        ]);
    }
}
