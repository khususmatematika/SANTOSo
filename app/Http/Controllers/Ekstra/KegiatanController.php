<?php

namespace App\Http\Controllers\Ekstra;

use App\Http\Controllers\Controller;
use App\Models\KegiatanEkstra;
use App\Models\PresensiEkstra;
use App\Models\PresensiEkstraSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Akademik\KelasService;
use App\Services\Jurnal\IzinSiswaService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Ekstrakurikuler, Pramuka, dan Bakat Istimewa: pembina mengisi presensi; tatib mengoreksi dan melihat rekap. */
class KegiatanController extends Controller
{
    private const BATAS_PEMBINA_HARI = 14;

    private const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public function __construct(private readonly KelasService $kelasService)
    {
    }

    private function kelola(): bool
    {
        return auth()->user()->bisaKesiswaan();
    }

    private function pembinaDari(KegiatanEkstra $k): bool
    {
        return $k->pembina()->where('users.id', auth()->id())->exists();
    }

    /** Jurnal dan presensi hanya untuk pembina kegiatan tersebut. */
    private function bolehJurnal(KegiatanEkstra $k): void
    {
        abort_unless($this->pembinaDari($k), 403);
    }

    /** Kelola anggota: khusus admin. */
    private function boleh(KegiatanEkstra $k): void
    {
        abort_unless($this->kelola(), 403);
    }

    /** Menu pembina: hanya kegiatan yang dibinanya. */
    public function index(): Response
    {
        return $this->daftar(false);
    }

    /** Menu admin: semua kegiatan (tambah, ubah, hapus, impor, anggota). */
    public function kelolaIndex(): Response
    {
        abort_unless($this->kelola(), 403);

        return $this->daftar(true);
    }

    private function daftar(bool $semua): Response
    {
        $ta = TahunAjaran::aktif();
        $taId = $ta?->id ?? 0;

        $daftar = KegiatanEkstra::with('pembina:id,nama')->withCount(['anggota', 'presensi'])
            ->where('tahun_ajaran_id', $taId)
            ->when(! $semua, fn ($q) => $q->whereHas('pembina', fn ($w) => $w->where('users.id', auth()->id())))
            ->orderBy('jenis')->orderBy('nama')->get();

        return Inertia::render('Ekstra/Index', [
            'kegiatan' => $daftar->map(fn (KegiatanEkstra $k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'jenis' => $k->jenis,
                'jenis_label' => KegiatanEkstra::JENIS[$k->jenis] ?? $k->jenis,
                'hari' => self::hariArray($k->hari),
                'hari_label' => self::hariArray($k->hari) ? collect(self::hariArray($k->hari))->map(fn ($h) => self::HARI[$h] ?? null)->filter()->implode(', ') : null,
                'keterangan' => $k->keterangan,
                'aktif' => $k->aktif,
                'anggota' => $k->anggota_count,
                'pertemuan' => $k->presensi_count,
                'pembina' => $k->pembina->map(fn ($u) => ['id' => $u->id, 'nama' => $u->nama])->values(),
            ]),
            'bisaKelola' => $semua,
            'jenisOptions' => collect(KegiatanEkstra::JENIS)->map(fn ($l, $k) => ['kode' => $k, 'label' => $l])->values(),
            'pembinaOptions' => $semua ? User::role(['guru', 'ekstra_bi'])->orderBy('nama')->get(['id', 'nama']) : [],
            'hariOptions' => collect(self::HARI)->map(fn ($l, $k) => ['kode' => $k, 'label' => $l])->values(),
            'tahunAjaran' => $ta?->nama,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->kelola(), 403);
        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $v = $this->validasiKegiatan($request);
        $k = KegiatanEkstra::create(collect($v)->except('pembina_ids')->all() + ['tahun_ajaran_id' => $ta->id]);
        $this->setPembina($k, $v['pembina_ids'] ?? []);

        return back()->with('success', 'Kegiatan ditambahkan.');
    }

    public function update(Request $request, KegiatanEkstra $kegiatan): RedirectResponse
    {
        abort_unless($this->kelola(), 403);
        $v = $this->validasiKegiatan($request);
        $kegiatan->update(collect($v)->except('pembina_ids')->all());
        $this->setPembina($kegiatan, $v['pembina_ids'] ?? []);

        return back()->with('success', 'Kegiatan diperbarui.');
    }

    public function destroy(KegiatanEkstra $kegiatan): RedirectResponse
    {
        abort_unless($this->kelola(), 403);
        $kegiatan->delete();

        return redirect()->route('ekstra.kelola')->with('success', 'Kegiatan dihapus beserta presensinya.');
    }

    /** Atur pembina; yang dipilih otomatis mendapat peran Ekstra dan BI. */
    private function setPembina(KegiatanEkstra $k, array $ids): void
    {
        $k->pembina()->sync($ids);

        foreach (User::whereIn('id', $ids)->get() as $u) {
            if (! $u->hasRole('ekstra_bi')) {
                $u->assignRole('ekstra_bi');
            }
        }
    }

    public static function hariArray(?string $v): array
    {
        return collect(explode(',', (string) $v))->map(fn ($x) => (int) trim($x))->filter(fn ($x) => $x >= 1 && $x <= 7)->unique()->sort()->values()->all();
    }

    private function validasiKegiatan(Request $request): array
    {
        $v = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'jenis' => ['required', Rule::in(array_keys(KegiatanEkstra::JENIS))],
            'hari' => ['nullable', 'array'],
            'hari.*' => ['integer', 'between:1,7'],
            'keterangan' => ['nullable', 'string', 'max:300'],
            'aktif' => ['boolean'],
            'pembina_ids' => ['nullable', 'array'],
            'pembina_ids.*' => ['integer', Rule::exists('users', 'id')],
        ]);

