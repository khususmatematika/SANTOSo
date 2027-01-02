<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKelas;
use App\Models\Nilai;
use App\Models\PanggilanSiswa;
use App\Models\PresensiSiswa;
use App\Models\PrestasiSiswa;
use App\Services\Kesiswaan\PrestasiService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\TugasPengganti;
use App\Models\ModulAjar;
use App\Models\Pembelajaran;
use App\Services\Akademik\KelasService;
use App\Services\Kesiswaan\RekapSiswaService;
use App\Support\NomorWhatsapp;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Portal Siswa & Orang Tua (read-only).
 * Siswa hanya melihat dirinya; orang tua hanya melihat anak yang ditautkan pada akunnya.
 */
class PortalController extends Controller
{
    public function __construct(private readonly KelasService $kelasService)
    {
    }

    public function dashboard(Request $request): Response
    {
        [$anak, $siswa] = $this->resolveSiswa($request);
        $ta = TahunAjaran::aktif();

        if (! $siswa || ! $ta) {
            return Inertia::render('Portal/Dashboard', $this->kosong($anak, $siswa, $ta));
        }

        $kelas = $this->kelasService->kelasRegulerSiswa($siswa->id, $ta->id);

        $rekap = $this->rekapKehadiran($siswa->id, $ta->id, $ta->semester_aktif);

        $nilai = Nilai::where('siswa_id', $siswa->id)
            ->where('tahun_ajaran_id', $ta->id)
            ->where('semester', $ta->semester_aktif)
            ->where('status', 'lengkap')
            ->whereNotNull('nilai_akhir');

        $panggilan = PanggilanSiswa::with('pemanggil')
            ->where('siswa_id', $siswa->id)
            ->where('status', 'dipanggil')
            ->orderBy('dipanggil_at')
            ->get()
            ->map(fn (PanggilanSiswa $p) => [
                'id' => $p->id,
                'dari' => $p->dari === 'bk' ? 'Guru BK' : 'Tata Tertib (Kesiswaan)',
                'alasan' => $p->alasan,
                'waktu' => $p->dipanggil_at?->locale('id')->translatedFormat('l, d F Y H:i'),
            ]);

        return Inertia::render('Portal/Dashboard', [
            'anak' => $this->daftarAnak($anak),
            'siswa' => $this->infoSiswa($siswa, $kelas),
            'tahunAjaran' => $ta,
            'rekap' => $rekap,
            'rataNilai' => $nilai->count() ? round((float) $nilai->avg('nilai_akhir'), 1) : null,
            'jumlahMapelBernilai' => $nilai->count(),
            'panggilan' => $panggilan,
            'tugasBaru' => $this->daftarTugas($siswa, $ta, today())->take(5)->values(),
            'jadwal' => $this->jadwalSiswa($siswa, $ta),
            'hariList' => config('santoso.hari'),
        ]);
    }

    public function kehadiran(Request $request): Response
    {
        $request->validate(['bulan' => ['nullable', 'date_format:Y-m']]);

        [$anak, $siswa] = $this->resolveSiswa($request);
        $ta = TahunAjaran::aktif();

        $bulan = Carbon::createFromFormat('Y-m-d', ($request->query('bulan') ?: today()->format('Y-m')).'-01')->startOfDay();

        $rows = collect();

        if ($siswa && $ta) {
            $rows = PresensiSiswa::with(['jurnal.pembelajaran.mataPelajaran', 'jurnal.guru.user'])
                ->where('siswa_id', $siswa->id)
                ->where('tahun_ajaran_id', $ta->id)
                ->whereHas('jurnal', fn ($q) => $q->whereBetween('tanggal', [$bulan->copy()->startOfMonth()->toDateString(), $bulan->copy()->endOfMonth()->toDateString()]))
                ->get()
                ->sortByDesc(fn (PresensiSiswa $p) => $p->jurnal->tanggal->toDateString().$p->jurnal->jam_mulai)
                ->values()
                ->map(fn (PresensiSiswa $p) => [
                    'id' => $p->id,
                    'tanggal' => $p->jurnal->tanggal->locale('id')->translatedFormat('l, d M Y'),
                    'jam' => substr($p->jurnal->jam_mulai, 0, 5).' - '.substr($p->jurnal->jam_selesai, 0, 5),
                    'mata_pelajaran' => $p->jurnal->pembelajaran?->mataPelajaran?->nama ?? '-',
                    'guru' => $p->jurnal->guru?->user?->nama ?? '-',
                    'status' => $p->status,
                    'keterangan' => $p->status === 'hadir' ? null : ($p->catatan_tatib ?: $p->keterangan),
                ]);
        }

        $hitung = fn (string $s) => $rows->where('status', $s)->count();

        return Inertia::render('Portal/Kehadiran', [
            'anak' => $this->daftarAnak($anak),
            'siswa' => $siswa ? ['id' => $siswa->id, 'nama' => $siswa->nama, 'nis' => $siswa->nis] : null,
            'bulan' => $bulan->format('Y-m'),
            'labelBulan' => $bulan->locale('id')->translatedFormat('F Y'),
            'rows' => $rows,
            'ringkasan' => [
                'total' => $rows->count(),
                'hadir' => $hitung('hadir'),
                'dispen' => $hitung('dispen'),
                'sakit' => $hitung('sakit'),
                'izin' => $hitung('izin'),
                'alpa' => $hitung('alpa'),
                'tidak_masuk' => $hitung('tidak_masuk'),
            ],
            'semesterRekap' => ($siswa && $ta) ? $this->rekapKehadiran($siswa->id, $ta->id, $ta->semester_aktif) : null,
        ]);
    }

