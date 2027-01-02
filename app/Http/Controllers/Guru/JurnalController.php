<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\JadwalPelajaran;
use App\Models\JurnalMengajar;
use App\Models\PengingatGuru;
use App\Models\PresensiSiswa;
use App\Models\TahunAjaran;
use App\Models\MateriPembelajaran;
use App\Services\Akademik\KelasService;
use App\Services\Jurnal\DispensasiService;
use App\Services\Jurnal\IzinSiswaService;
use App\Services\Jurnal\JurnalGuruService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class JurnalController extends Controller
{
    public function __construct(
        private readonly KelasService $kelasService,
        private readonly JurnalGuruService $jurnalService,
        private readonly DispensasiService $dispensasi,
        private readonly IzinSiswaService $izin,
    ) {
    }

    public function index(Request $request): Response
    {
        $guru = auth()->user()->guru;
        $ta = TahunAjaran::aktif();

        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'bulan' => ['nullable', 'date_format:Y-m'],
            'kelas' => ['nullable', 'integer'],
        ]);

        $tanggal = Carbon::parse($request->query('date', today()->toDateString()))->startOfDay();
        $bulan = (string) $request->query('bulan', $tanggal->format('Y-m'));
        $pembelajaranId = $request->filled('kelas') ? (int) $request->query('kelas') : null;

        $jadwalGuru = $this->jurnalService->jadwalGuru($guru, $ta);

        $kelasOptions = $jadwalGuru
            ->pluck('pembelajaran')
            ->filter()
            ->unique('id')
            ->map(fn ($p) => [
                'id' => $p->id,
                'label' => ($p->kelas?->nama_kelas ?? '-').' - '.($p->mataPelajaran?->nama ?? '-'),
            ])
            ->sortBy('label')
            ->values();

        return Inertia::render('Guru/Jurnal/Index', [
            'tanggal' => $tanggal->toDateString(),
            'labelTanggal' => $tanggal->locale('id')->translatedFormat('l, d F Y'),
            'adalahHariIni' => $tanggal->isToday(),
            'jadwalTanggal' => $this->jurnalService->jadwalTanggal($jadwalGuru, $tanggal),
            'belumTerisi' => $this->jurnalService->belumTerisi($jadwalGuru, $ta),
            'rekap' => $this->jurnalService->rekap($guru, $ta, $bulan, $pembelajaranId),
            'filters' => ['bulan' => $bulan, 'kelas' => $pembelajaranId],
            'kelasOptions' => $kelasOptions,
            'batasHari' => $this->jurnalService->batasHari(),
            'tahunAjaranAktif' => $ta,
        ]);
    }

    /** Cetak jurnal mengajar bulanan (PDF): per kelas, lengkap dengan siswa tidak hadir. */
    public function cetak(Request $request)
    {
        $guru = auth()->user()->guru;
        $ta = TahunAjaran::aktif();

        $request->validate([
            'bulan' => ['required', 'date_format:Y-m'],
            'kelas' => ['nullable', 'integer'],
        ]);

        $bulan = (string) $request->query('bulan');
        $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfMonth();
        $pembelajaranId = $request->filled('kelas') ? (int) $request->query('kelas') : null;

        $jurnals = JurnalMengajar::with(['pembelajaran.kelas', 'pembelajaran.mataPelajaran', 'presensi.siswa'])
            ->where('guru_id', $guru?->id)
            ->where('tahun_ajaran_id', $ta?->id)
            ->whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()])
            ->when($pembelajaranId, fn ($q) => $q->where('pembelajaran_id', $pembelajaranId))
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        $label = ['tidak_masuk' => 'Tidak Masuk', 'sakit' => 'Sakit', 'izin' => 'Izin', 'alpa' => 'Alpa'];

        $entri = $jurnals->map(function (JurnalMengajar $j) use ($label) {
            $absen = $j->presensi
                ->filter(fn ($pr) => isset($label[$pr->status]))
                ->sortBy(fn ($pr) => $pr->siswa?->nama)
                ->map(fn ($pr) => ($pr->siswa?->nama ?? '-').' ('.$label[$pr->status].')')
                ->implode("\n");

            return [
                'kelas' => $j->pembelajaran?->kelas?->nama_kelas ?? '-',
                'urut' => $j->tanggal->toDateString().' '.substr((string) $j->jam_mulai, 0, 5),
                'tanggal' => $j->tanggal->locale('id')->translatedFormat('d F Y'),
                'materi' => $j->materi,
                'kegiatan' => $j->catatan,
                'absen' => $absen !== '' ? $absen : 'Nihil (semua hadir)',
            ];
        });

        // Jam mengajar yang bertepatan dengan kegiatan sekolah (diisikan admin) ikut tercetak.
        if ($guru && $ta) {
            $entri = $entri->concat(
                app(\App\Services\Jurnal\JurnalGuruService::class)->barisKegiatan($guru, $ta, $awal, $pembelajaranId)
                    ->map(fn (array $r) => [
                        'kelas' => $r['kelas'],
                        'urut' => $r['tanggal'].' '.substr($r['jam'], 0, 5),
                        'tanggal' => \Carbon\Carbon::parse($r['tanggal'])->locale('id')->translatedFormat('d F Y'),
                        'materi' => $r['materi'],
                        'kegiatan' => '',
                        'absen' => '-',
                    ])
            );
        }

        $perKelas = $entri
            ->groupBy('kelas')
            ->sortKeys(SORT_NATURAL)
            ->map(fn ($items) => $items->sortBy('urut')->values()->map(fn (array $e, int $i) => ['no' => $i + 1] + $e));

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('cetak.jurnal-guru', [
            'pengaturan' => \App\Models\PengaturanCetak::instance(),
            'guru' => auth()->user()->nama,
            'nip' => $guru?->nip,
            'bulanLabel' => $awal->copy()->locale('id')->translatedFormat('F Y'),
            'cakupan' => $pembelajaranId && $perKelas->isNotEmpty() ? $perKelas->keys()->first() : 'Seluruh Kelas',
            'perKelas' => $perKelas,
            'tanggalCetak' => now()->locale('id')->translatedFormat('d F Y'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream("jurnal-mengajar-{$bulan}.pdf");
    }

    public function form(Request $request, JadwalPelajaran $jadwal): Response|RedirectResponse
    {
        $this->otorisasiJadwal($jadwal);

        $tanggalRaw = (string) $request->query('tanggal', today()->toDateString());
        [$tanggal, $galat] = $this->validasiTanggal($tanggalRaw, $jadwal);

        if ($galat) {
            return redirect()->route('guru.jurnal.index')->withErrors(['jurnal' => $galat]);
        }

        $jadwal->load(['pembelajaran.mataPelajaran', 'pembelajaran.kelas']);
        $p = $jadwal->pembelajaran;

        $siswa = $this->kelasService->siswaPembelajaran($p);

        $materiOptions = $this->opsiMateri($p);

        $jurnal = JurnalMengajar::with('presensi')
            ->where('jadwal_pelajaran_id', $jadwal->id)
            ->whereDate('tanggal', $tanggal->toDateString())
            ->first();

        $presensi = $jurnal?->presensi->keyBy('siswa_id') ?? collect();

        // Siswa yang sedang didispensasi (oleh guru mana pun) otomatis berstatus dispen.
        $disp = $this->dispensasi->untukSesi($siswa->pluck('id')->all(), $tanggal, $jadwal->jam_mulai, $jadwal->jam_selesai);

        // Siswa yang tercatat sakit/izin di buku tamu perizinan pada tanggal ini.
        $izin = $this->izin->untukTanggal($siswa->pluck('id')->all(), $tanggal, $jadwal->jam_mulai);

        // Siswa yang tercatat terlambat pada sesi ini (tiba sebelum sesi selesai dan sesuai sesi masuknya).
        $terlambat = \App\Models\KeterlambatanSiswa::whereIn('siswa_id', $siswa->pluck('id'))->whereDate('tanggal', $tanggal->toDateString())
            ->where('jam_datang', '<', $jadwal->jam_selesai)
            ->where(fn ($q) => $q->where('jadwal_pelajaran_id', $jadwal->id)->orWhere('jam_datang', '>=', $jadwal->jam_mulai))
            ->get()->keyBy('siswa_id');

        return Inertia::render('Guru/Jurnal/Form', [
            'jadwal' => [
                'id' => $jadwal->id,
                'jam' => substr($jadwal->jam_mulai, 0, 5).' - '.substr($jadwal->jam_selesai, 0, 5),
                'ruang' => $jadwal->ruang,
                'mata_pelajaran' => $p->mataPelajaran?->nama,
                'kelas' => $p->kelas?->nama_kelas,
                'pembelajaran_id' => $p->id,
            ],
            'tanggal' => $tanggal->toDateString(),
            'labelTanggal' => $tanggal->locale('id')->translatedFormat('l, d F Y'),
            'sudahAda' => $jurnal !== null,
            'materiOptions' => $materiOptions,
            'jurnal' => [
                'materi_pembelajaran_id' => $jurnal?->materi_pembelajaran_id,
                'materi' => $jurnal?->materi ?? '',
                'catatan' => $jurnal?->catatan ?? '',
            ],
            'siswa' => $siswa->map(function ($s) use ($presensi, $disp, $izin, $terlambat) {
                $pr = $presensi->get($s->id);

                // Izin dari buku tamu: terkunci sebagai sakit/izin, kecuali tatib sudah menetapkan status lain secara manual.
                $iz = $izin->get($s->id);
                if ($iz && (! $pr || $pr->izin_id || ! $pr->diverifikasi_at)) {
                    return [
                        'siswa_id' => $s->id,
                        'nama' => $s->nama,
                        'nis' => $s->nis,
                        'status' => 'tidak_masuk',
                        'keterangan' => IzinSiswaService::keterangan($iz),
                        'dispensasi' => null,
                        'terkunci' => true,
                        'status_final' => $iz->jenis === 'sakit' ? 'sakit' : 'izin',
                        'catatan_tatib' => IzinSiswaService::catatan($iz),
                    ];
                }

                $terkunci = $pr?->diverifikasi_at !== null;
                $d = $terkunci ? null : $disp->get($s->id);

                return [
                    'siswa_id' => $s->id,
                    'nama' => $s->nama,
                    'nis' => $s->nis,
                    'status' => $d ? 'dispen' : ($pr?->status_awal ?? 'hadir'),
                    'keterangan' => $d ? DispensasiService::keterangan($d) : ($pr?->keterangan ?? ''),
                    'dispensasi' => $d ? ['alasan' => $d->alasan, 'oleh' => $d->pembuat?->nama] : null,
                    'terlambat' => ($tl = $terlambat->get($s->id)) ? ['jam' => substr($tl->jam_datang, 0, 5), 'alasan' => $tl->alasan] : null,
                    'terkunci' => $terkunci,
                    'status_final' => $pr?->status,
                    'catatan_tatib' => $pr?->catatan_tatib,
                ];
            })->values(),
        ]);
    }

    public function store(Request $request, JadwalPelajaran $jadwal): RedirectResponse
    {
        $this->otorisasiJadwal($jadwal);

        $validated = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'materi_pembelajaran_id' => ['nullable', 'integer'],
            'materi' => ['nullable', 'string', 'max:2000'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'presensi' => ['required', 'array', 'min:1'],
            'presensi.*.siswa_id' => ['required', 'integer'],
            'presensi.*.status' => ['required', Rule::in(PresensiSiswa::STATUS_GURU)],
            'presensi.*.keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        [$tanggal, $galat] = $this->validasiTanggal($validated['tanggal'], $jadwal);

        if ($galat) {
            throw ValidationException::withMessages(['tanggal' => $galat]);
        }

        $jadwal->load('pembelajaran');
        $p = $jadwal->pembelajaran;

        // Materi dipilih dari daftar yang ditulis koordinator mapel. Bila koordinator belum menginput materi,
        // guru boleh mengetik sendiri agar jurnal tidak terhambat.
        $opsiMateri = $this->opsiMateri($p);
        $materi = null;

        if ($opsiMateri->isNotEmpty()) {
            $materi = $opsiMateri->firstWhere('id', (int) ($validated['materi_pembelajaran_id'] ?? 0));

            if (! $materi) {
                throw ValidationException::withMessages(['materi_pembelajaran_id' => 'Pilih materi untuk jurnal ini.']);
            }

            $validated['materi'] = $materi['judul'];
        } elseif (blank($validated['materi'] ?? null)) {
            throw ValidationException::withMessages(['materi' => 'Materi wajib diisi.']);
        }

        $siswaKelas = $this->kelasService->siswaPembelajaran($p);
        $idKelas = $siswaKelas->pluck('id')->all();

        $disp = $this->dispensasi->untukSesi($idKelas, $tanggal, $jadwal->jam_mulai, $jadwal->jam_selesai);
        $izin = $this->izin->untukTanggal($idKelas, $tanggal, $jadwal->jam_mulai);

        $galatPresensi = [];
        $input = collect();

        foreach ($validated['presensi'] as $i => $item) {
            if (! in_array((int) $item['siswa_id'], $idKelas, true)) {
                $galatPresensi["presensi.{$i}.siswa_id"] = 'Siswa bukan anggota kelas ini.';
                continue;
            }

            // Sakit/izin dari buku tamu ditetapkan otomatis (tidak dapat diubah dari jurnal).
            if ($izin->has((int) $item['siswa_id'])) {
                $item['status'] = 'tidak_masuk';
                $item['keterangan'] = null;
                $input->put((int) $item['siswa_id'], $item);

                continue;
            }

            // Siswa yang sedang didispensasi otomatis dispen (tidak dapat diubah dari jurnal).
            if ($d = $disp->get((int) $item['siswa_id'])) {
                $item['status'] = 'dispen';
                $item['keterangan'] = DispensasiService::keterangan($d);
            }

            // Keterangan hanya untuk dispen. "Tidak masuk" langsung diteruskan ke Tatib.
            if ($item['status'] === 'dispen' && blank($item['keterangan'] ?? null)) {
                $galatPresensi["presensi.{$i}.keterangan"] = 'Keterangan dispen wajib diisi (mis. lomba OSN).';
            }

            $input->put((int) $item['siswa_id'], $item);
        }

        if ($galatPresensi) {
            throw ValidationException::withMessages($galatPresensi);
        }

        DB::transaction(function () use ($validated, $jadwal, $p, $tanggal, $siswaKelas, $input, $disp, $izin) {
            $jurnal = JurnalMengajar::firstOrNew([
                'jadwal_pelajaran_id' => $jadwal->id,
                'tanggal' => $tanggal->toDateString(),
            ]);

            $jurnal->fill([
                'tahun_ajaran_id' => $p->tahun_ajaran_id,
                'semester' => $p->semester,
                'pembelajaran_id' => $p->id,
                'guru_id' => $p->guru_id,
                'jam_mulai' => $jadwal->jam_mulai,
                'jam_selesai' => $jadwal->jam_selesai,
                'materi_pembelajaran_id' => $materi['id'] ?? null,
                'materi' => $validated['materi'],
                'catatan' => $validated['catatan'] ?? null,
            ])->save();

            $existing = $jurnal->presensi()->get()->keyBy('siswa_id');

            foreach ($siswaKelas as $siswa) {
                $baris = $existing->get($siswa->id);

                // Izin dari buku tamu: status final sakit/izin langsung berlaku.
                if ($iz = $izin->get($siswa->id)) {
                    if (! $baris) {
                        PresensiSiswa::withoutEvents(fn () => PresensiSiswa::create([
                            'jurnal_mengajar_id' => $jurnal->id,
                            'siswa_id' => $siswa->id,
                            'tahun_ajaran_id' => $p->tahun_ajaran_id,
                        ] + IzinSiswaService::nilai($iz)));
                        continue;
                    }
                    if ($baris->izin_id || ! $baris->diverifikasi_at) {
                        $baris->update(IzinSiswaService::nilai($iz));
                        continue;
                    }
                }

                // Baris yang sudah diverifikasi tatib dikunci: guru tidak boleh mengubahnya.
                if ($baris && $baris->diverifikasi_at) {
                    continue;
                }

                $in = $input->get($siswa->id, ['status' => 'hadir', 'keterangan' => null]);

                if ($d = $disp->get($siswa->id)) {
                    $in = ['status' => 'dispen', 'keterangan' => DispensasiService::keterangan($d)];
                }
                $status = $in['status'];
                $keterangan = $status === 'dispen' ? trim((string) $in['keterangan']) : null;
                $dispensasiId = $disp->get($siswa->id)?->id;

                if ($baris) {
                    $baris->update([
                        'status' => $status,
                        'status_awal' => $status,
                        'keterangan' => $keterangan,
                        'dispensasi_id' => $dispensasiId,
                    ]);
                } else {
                    // Pembuatan massal tidak perlu dicatat satu-satu di audit trail.
                    PresensiSiswa::withoutEvents(fn () => PresensiSiswa::create([
                        'jurnal_mengajar_id' => $jurnal->id,
                        'siswa_id' => $siswa->id,
                        'tahun_ajaran_id' => $p->tahun_ajaran_id,
                        'status' => $status,
                        'status_awal' => $status,
                        'keterangan' => $keterangan,
                        'dispensasi_id' => $dispensasiId,
                    ]));
                }
            }
        });

        // Pengingat piket untuk tanggal ini dianggap sudah ditindaklanjuti.
        PengingatGuru::where('guru_id', $p->guru_id)
            ->whereDate('tanggal', $tanggal->toDateString())
            ->whereNull('dibaca_at')
            ->update(['dibaca_at' => now()]);

        return redirect()->route('guru.jurnal.index')->with('success', 'Jurnal dan kehadiran berhasil disimpan.');
    }

    public function bacaPengingat(): RedirectResponse
    {
        $guru = auth()->user()->guru;

        if ($guru) {
            PengingatGuru::where('guru_id', $guru->id)->whereNull('dibaca_at')->update(['dibaca_at' => now()]);
        }

        return back();
    }

    /**
     * Materi milik koordinator mapel untuk pembelajaran ini (mapel, tingkat, semester, jenis kelas).
     *
     * @return \Illuminate\Support\Collection<int, array{id: int, urutan: int, judul: string}>
     */
    private function opsiMateri($p)
    {
        $p->loadMissing('kelas');

        return MateriPembelajaran::where('mata_pelajaran_id', $p->mata_pelajaran_id)
            ->where('tahun_ajaran_id', $p->tahun_ajaran_id)
            ->where('tingkat', (string) $p->kelas?->tingkat)
            ->where('kelas_type', $p->kelas_type)
            ->where('semester', $p->semester)
            ->orderBy('urutan')
            ->get()
            ->map(fn (MateriPembelajaran $m) => [
                'id' => $m->id,
                'urutan' => $m->urutan,
                'judul' => $m->judul,
            ])
            ->values();
    }

    private function otorisasiJadwal(JadwalPelajaran $jadwal): void
    {
        $guru = auth()->user()->guru;
        $jadwal->loadMissing('pembelajaran');

        abort_unless($guru && $jadwal->pembelajaran && (int) $jadwal->pembelajaran->guru_id === (int) $guru->id, 403, 'Anda tidak mengampu jadwal ini.');
    }

    /**
     * @return array{0: ?Carbon, 1: ?string} [tanggal, pesan galat]
     */
    private function validasiTanggal(string $raw, JadwalPelajaran $jadwal): array
    {
        try {
            $tanggal = Carbon::createFromFormat('Y-m-d', $raw)->startOfDay();
        } catch (\Throwable) {
            return [null, 'Format tanggal tidak valid.'];
        }

        $ta = TahunAjaran::aktif();

        if (! $ta || (int) $jadwal->tahun_ajaran_id !== (int) $ta->id || $jadwal->semester !== $ta->semester_aktif) {
            return [null, 'Jadwal ini bukan milik tahun ajaran/semester aktif.'];
        }

        if ($tanggal->gt(today())) {
            return [null, 'Tanggal di masa depan tidak dapat diisi.'];
        }

        $batas = (int) config('santoso.batas_isi_jurnal_hari');

        if ($tanggal->lt(today()->subDays($batas))) {
            return [null, "Pengisian jurnal dibatasi maksimal {$batas} hari ke belakang. Hubungi kurikulum jika perlu koreksi."];
        }

        if ($tanggal->lt($ta->tanggal_mulai) || $tanggal->gt($ta->tanggal_selesai)) {
            return [null, 'Tanggal berada di luar rentang tahun ajaran aktif.'];
        }

        if ($tanggal->dayOfWeekIso !== (int) $jadwal->hari) {
            $nama = config('santoso.hari')[$jadwal->hari] ?? '-';

            return [null, "Tanggal tidak sesuai hari jadwal ({$nama})."];
        }

        $jadwal->loadMissing('pembelajaran.kelas');
        if ($kegiatan = app(\App\Services\Jurnal\KegiatanSekolahService::class)->untukJadwal($jadwal, $tanggal)) {
            return [null, "Pada jam ini ada kegiatan sekolah ({$kegiatan}), jurnal terisi otomatis dan tidak perlu diisi."];
        }

        return [$tanggal, null];
    }
}