        $v['hari'] = ! empty($v['hari']) ? implode(',', collect($v['hari'])->map(fn ($h) => (int) $h)->unique()->sort()->values()->all()) : null;

        return $v;
    }

    /** Halaman anggota kegiatan (admin). */
    public function anggota(KegiatanEkstra $kegiatan): Response
    {
        $this->boleh($kegiatan);
        $anggota = $kegiatan->anggota()->orderBy('nama')->get(['siswa.id', 'siswa.nama', 'siswa.nis']);
        $peta = $this->kelasService->petaKelasReguler($anggota->pluck('id')->all(), $kegiatan->tahun_ajaran_id);

        return Inertia::render('Ekstra/Anggota', [
            'kegiatan' => [
                'id' => $kegiatan->id,
                'nama' => $kegiatan->nama,
                'jenis_label' => KegiatanEkstra::JENIS[$kegiatan->jenis] ?? $kegiatan->jenis,
                'pembina' => $kegiatan->pembina()->pluck('nama')->values(),
            ],
            'siswa' => $anggota->map(fn ($s) => ['siswa_id' => $s->id, 'nama' => $s->nama, 'nis' => $s->nis, 'kelas' => $peta[$s->id] ?? '-'])->values(),
        ]);
    }

    public function show(Request $request, KegiatanEkstra $kegiatan): Response
    {
        $this->bolehJurnal($kegiatan);
        $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']]);

        $taId = $kegiatan->tahun_ajaran_id;
        $tanggal = Carbon::parse($request->query('tanggal', today()->toDateString()));
        $anggota = $kegiatan->anggota()->orderBy('nama')->get(['siswa.id', 'siswa.nama', 'siswa.nis']);
        $peta = $this->kelasService->petaKelasReguler($anggota->pluck('id')->all(), $taId);

        $presensi = PresensiEkstra::with('baris')->where('kegiatan_ekstra_id', $kegiatan->id)->whereDate('tanggal', $tanggal->toDateString())->first();
        $baris = $presensi?->baris->keyBy('siswa_id') ?? collect();
        $izin = app(IzinSiswaService::class)->untukTanggal($anggota->pluck('id')->all(), $tanggal);

        // Rekap per siswa dan daftar pertemuan.
        $semuaBaris = PresensiEkstraSiswa::whereIn('presensi_ekstra_id', PresensiEkstra::where('kegiatan_ekstra_id', $kegiatan->id)->pluck('id'))->get()->groupBy('siswa_id');
        $pertemuan = PresensiEkstra::withCount([
            'baris as hadir' => fn ($q) => $q->where('status', 'hadir'),
            'baris as total',
        ])->where('kegiatan_ekstra_id', $kegiatan->id)->orderByDesc('tanggal')->limit(60)->get();
        $jumlahPertemuan = PresensiEkstra::where('kegiatan_ekstra_id', $kegiatan->id)->count();

        $user = $request->user();

        return Inertia::render('Ekstra/Show', [
            'kegiatan' => [
                'id' => $kegiatan->id,
                'nama' => $kegiatan->nama,
                'jenis_label' => KegiatanEkstra::JENIS[$kegiatan->jenis] ?? $kegiatan->jenis,
                'keterangan' => $kegiatan->keterangan,
                'pembina' => $kegiatan->pembina()->pluck('nama')->values(),
            ],
            'tanggal' => $tanggal->toDateString(),
            'labelTanggal' => $tanggal->locale('id')->translatedFormat('l, d F Y'),
            'sudahAda' => $presensi !== null,
            'materi' => $presensi?->materi ?? '',
            'catatan' => $presensi?->catatan ?? '',
            'siswa' => $anggota->map(function ($s) use ($baris, $izin, $peta) {
                $b = $baris->get($s->id);
                $iz = $izin->get($s->id);
                // Izin dari buku tamu perizinan: langsung sakit/izin, kecuali tatib sudah menetapkan status lain.
                if ($iz && (! $b || $b->izin_id || ! $b->diverifikasi_at)) {
                    return ['siswa_id' => $s->id, 'nama' => $s->nama, 'nis' => $s->nis, 'kelas' => $peta[$s->id] ?? '-',
                        'status' => $iz->jenis === 'sakit' ? 'sakit' : 'izin', 'keterangan' => IzinSiswaService::keterangan($iz),
                        'terkunci' => true, 'dari_izin' => true, 'catatan_tatib' => IzinSiswaService::catatan($iz)];
                }

                return [
                    'siswa_id' => $s->id,
                    'nama' => $s->nama,
                    'nis' => $s->nis,
                    'kelas' => $peta[$s->id] ?? '-',
                    'status' => $b?->status ?? 'hadir',
                    'keterangan' => $b?->keterangan ?? '',
                    'terkunci' => $b && $b->diverifikasi_at !== null && $b->status !== 'hadir',
                    'dari_izin' => false,
                    'catatan_tatib' => $b?->catatan_tatib,
                ];
            })->values(),
            'rekap' => $anggota->map(function ($s) use ($semuaBaris, $jumlahPertemuan, $peta) {
                $b = $semuaBaris->get($s->id, collect());
                $hadir = $b->where('status', 'hadir')->count();

                return [
                    'siswa_id' => $s->id, 'nama' => $s->nama, 'nis' => $s->nis, 'kelas' => $peta[$s->id] ?? '-',
                    'hadir' => $hadir,
                    'sakit' => $b->where('status', 'sakit')->count(),
                    'izin' => $b->where('status', 'izin')->count(),
                    'alpa' => $b->where('status', 'alpa')->count(),
                    'belum' => $b->where('status', 'tidak_masuk')->count(),
                    'persen' => $jumlahPertemuan ? round($hadir / $jumlahPertemuan * 100) : null,
                ];
            })->values(),
            'jumlahPertemuan' => $jumlahPertemuan,
            'pertemuan' => $pertemuan->map(fn ($p) => [
                'tanggal' => $p->tanggal->toDateString(),
                'label' => $p->tanggal->locale('id')->translatedFormat('D, d M Y'),
                'materi' => $p->materi,
                'hadir' => $p->hadir,
                'total' => $p->total,
            ]),
            'bisaKoreksi' => true,
            'batasHari' => self::BATAS_PEMBINA_HARI,
        ]);
    }

    public function simpanPresensi(Request $request, KegiatanEkstra $kegiatan): RedirectResponse
    {
        $this->bolehJurnal($kegiatan);

        $v = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'materi' => ['nullable', 'string', 'max:300'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'presensi' => ['required', 'array', 'min:1'],
            'presensi.*.siswa_id' => ['required', 'integer'],
            'presensi.*.status' => ['required', 'in:hadir,tidak_masuk,sakit,izin,alpa'],
            'presensi.*.keterangan' => ['nullable', 'string', 'max:250'],
        ]);

        $admin = false;

        if (! $admin && Carbon::parse($v['tanggal'])->lt(today()->subDays(self::BATAS_PEMBINA_HARI))) {
            return back()->withErrors(['tanggal' => 'Presensi lebih dari '.self::BATAS_PEMBINA_HARI.' hari lalu tidak dapat diubah pembina.']);
        }

        $idAnggota = $kegiatan->anggota()->pluck('siswa.id')->all();
        $izinPerSiswa = app(IzinSiswaService::class)->untukTanggal($idAnggota, Carbon::parse($v['tanggal']));

        DB::transaction(function () use ($v, $kegiatan, $idAnggota, $admin, $izinPerSiswa) {
            $p = PresensiEkstra::firstOrNew(['kegiatan_ekstra_id' => $kegiatan->id, 'tanggal' => $v['tanggal']]);
            $p->materi = $v['materi'] ?? null;
            $p->catatan = $v['catatan'] ?? null;
            $p->dicatat_oleh ??= auth()->id();
            $p->save();

            $ada = $p->baris()->get()->keyBy('siswa_id');

            foreach ($v['presensi'] as $item) {
                $sid = (int) $item['siswa_id'];
                if (! in_array($sid, $idAnggota, true)) {
                    continue;
                }

                $lama = $ada->get($sid);

                // Izin dari buku tamu perizinan langsung berlaku sebagai sakit/izin.
                if (($iz = $izinPerSiswa->get($sid)) && (! $lama || $lama->izin_id || ! $lama->diverifikasi_at)) {
                    PresensiEkstraSiswa::updateOrCreate(['presensi_ekstra_id' => $p->id, 'siswa_id' => $sid], IzinSiswaService::nilaiEkstra($iz));
                    continue;
                }

                // Yang sudah dikonfirmasi tatib dikunci bagi pembina.
                if (! $admin && $lama && $lama->diverifikasi_at && $lama->status !== 'hadir') {
                    continue;
                }

                $status = $item['status'];
                if (! $admin && ! in_array($status, ['hadir', 'tidak_masuk'], true)) {
                    $status = 'tidak_masuk';
                }

                $final = $status !== 'hadir' && $status !== 'tidak_masuk';
                $data = [
                    'status' => $status,
                    'status_awal' => $status === 'hadir' ? 'hadir' : 'tidak_masuk',
                    'keterangan' => $admin && $status !== 'hadir' ? ($item['keterangan'] ?? null) : null,
                    'diverifikasi_oleh' => $final ? auth()->id() : null,
                    'diverifikasi_at' => $final ? now() : null,
                ];
                if ($status === 'hadir' || $status === 'tidak_masuk') {
                    $data['catatan_tatib'] = null;
                }

                PresensiEkstraSiswa::updateOrCreate(['presensi_ekstra_id' => $p->id, 'siswa_id' => $sid], $data);
            }
        });

        return back()->with('success', 'Presensi disimpan. Siswa yang tidak masuk diteruskan ke tatib untuk dikonfirmasi.');
    }

    public function hapusPresensi(KegiatanEkstra $kegiatan, string $tanggal): RedirectResponse
    {
        $this->bolehJurnal($kegiatan);
        abort_if(Carbon::parse($tanggal)->lt(today()->subDays(self::BATAS_PEMBINA_HARI)), 403);
        PresensiEkstra::where('kegiatan_ekstra_id', $kegiatan->id)->whereDate('tanggal', $tanggal)->delete();

        return back()->with('success', 'Presensi tanggal tersebut dihapus.');
    }

    public function cariSiswa(Request $request, KegiatanEkstra $kegiatan): JsonResponse
    {
        $this->boleh($kegiatan);
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $siswa = Siswa::where('status', 'aktif')
            ->whereNotIn('id', $kegiatan->anggota()->pluck('siswa.id'))
            ->where(fn ($w) => $w->where('nama', 'like', "%{$q}%")->orWhere('nis', 'like', "%{$q}%"))
            ->orderBy('nama')->limit(15)->get(['id', 'nama', 'nis']);

        $peta = $this->kelasService->petaKelasReguler($siswa->pluck('id')->all(), $kegiatan->tahun_ajaran_id);

        return response()->json($siswa->map(fn ($s) => ['id' => $s->id, 'nama' => $s->nama, 'nis' => $s->nis, 'kelas' => $peta[$s->id] ?? '-'])->values());
    }

    /** Tempel daftar NIS (seperti anggota kelas). */
    public function importAnggota(Request $request, KegiatanEkstra $kegiatan): RedirectResponse
    {
        $this->boleh($kegiatan);
        $v = $request->validate(['nis_list' => ['required', 'string']]);

        $daftar = collect(preg_split('/[\s,;]+/', $v['nis_list'], -1, PREG_SPLIT_NO_EMPTY))->map(fn ($n) => trim($n))->unique()->values();
        $siswa = Siswa::whereIn('nis', $daftar)->where('status', 'aktif')->get()->keyBy('nis');
        $gagal = $daftar->reject(fn ($n) => $siswa->has($n))->map(fn ($n) => "NIS {$n} tidak ditemukan atau tidak aktif.")->values()->all();

        $sudah = $kegiatan->anggota()->pluck('siswa.id')->all();
        $baru = $siswa->pluck('id')->diff($sudah)->values()->all();
        $kegiatan->anggota()->syncWithoutDetaching($baru);

        return back()->with('importResult', ['sukses' => count($baru), 'gagal' => $gagal, 'info' => count($siswa) - count($baru) ? [(count($siswa) - count($baru)).' siswa sudah menjadi anggota.'] : []]);
    }

    public function tambahAnggota(Request $request, KegiatanEkstra $kegiatan): RedirectResponse
    {
        $this->boleh($kegiatan);
        $v = $request->validate(['siswa_id' => ['required', 'integer', 'exists:siswa,id']]);
        $kegiatan->anggota()->syncWithoutDetaching([$v['siswa_id']]);

        return back()->with('success', 'Anggota ditambahkan.');
    }

    public function hapusAnggota(KegiatanEkstra $kegiatan, Siswa $siswa): RedirectResponse
    {
        $this->boleh($kegiatan);
        $kegiatan->anggota()->detach($siswa->id);

        return back()->with('success', 'Anggota dikeluarkan dari kegiatan.');
    }
}
