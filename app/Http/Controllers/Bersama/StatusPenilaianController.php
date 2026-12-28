<?php

namespace App\Http\Controllers\Bersama;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKelas;
use App\Models\KelasPilihan;
use App\Models\KelasReguler;
use App\Models\Nilai;
use App\Models\NilaiTp;
use App\Models\Pembelajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\TujuanPembelajaran;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatusPenilaianController extends Controller
{
    public function index(Request $request): Response
    {
        $tahunAjaranAktif = TahunAjaran::aktif();
        $kelasFilter = $request->query('kelas');

        $query = Pembelajaran::with(['mataPelajaran', 'guru.user', 'kelas'])
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->where('semester', $tahunAjaranAktif?->semester_aktif);

        if ($kelasFilter && str_contains($kelasFilter, ':')) {
            [$type, $id] = explode(':', $kelasFilter);
            $query->where('kelas_type', $type)->where('kelas_id', $id);
        }

        $rows = $query->get()->map(function (Pembelajaran $p) {
            $totalSiswa = AnggotaKelas::where('kelas_type', $p->kelas_type)
                ->where('kelas_id', $p->kelas_id)
                ->where('tahun_ajaran_id', $p->tahun_ajaran_id)
                ->count();

            $siswaLengkap = Nilai::where('pembelajaran_id', $p->id)
                ->where('status', 'lengkap')
                ->count();

            return [
                'id' => $p->id,
                'guru_id' => $p->guru_id,
                'mata_pelajaran' => $p->mataPelajaran->nama,
                'kelas_nama' => $p->kelas?->nama_kelas ?? '(kelas dihapus)',
                'kelas_type' => $p->kelas_type,
                'guru_nama' => $p->guru->user->nama,
                'total_siswa' => $totalSiswa,
                'siswa_lengkap' => $siswaLengkap,
                'progress' => $totalSiswa > 0 ? (int) round($siswaLengkap / $totalSiswa * 100) : 0,
            ];
        })->sort(fn ($a, $b) => strnatcasecmp($a['mata_pelajaran'], $b['mata_pelajaran']) ?: strnatcasecmp($a['kelas_nama'], $b['kelas_nama']))->values();

        $tahunAjaranAktifId = $tahunAjaranAktif?->id;

        $kelasReguler = KelasReguler::where('tahun_ajaran_id', $tahunAjaranAktifId)->get()->map(fn (KelasReguler $k) => [
            'type' => 'reguler',
            'id' => $k->id,
            'label' => "{$k->nama_kelas} (Reguler)",
        ]);

        $kelasPilihan = KelasPilihan::where('tahun_ajaran_id', $tahunAjaranAktifId)->get()->map(fn (KelasPilihan $k) => [
            'type' => 'pilihan',
            'id' => $k->id,
            'label' => "{$k->nama_kelas} (Pilihan)",
        ]);

        // Ringkasan per guru dari baris yang sama (ikut filter kelas).
        $gurus = $rows->groupBy('guru_id')->map(function ($items) {
            $total = (int) $items->sum('total_siswa');
            $lengkap = (int) $items->sum('siswa_lengkap');

            return [
                'id' => $items->first()['guru_id'],
                'nama' => $items->first()['guru_nama'],
                'jumlah_pembelajaran' => $items->count(),
                'progress' => $total > 0 ? (int) round($lengkap / $total * 100) : 0,
            ];
        })->sortBy('nama')->values();

        $stats = [
            'total_mapel' => $rows->count(),
            'selesai' => $rows->where('progress', '>=', 100)->count(),
            'proses' => $rows->where('progress', '>', 0)->where('progress', '<', 100)->count(),
            'belum_mulai' => $rows->where('progress', 0)->count(),
            'rata_rata' => $gurus->count() ? (int) round($gurus->avg('progress')) : 0,
        ];

        return Inertia::render('Bersama/StatusPenilaian', [
            'stats' => $stats,
            'gurus' => $gurus,
            'adalahAdmin' => auth()->user()->hasRole('admin'),
            'rows' => $rows,
            'kelasList' => $kelasReguler->concat($kelasPilihan)->values(),
            'kelasFilter' => $kelasFilter,
            'tahunAjaranAktif' => $tahunAjaranAktif,
        ]);
    }

    public function detail(Pembelajaran $pembelajaran): Response
    {
        $pembelajaran->load(['mataPelajaran', 'kelas', 'guru.user']);
        $tingkat = $pembelajaran->kelas->tingkat;

        $tujuanPembelajarans = TujuanPembelajaran::where('mata_pelajaran_id', $pembelajaran->mata_pelajaran_id)
            ->where('tahun_ajaran_id', $pembelajaran->tahun_ajaran_id)
            ->where('tingkat', $tingkat)
            ->where('semester', $pembelajaran->semester)
            ->where('kelas_type', $pembelajaran->kelas_type)
            ->orderBy('urutan')
            ->get();

        $siswaList = AnggotaKelas::where('kelas_type', $pembelajaran->kelas_type)
            ->where('kelas_id', $pembelajaran->kelas_id)
            ->where('tahun_ajaran_id', $pembelajaran->tahun_ajaran_id)
            ->with('siswa')
            ->get()
            ->pluck('siswa')
            ->filter()
            ->sortBy('nama')
            ->values();

        $nilaiExisting = Nilai::where('pembelajaran_id', $pembelajaran->id)->get()->keyBy('siswa_id');
        $nilaiTpExisting = NilaiTp::where('pembelajaran_id', $pembelajaran->id)->get()->groupBy('siswa_id');

        $siswaData = $siswaList->map(function (Siswa $s) use ($nilaiExisting, $nilaiTpExisting) {
            $nilai = $nilaiExisting->get($s->id);
            $nilaiTpList = $nilaiTpExisting->get($s->id, collect())->keyBy('tujuan_pembelajaran_id');

            return [
                'nama' => $s->nama,
                'nis' => $s->nis,
                'nilai_tp' => $nilaiTpList->map(fn ($nt) => $nt->nilai),
                'nilai_ujian_akhir' => $nilai?->nilai_ujian_akhir,
                'nilai_akhir' => $nilai?->nilai_akhir,
                'status' => $nilai?->status ?? 'draft',
            ];
        });

        return Inertia::render('Bersama/StatusPenilaianDetail', [
            'pembelajaran' => [
                'mata_pelajaran' => $pembelajaran->mataPelajaran->nama,
                'kelas_nama' => $pembelajaran->kelas->nama_kelas,
                'guru_nama' => $pembelajaran->guru->user->nama,
            ],
            'tujuanPembelajarans' => $tujuanPembelajarans,
            'siswaList' => $siswaData,
        ]);
    }
}