    public function pelanggaran(Request $request, RekapSiswaService $rekap): Response
    {
        [$anak, $siswa] = $this->resolveSiswa($request);
        $ta = TahunAjaran::aktif();

        return Inertia::render('Portal/Pelanggaran', [
            'anak' => $this->daftarAnak($anak),
            'siswa' => $siswa ? ['id' => $siswa->id, 'nama' => $siswa->nama, 'nis' => $siswa->nis] : null,
            'tahunAjaran' => $ta,
            'data' => ($siswa && $ta) ? $rekap->detailPelanggaran($siswa->id, $ta->id) : null,
            'bisaLapor' => $request->user()->hasRole('siswa'),
            'jenisList' => $request->user()->hasRole('siswa') ? \App\Models\JenisPelanggaran::where('aktif', true)->orderBy('kode')->get(['id', 'kode', 'nama', 'kategori'])->map(fn ($j) => ['id' => $j->id, 'label' => "[{$j->kode}] {$j->nama}"]) : [],
            'laporan' => ($siswa && $ta && $request->user()->hasRole('siswa')) ? \App\Models\LaporanPelanggaranSiswa::with('jenis')->where('siswa_id', $siswa->id)->where('tahun_ajaran_id', $ta->id)->orderByDesc('id')->limit(30)->get()->map(fn ($l) => [
                'id' => $l->id,
                'tanggal' => $l->tanggal->locale('id')->translatedFormat('d M Y'),
                'jenis' => $l->jenis?->nama,
                'uraian' => $l->uraian,
                'status' => $l->status,
                'catatan' => $l->catatan_tinjau,
            ]) : [],
        ]);
    }

    /** Buku Tata Tertib (hanya baca). Skor pelanggaran dan tahapan SP diambil dari aturan poin tatib. */
    public function aturan(Request $request): \Inertia\Response
    {
        return \Inertia\Inertia::render('Portal/BukuTatib', \App\Models\BukuTatibBab::isiBuku() + [
            'pelanggaran' => \App\Models\JenisPelanggaran::where('aktif', true)->whereNotNull('kelompok')
                ->orderBy('kelompok')->orderBy('no_urut')
                ->get(['kode', 'kelompok', 'no_urut', 'nama', 'kategori', 'poin', 'langsung_dikembalikan']),
            'tingkatSp' => \App\Models\TingkatSp::where('ambang_poin', '<', 1000000)->orderBy('ambang_poin')
                ->get(['nama', 'ambang_poin', 'batas_atas', 'pembina', 'tindakan']),
            'unduhUrl' => asset('dokumen/Buku-Tata-Tertib.pdf').'?v='.(@filemtime(public_path('dokumen/Buku-Tata-Tertib.pdf')) ?: 0),
        ]);
    }

