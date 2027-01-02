<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\KelasPilihan;
use App\Models\KelasReguler;
use App\Models\Nilai;
use App\Models\NilaiTp;
use App\Models\JadwalPelajaran;
use App\Models\JurnalMengajar;
use App\Models\KoordinatorMapel;
use App\Models\MappingPembelajaran;
use App\Models\MataPelajaran;
use App\Models\PengaturanCetak;
use App\Models\Pembelajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\TujuanPembelajaran;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $ta = TahunAjaran::aktif();

        $kelas = KelasReguler::where('tahun_ajaran_id', $ta?->id)->count()
            + KelasPilihan::where('tahun_ajaran_id', $ta?->id)->count();

        // Jurnal hari ini: jam terjadwal hari ini vs jurnal yang sudah terisi.
        $jadwalHariIni = $ta
            ? JadwalPelajaran::where('tahun_ajaran_id', $ta->id)->where('semester', $ta->semester_aktif)->where('hari', today()->dayOfWeekIso)->count()
            : 0;
        $jurnalHariIni = $ta ? JurnalMengajar::where('tahun_ajaran_id', $ta->id)->whereDate('tanggal', today())->count() : 0;

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'total_guru' => User::role('guru')->count(),
                'total_siswa' => Siswa::where('status', 'aktif')->count(),
                'total_kelas' => $kelas,
                'jadwal_hari_ini' => $jadwalHariIni,
                'jurnal_hari_ini' => $jurnalHariIni,
            ],
            'tahunAjaranAktif' => $ta,
            'peringatanSemester' => $this->peringatanSemester($ta),
            'akses' => [
                'utama' => auth()->user()->hasRole('admin'),
                'kurikulum' => auth()->user()->hasRole('admin_kurikulum'),
                'kesiswaan' => auth()->user()->hasRole('admin_kesiswaan'),
            ],
            'langkah' => $this->langkahAwalSemester($ta),
            'namaPengguna' => auth()->user()->nama,
            'hariIni' => today()->locale('id')->translatedFormat('l, d F Y'),
        ]);
    }

    /** Peringatan bila hari ini di luar rentang tanggal semester aktif. Tidak mengubah semester aktif. */
    private function peringatanSemester(?TahunAjaran $ta): ?array
    {
        if (! $ta) {
            return null;
        }

        [$mulai, $selesai] = $ta->rentangSemester();
        $nama = ucfirst((string) $ta->semester_aktif);

        if (! $mulai || ! $selesai) {
            return ['jenis' => 'info', 'teks' => "Tanggal semester {$nama} belum diisi (Tahun Ajaran > Edit)."];
        }

        $f = fn ($d) => $d->locale('id')->translatedFormat('j F Y');

        if (today()->lt($mulai)) {
            return ['jenis' => 'info', 'teks' => "Semester {$nama} baru dimulai {$f($mulai)}."];
        }

        if (today()->gt($selesai)) {
            return ['jenis' => 'peringatan', 'teks' => "Semester {$nama} sudah berakhir pada {$f($selesai)}. Periksa apakah semester aktif perlu diganti."];
        }

        return null;
    }

    /**
     * Checklist urutan kerja admin di awal semester beserta status tiap langkah.
     *
     * @return array<int, array<string, mixed>>
     */
    private function langkahAwalSemester(?TahunAjaran $ta): array
    {
        $id = $ta?->id;
        $sem = $ta?->semester_aktif;

        $guruTotal = Guru::count();
        $guruTanpaKode = Guru::whereNull('kode')->orWhere('kode', '')->count();
        $mapel = MataPelajaran::count();
        $siswa = Siswa::where('status', 'aktif')->count();
        $siswaTanpaAkun = Siswa::where('status', 'aktif')->whereNull('user_id')->count();
        $reguler = KelasReguler::where('tahun_ajaran_id', $id)->count();
        $regulerTanpaWali = KelasReguler::where('tahun_ajaran_id', $id)->whereNull('wali_kelas_id')->count();
        $pilihan = KelasPilihan::where('tahun_ajaran_id', $id)->count();
        $anggota = AnggotaKelas::where('tahun_ajaran_id', $id)->count();
        $pembelajaran = Pembelajaran::where('tahun_ajaran_id', $id)->where('semester', $sem)->count();
        $jadwal = JadwalPelajaran::where('tahun_ajaran_id', $id)->where('semester', $sem)->count();
        $koordinator = KoordinatorMapel::where('tahun_ajaran_id', $id)->count();
        $mapping = MappingPembelajaran::where('tahun_ajaran_id', $id)->count();
        $kop = PengaturanCetak::instance();
        $kopLengkap = filled($kop->nama_sekolah) && filled($kop->nama_penandatangan) && filled($kop->nip_kepala_sekolah);

        $langkah = fn (string $judul, string $deskripsi, string $route, bool $selesai, string $info, bool $opsional = false) => [
            'judul' => $judul,
            'deskripsi' => $deskripsi,
            'route' => $route,
            'status' => $selesai ? 'selesai' : ($opsional ? 'opsional' : 'perlu'),
            'info' => $info,
        ];

        $daftar = [
            $langkah('Tahun ajaran dan semester aktif', 'Buat tahun ajaran baru, aktifkan, lalu pilih semester berjalan.', 'admin.tahun-ajaran.index', (bool) $ta, $ta ? "{$ta->nama} - semester {$ta->semester_aktif}" : 'Belum ada tahun ajaran aktif'),
            $langkah('Data pengguna dan guru', 'Impor pengguna (guru, tatib, BK, piket, kepala sekolah) beserta kode guru.', 'admin.pengguna.index', $guruTotal > 0 && $guruTanpaKode === 0, $guruTotal ? "{$guruTotal} guru, {$guruTanpaKode} belum punya kode" : 'Belum ada guru'),
            $langkah('Mata pelajaran', 'Impor daftar mata pelajaran dan singkatannya.', 'admin.mata-pelajaran.index', $mapel > 0, "{$mapel} mata pelajaran"),
            $langkah('Data siswa dan akun', 'Impor siswa beserta password siswa dan orang tua. Akun langsung terbentuk.', 'admin.siswa.index', $siswa > 0 && $siswaTanpaAkun === 0, $siswa ? "{$siswa} siswa aktif, {$siswaTanpaAkun} belum punya akun" : 'Belum ada siswa'),
            $langkah('Kelas reguler dan anggota', 'Impor kelas reguler, wali kelas, dan anggota kelas.', 'admin.kelas-reguler.index', $reguler > 0 && $regulerTanpaWali === 0 && $anggota > 0, "{$reguler} kelas, {$regulerTanpaWali} belum ada wali, {$anggota} anggota"),
            $langkah('Kelas pilihan (peminatan)', 'Impor kelas pilihan dan anggotanya bila ada.', 'admin.kelas-pilihan.index', $pilihan > 0, "{$pilihan} kelas pilihan", true),
            $langkah('Pembelajaran (guru pengampu)', 'Hubungkan guru, mata pelajaran, dan kelas.', 'admin.pembelajaran.index', $pembelajaran > 0, "{$pembelajaran} pembelajaran semester ini"),
            $langkah('Jadwal pelajaran', 'Impor jadwal; jadwal lama otomatis diganti.', 'admin.jadwal.index', $jadwal > 0, "{$jadwal} jam terjadwal semester ini"),
            $langkah('Koordinator mapel', 'Tunjuk koordinator yang menulis Materi dan Tujuan Pembelajaran.', 'admin.guru.index', $koordinator > 0, "{$koordinator} koordinator"),
            $langkah('Mapping pembelajaran rapor', 'Atur kelompok dan urutan mapel pada rapor tiap tingkat.', 'admin.mapping-pembelajaran.index', $mapping > 0, "{$mapping} mapel dipetakan"),
            $langkah('Kop surat dan tanda tangan', 'Cek kop, logo, nama dan NIP kepala sekolah untuk semua cetakan.', 'admin.kop-surat.edit', $kopLengkap, $kopLengkap ? 'Sudah diisi' : 'Belum lengkap'),
        ];

        return $daftar;
    }

    public function guru(Guru $guru): Response
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        $pembelajarans = Pembelajaran::with(['mataPelajaran', 'kelas'])
            ->where('guru_id', $guru->id)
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
                    'id' => $p->id,
                    'mata_pelajaran' => $p->mataPelajaran->nama,
                    'kelas_nama' => $p->kelas?->nama_kelas ?? '(kelas dihapus)',
                    'kelas_type' => $p->kelas_type,
                    'total_siswa' => $totalSiswa,
                    'siswa_lengkap' => $siswaLengkap,
                    'progress' => $totalSiswa > 0 ? (int) round($siswaLengkap / $totalSiswa * 100) : 0,
                ];
            });

        return Inertia::render('Admin/Dashboard/GuruPembelajaran', [
            'guru' => ['id' => $guru->id, 'nama' => $guru->user->nama],
            'pembelajarans' => $pembelajarans,
        ]);
    }

    public function guruPembelajaran(Guru $guru, Pembelajaran $pembelajaran): Response
    {
        abort_unless($pembelajaran->guru_id === $guru->id, 404);

        $pembelajaran->load(['mataPelajaran', 'kelas']);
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

        return Inertia::render('Admin/Dashboard/NilaiReadonly', [
            'guru' => ['id' => $guru->id, 'nama' => $guru->user->nama],
            'pembelajaran' => [
                'mata_pelajaran' => $pembelajaran->mataPelajaran->nama,
                'kelas_nama' => $pembelajaran->kelas->nama_kelas,
            ],
            'tujuanPembelajarans' => $tujuanPembelajarans,
            'siswaList' => $siswaData,
        ]);
    }

    public function exportProgress(): StreamedResponse
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        $gurus = Guru::with('user')->get()
            ->map(fn (Guru $g) => $this->ringkasanGuru($g, $tahunAjaranAktif))
            ->sortBy('nama')
            ->values();

        return response()->streamDownload(function () use ($gurus) {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues(['Nama Guru', 'Jumlah Pembelajaran', 'Progress (%)']));

            foreach ($gurus as $g) {
                $writer->addRow(Row::fromValues([$g['nama'], $g['jumlah_pembelajaran'], $g['progress']]));
            }

            $writer->close();
        }, 'progress_pengisian_nilai_guru.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function ringkasanGuru(Guru $guru, ?TahunAjaran $tahunAjaranAktif): array
    {
        $pembelajarans = Pembelajaran::where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->where('semester', $tahunAjaranAktif?->semester_aktif)
            ->get();

        $totalSiswaGuru = 0;
        $lengkapGuru = 0;

        foreach ($pembelajarans as $p) {
            $totalSiswaGuru += AnggotaKelas::where('kelas_type', $p->kelas_type)
                ->where('kelas_id', $p->kelas_id)
                ->where('tahun_ajaran_id', $p->tahun_ajaran_id)
                ->count();

            $lengkapGuru += Nilai::where('pembelajaran_id', $p->id)
                ->where('status', 'lengkap')
                ->count();
        }

        return [
            'id' => $guru->id,
            'nama' => $guru->user->nama,
            'jumlah_pembelajaran' => $pembelajarans->count(),
            'progress' => $totalSiswaGuru > 0 ? (int) round($lengkapGuru / $totalSiswaGuru * 100) : 0,
        ];
    }
}