    /** Siswa melaporkan sendiri pelanggarannya; tatib yang menerima atau menolak. */
    public function laporPelanggaran(Request $request): \Illuminate\Http\RedirectResponse
    {
        abort_unless($request->user()->hasRole('siswa'), 403);

        $siswa = Siswa::where('user_id', $request->user()->id)->firstOrFail();
        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $v = $request->validate([
            'jenis_pelanggaran_id' => ['nullable', 'integer', 'exists:jenis_pelanggaran,id'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.today()->subDays(30)->toDateString()],
            'uraian' => ['required', 'string', 'min:10', 'max:600'],
        ], [
            'uraian.required' => 'Ceritakan pelanggaran yang kamu lakukan.',
            'uraian.min' => 'Uraian terlalu singkat (minimal 10 huruf).',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'tanggal.after_or_equal' => 'Laporan maksimal 30 hari ke belakang.',
        ]);

        $laporan = \App\Models\LaporanPelanggaranSiswa::create($v + ['tahun_ajaran_id' => $ta->id, 'siswa_id' => $siswa->id]);

        try {
            foreach (\App\Models\User::role('tatib')->get() as $u) {
                \App\BankSoal\Support\Notify::to($u, 'Laporan pelanggaran dari siswa', $siswa->nama.' melaporkan pelanggarannya sendiri. Mohon ditinjau.', route('tatib.pelanggaran.index', ['tab' => 'laporan']), 'info');
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Laporan terkirim. Tatib akan meninjau dan memberi tahu kamu.');
    }

    public function laporanHapus(Request $request, \App\Models\LaporanPelanggaranSiswa $laporan): \Illuminate\Http\RedirectResponse
    {
        $siswa = Siswa::where('user_id', $request->user()->id)->firstOrFail();
        abort_unless($laporan->siswa_id === $siswa->id && $laporan->status === 'menunggu', 403);
        $laporan->delete();

        return back()->with('success', 'Laporan dibatalkan.');
    }

    public function prestasi(Request $request, PrestasiService $layanan): Response
    {
        [$anak, $siswa] = $this->resolveSiswa($request);
        $ta = TahunAjaran::aktif();

        $daftar = ($siswa && $ta)
            ? PrestasiSiswa::with('siswa')->where('siswa_id', $siswa->id)->where('tahun_ajaran_id', $ta->id)->latest()->get()->map->ringkas()
            : collect();

        return Inertia::render('Portal/Prestasi', [
            'anak' => $this->daftarAnak($anak),
            'siswa' => $siswa ? ['id' => $siswa->id, 'nama' => $siswa->nama] : null,
            'bolehInput' => $request->user()->hasRole('siswa'),
            'prestasi' => $daftar->values(),
            'matriksPoin' => $layanan->matriksPoin(),
            'opsi' => [
                'tingkat' => PrestasiSiswa::TINGKAT,
                'jenis' => PrestasiSiswa::JENIS,
                'bidang' => PrestasiSiswa::BIDANG,
            ],
            'tahunAjaran' => $ta,
        ]);
    }

    public function prestasiSimpan(Request $request, PrestasiService $layanan): \Illuminate\Http\RedirectResponse
    {
        abort_unless($request->user()->hasRole('siswa'), 403);

        $siswa = Siswa::where('user_id', $request->user()->id)->firstOrFail();
        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $v = $request->validate([
            'nama_prestasi' => ['required', 'string', 'max:200'],
            'bidang' => ['required', Rule::in(array_keys(PrestasiSiswa::BIDANG))],
            'tingkat' => ['required', Rule::in(array_keys(PrestasiSiswa::TINGKAT))],
            'jenis' => ['required', Rule::in(array_keys(PrestasiSiswa::JENIS))],
            'nama_tim' => ['nullable', 'required_if:jenis,beregu', 'string', 'max:150'],
            'peringkat' => ['required', 'string', 'max:100'],
            'penyelenggara' => ['nullable', 'string', 'max:200'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'gunakan_poin' => ['nullable', 'boolean'],
            'piagam' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
        ], [
            'nama_tim.required_if' => 'Nama tim wajib diisi untuk prestasi beregu.',
            'piagam.required' => 'Unggah foto atau PDF piagam.',
            'piagam.max' => 'Ukuran piagam maksimal 5 MB.',
            'piagam.mimes' => 'Piagam harus berformat JPG, PNG, atau PDF.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
        ]);

        $file = $request->file('piagam');

        PrestasiSiswa::create([
            'tahun_ajaran_id' => $ta->id,
            'semester' => $ta->semester_aktif,
            'siswa_id' => $siswa->id,
            'nama_prestasi' => $v['nama_prestasi'],
            'bidang' => $v['bidang'],
            'tingkat' => $v['tingkat'],
            'jenis' => $v['jenis'],
            'nama_tim' => $v['jenis'] === 'beregu' ? $v['nama_tim'] : null,
            'peringkat' => $v['peringkat'],
            'penyelenggara' => $v['penyelenggara'] ?? null,
            'tanggal' => $v['tanggal'],
            'piagam_path' => $file->store('piagam/'.$ta->id, 'local'),
            'piagam_nama' => $file->getClientOriginalName(),
            'gunakan_poin' => (bool) ($v['gunakan_poin'] ?? false),
            'poin_usulan' => $layanan->poinUsulan($v['tingkat'], $v['jenis']),
            'status' => 'menunggu_wali',
        ]);

        return back()->with('success', 'Prestasi dikirim. Menunggu verifikasi wali kelas.');
    }

    public function prestasiHapus(Request $request, PrestasiSiswa $prestasi): \Illuminate\Http\RedirectResponse
    {
        $siswa = Siswa::where('user_id', $request->user()->id)->firstOrFail();
        abort_unless($prestasi->siswa_id === $siswa->id, 403);
        abort_unless(in_array($prestasi->status, ['menunggu_wali', 'ditolak_wali'], true), 422, 'Prestasi yang sudah diverifikasi tidak dapat dihapus.');

        Storage::disk('local')->delete($prestasi->piagam_path);
        $prestasi->delete();

        return back()->with('success', 'Prestasi dihapus.');
    }

    /**
     * Modul ajar untuk siswa: semua modul dari semua guru pada tingkat (jenjang) dan jenis kelas (fase) yang sama
     * dengan kelas siswa, bukan hanya dari guru yang mengajar di kelasnya.
     * Fase: tingkat 10 = E, tingkat 11/12 reguler = F, tingkat 11/12 pilihan = F+.
     */
    public function modulAjar(Request $request): Response
    {
        [$anak, $siswa] = $this->resolveSiswa($request);
        $ta = TahunAjaran::aktif();
        $daftar = collect();
        $fase = collect();

        if ($siswa && $ta) {
            $anggota = AnggotaKelas::with('kelas')
                ->where('siswa_id', $siswa->id)
                ->where('tahun_ajaran_id', $ta->id)
                ->get();

            // Pasangan tingkat + jenis kelas milik siswa (siswa kelas pilihan juga terdaftar di kelas reguler).
            $pasangan = $anggota
                ->filter(fn (AnggotaKelas $a) => $a->kelas)
                ->map(fn (AnggotaKelas $a) => ['tingkat' => (string) $a->kelas->tingkat, 'tipe' => $a->kelas_type])
                ->unique(fn ($p) => $p['tingkat'].'|'.$p['tipe'])
                ->values();

            $fase = $pasangan->map(fn ($p) => 'Fase '.\App\Models\TujuanPembelajaran::hitungFase($p['tingkat'], $p['tipe']))->unique()->values();

            if ($pasangan->isNotEmpty()) {
                $daftar = ModulAjar::with(['materi.mataPelajaran', 'guru.user'])
                    ->where('tahun_ajaran_id', $ta->id)
                    ->whereHas('materi', function ($q) use ($pasangan) {
                        $q->where(function ($w) use ($pasangan) {
                            foreach ($pasangan as $p) {
                                $w->orWhere(fn ($x) => $x->where('tingkat', $p['tingkat'])->where('kelas_type', $p['tipe']));
                            }
                        });
                    })
                    ->get()
                    ->filter(fn (ModulAjar $m) => $m->materi)
                    ->sort(fn (ModulAjar $a, ModulAjar $b) => $a->materi->semester <=> $b->materi->semester ?: $a->materi->urutan <=> $b->materi->urutan)
                    ->groupBy(fn (ModulAjar $m) => $m->materi->mataPelajaran?->nama ?? '-')
                    ->sortKeys(SORT_NATURAL | SORT_FLAG_CASE)
                    ->map(fn ($items, $nama) => [
                        'mapel' => $nama,
                        'modul' => $items->map(fn (ModulAjar $m) => [
                            'id' => $m->id,
                            'urutan' => $m->materi->urutan,
                            'semester' => $m->materi->semester,
                            'aktif' => $m->materi->semester === $ta->semester_aktif,
                            'materi' => $m->materi->judul,
                            'guru' => $m->guru?->user?->nama ?? '-',
                            'catatan' => $m->catatan,
                            'file_nama' => $m->file_nama,
                            'ukuran' => ModulAjar::ukuranTeks((int) $m->file_ukuran),
                            'url' => $m->fileUrl(),
                            'diunggah' => $m->updated_at?->locale('id')->translatedFormat('d M Y'),
                        ])->values(),
                    ])
                    ->values();
            }
        }

        return Inertia::render('Portal/ModulAjar', [
            'anak' => $this->daftarAnak($anak),
            'siswa' => $siswa ? ['id' => $siswa->id, 'nama' => $siswa->nama, 'nis' => $siswa->nis] : null,
            'fase' => $fase,
            'daftar' => $daftar,
        ]);
    }

    /** Tugas dari guru yang berhalangan hadir, untuk kelas siswa (reguler dan pilihan). */
    public function tugas(Request $request): Response
    {
        [$anak, $siswa] = $this->resolveSiswa($request);
        $ta = TahunAjaran::aktif();

        return Inertia::render('Portal/Tugas', [
            'anak' => $this->daftarAnak($anak),
            'siswa' => $siswa ? ['id' => $siswa->id, 'nama' => $siswa->nama, 'nis' => $siswa->nis] : null,
            'tugas' => $siswa && $ta ? $this->daftarTugas($siswa, $ta, today()->subDays(14)) : collect(),
        ]);
    }

    /** Tugas pengganti untuk kelas siswa (reguler dan pilihan) sejak tanggal tertentu. */
    /** Jadwal pelajaran mingguan siswa: kelas reguler + kelas pilihan yang diikuti, semester aktif. */
    private function jadwalSiswa(Siswa $siswa, TahunAjaran $ta): \Illuminate\Support\Collection
    {
        $kelas = AnggotaKelas::where('siswa_id', $siswa->id)->where('tahun_ajaran_id', $ta->id)->get(['kelas_type', 'kelas_id']);

        if ($kelas->isEmpty()) {
            return collect();
        }

        return \App\Models\JadwalPelajaran::with(['pembelajaran.mataPelajaran', 'pembelajaran.guru.user', 'pembelajaran.kelas'])
            ->where('tahun_ajaran_id', $ta->id)
            ->where('semester', $ta->semester_aktif)
            ->whereHas('pembelajaran', function ($q) use ($kelas) {
                $q->where(function ($w) use ($kelas) {
                    foreach ($kelas as $k) {
                        $w->orWhere(fn ($x) => $x->where('kelas_type', $k->kelas_type)->where('kelas_id', $k->kelas_id));
                    }
                });
            })
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get()
            ->pipe(fn ($c) => \App\Services\Jadwal\AgamaJadwalService::untukSiswa($c, $siswa->agama))
            ->map(fn ($j) => [
                'id' => $j->id,
                'hari' => (int) $j->hari,
                'jam_mulai' => substr($j->jam_mulai, 0, 5),
                'jam_selesai' => substr($j->jam_selesai, 0, 5),
                'ruang' => $j->ruang,
                'mata_pelajaran' => $j->pembelajaran?->mataPelajaran?->nama ?? '-',
                'guru' => $j->pembelajaran?->guru?->user?->nama ?? '-',
                'pilihan' => $j->pembelajaran?->kelas_type === 'pilihan',
                'kelas' => $j->pembelajaran?->kelas?->nama_kelas,
            ])
            ->values();
    }

    private function daftarTugas(Siswa $siswa, TahunAjaran $ta, \Carbon\Carbon $sejak): \Illuminate\Support\Collection
    {
        $kelas = AnggotaKelas::where('siswa_id', $siswa->id)->where('tahun_ajaran_id', $ta->id)->get(['kelas_type', 'kelas_id']);

        if ($kelas->isEmpty()) {
            return collect();
        }

        return TugasPengganti::with(['pembelajaran.mataPelajaran', 'pembelajaran.kelas', 'guru.user', 'jadwal'])
            ->where('tahun_ajaran_id', $ta->id)
            ->whereDate('tanggal', '>=', $sejak->toDateString())
            ->whereHas('pembelajaran', function ($q) use ($kelas) {
                $q->where(function ($w) use ($kelas) {
                    foreach ($kelas as $k) {
                        $w->orWhere(fn ($x) => $x->where('kelas_type', $k->kelas_type)->where('kelas_id', $k->kelas_id));
                    }
                });
            })
            ->orderByDesc('tanggal')
            ->orderBy('jadwal_pelajaran_id')
            ->get()
            ->map(fn (TugasPengganti $t) => [
                'id' => $t->id,
                'tanggal' => $t->tanggal->toDateString(),
                'label_tanggal' => $t->tanggal->locale('id')->translatedFormat('l, d F Y'),
                'penanda' => $t->tanggal->isToday() ? 'hari_ini' : ($t->tanggal->isFuture() ? 'mendatang' : 'lalu'),
                'jam' => $t->jadwal ? substr($t->jadwal->jam_mulai, 0, 5).' - '.substr($t->jadwal->jam_selesai, 0, 5) : '-',
                'mata_pelajaran' => $t->pembelajaran?->mataPelajaran?->nama ?? '-',
                'kelas' => $t->pembelajaran?->kelas?->nama_kelas ?? '-',
                'guru' => $t->guru?->user?->nama ?? '-',
                'judul' => $t->judul,
                'instruksi' => $t->instruksi,
                'tautan' => $t->tautan,
                'lampiran_nama' => $t->lampiran_nama,
                'lampiran_url' => $t->lampiranUrl(),
            ])
            ->values();
    }

    public function lengkapiForm(Request $request): Response|\Illuminate\Http\RedirectResponse
    {
        $siswa = Siswa::where('user_id', $request->user()->id)->first();

        if (! $siswa || ! $this->perluLengkapi($request->user(), $siswa)) {
            return redirect()->route('portal.dashboard');
        }

        return Inertia::render('Portal/LengkapiData', [
            'siswa' => [
                'nama' => $siswa->nama,
                'nis' => $siswa->nis,
                'agama' => $siswa->agama,
                'jenis_kelamin' => $siswa->jenis_kelamin,
                'no_whatsapp' => $siswa->no_whatsapp,
            ],
            'wajibGantiPassword' => (bool) $request->user()->must_change_password,
        ]);
    }

    public function lengkapiSimpan(Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        $siswa = Siswa::where('user_id', $user->id)->firstOrFail();
        $wajibPassword = (bool) $user->must_change_password;

        $request->merge(['no_whatsapp' => NomorWhatsapp::normalisasi($request->input('no_whatsapp')) ?? $request->input('no_whatsapp')]);

        $data = $request->validate([
            'password' => [$wajibPassword ? 'required' : 'nullable', 'string', 'confirmed', new \App\Rules\KataSandiKuat($request->user()?->username)],
            'no_whatsapp' => ['required', 'string', 'regex:/^628[0-9]{7,13}$/'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'agama' => ['required', 'string', 'max:50'],
            'konfirmasi' => ['accepted'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'no_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'no_whatsapp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin.',
            'jenis_kelamin.in' => 'Pilih jenis kelamin.',
            'agama.required' => 'Agama wajib diisi.',
            'konfirmasi.accepted' => 'Centang pernyataan bahwa data sudah benar.',
        ]);

        // Password baru tidak boleh sama dengan password awal dari sekolah.
        if (! empty($data['password']) && Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password baru tidak boleh sama dengan password awal.']);
        }

        if (! empty($data['password'])) {
            $user->update(['password' => $data['password'], 'must_change_password' => false]);
        } elseif ($wajibPassword) {
            return back()->withErrors(['password' => 'Password baru wajib diisi.']);
        }

        $siswa->update([
            'no_whatsapp' => $data['no_whatsapp'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'agama' => $data['agama'],
            'profil_dikonfirmasi_at' => now(),
        ]);

        return redirect()->route('portal.dashboard')->with('success', 'Terima kasih, data Anda tersimpan.');
    }

    private function perluLengkapi(\App\Models\User $user, Siswa $siswa): bool
    {
        return $user->must_change_password
            || blank($siswa->no_whatsapp)
            || blank($siswa->jenis_kelamin)
            || $siswa->profil_dikonfirmasi_at === null;
    }

    public function nilai(Request $request): Response
    {
        $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer'],
            'semester' => ['nullable', 'in:ganjil,genap'],
        ]);

        [$anak, $siswa] = $this->resolveSiswa($request);
        $aktif = TahunAjaran::aktif();

        $taId = (int) ($request->query('tahun_ajaran_id') ?: $aktif?->id);
        $semester = $request->query('semester') ?: ($aktif?->semester_aktif ?? 'ganjil');

        $rows = collect();

        if ($siswa) {
            $rows = Nilai::with('pembelajaran.mataPelajaran')
                ->where('siswa_id', $siswa->id)
                ->where('tahun_ajaran_id', $taId)
                ->where('semester', $semester)
                ->where('status', 'lengkap')
                ->get()
                ->map(fn (Nilai $n) => [
                    'id' => $n->id,
                    'mata_pelajaran' => $n->pembelajaran?->mataPelajaran?->nama ?? '-',
                    'nilai_ujian_akhir' => $n->nilai_ujian_akhir !== null ? (float) $n->nilai_ujian_akhir : null,
                    'nilai_akhir' => $n->nilai_akhir !== null ? (float) $n->nilai_akhir : null,
                    'deskripsi' => $n->deskripsi_capaian,
                ])
                ->sortBy('mata_pelajaran')
                ->values();
        }

        $nilaiAda = $rows->whereNotNull('nilai_akhir');

        return Inertia::render('Portal/Nilai', [
            'anak' => $this->daftarAnak($anak),
            'siswa' => $siswa ? ['id' => $siswa->id, 'nama' => $siswa->nama, 'nis' => $siswa->nis] : null,
            'rows' => $rows,
            'rata' => $nilaiAda->count() ? round((float) $nilaiAda->avg('nilai_akhir'), 1) : null,
            'filters' => ['tahun_ajaran_id' => $taId, 'semester' => $semester],
            'tahunAjaranList' => TahunAjaran::orderByDesc('tanggal_mulai')->get(['id', 'nama']),
        ]);
    }

    /** @return array{0: Collection<int, Siswa>, 1: ?Siswa} */
    private function resolveSiswa(Request $request): array
    {
        $user = $request->user();

        $anak = $user->hasRole('siswa')
            ? Siswa::where('user_id', $user->id)->get()
            : $user->anak()->orderBy('nama')->get();

        $dipilih = $anak->firstWhere('id', (int) $request->query('siswa_id')) ?? $anak->first();

        return [$anak, $dipilih];
    }

    private function daftarAnak(Collection $anak): array
    {
        return $anak->map(fn (Siswa $s) => ['id' => $s->id, 'nama' => $s->nama])->values()->all();
    }

    private function infoSiswa(Siswa $siswa, $kelas): array
    {
        return [
            'id' => $siswa->id,
            'nama' => $siswa->nama,
            'nis' => $siswa->nis,
            'nisn' => $siswa->nisn,
            'kelas' => $kelas?->nama_kelas,
            'wali_kelas' => $kelas?->waliKelas?->user?->nama,
        ];
    }

    private function rekapKehadiran(int $siswaId, int $taId, string $semester): array
    {
        $counts = PresensiSiswa::where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $taId)
            ->whereHas('jurnal', fn ($q) => $q->where('semester', $semester))
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $get = fn (string $s) => (int) ($counts[$s] ?? 0);
        $total = (int) $counts->sum();
        $hadirEfektif = $get('hadir') + $get('dispen'); // dispen dihitung hadir (kegiatan resmi sekolah)

        return [
            'total' => $total,
            'hadir' => $get('hadir'),
            'dispen' => $get('dispen'),
            'sakit' => $get('sakit'),
            'izin' => $get('izin'),
            'alpa' => $get('alpa'),
            'tidak_masuk' => $get('tidak_masuk'),
            'persen' => $total > 0 ? round($hadirEfektif / $total * 100, 1) : null,
        ];
    }

    private function kosong(Collection $anak, ?Siswa $siswa, ?TahunAjaran $ta): array
    {
        return [
            'anak' => $this->daftarAnak($anak),
            'siswa' => $siswa ? $this->infoSiswa($siswa, null) : null,
            'tahunAjaran' => $ta,
            'rekap' => null,
            'rataNilai' => null,
            'jumlahMapelBernilai' => 0,
            'panggilan' => [],
            'jadwal' => [],
            'hariList' => config('santoso.hari'),
        ];
    }
}
