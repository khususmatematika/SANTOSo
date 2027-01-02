<?php

namespace App\Http\Controllers\Tatib;

use App\Http\Controllers\Controller;
use App\Models\JurnalMengajar;
use App\Models\PresensiSiswa;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use App\Services\Kesiswaan\KehadiranOtomatisService;
use App\Models\AnggotaKelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KehadiranController extends Controller
{
    public function __construct(
        private readonly KelasService $kelasService,
        private readonly KehadiranOtomatisService $otomatis,
    ) {
    }

    /**
     * Daftar kehadiran siswa yang DIISI "tidak masuk" oleh guru (status_awal = tidak_masuk).
     * Tatib menetapkan status final: sakit / izin / alpa (atau tetap tidak_masuk).
     */
    public function index(Request $request): Response
    {
        $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(['semua', 'tidak_masuk', 'sakit', 'izin', 'alpa'])],
            'kelas' => ['nullable', 'integer'],
            'tingkat' => ['nullable', Rule::in(['10', '11', '12'])],
        ]);

        // Yang melewati batas konfirmasi otomatis menjadi alpa (cadangan bila jadwal harian belum berjalan).
        $this->otomatis->alpakanKedaluwarsa();

        $ta = TahunAjaran::aktif();
        $dari = $request->query('dari', today()->subDays(6)->toDateString());
        $sampai = $request->query('sampai', today()->toDateString());
        $status = $request->query('status', 'tidak_masuk');
        $kelasId = $request->query('kelas');
        $tingkat = $request->query('tingkat');
        $cari = trim((string) $request->query('cari', ''));

        $query = PresensiSiswa::with(['siswa', 'jurnal.pembelajaran.mataPelajaran', 'jurnal.pembelajaran.kelas', 'jurnal.guru.user'])
            ->where('tahun_ajaran_id', $ta?->id)
            ->where('status_awal', 'tidak_masuk')
            ->whereHas('jurnal', fn ($q) => $q->whereBetween('tanggal', [$dari, $sampai]))
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($kelasId, fn ($q) => $q->whereIn('siswa_id', $this->kelasService->idSiswaKelasReguler((int) $kelasId, $ta?->id ?? 0)))
            ->when($tingkat && ! $kelasId, fn ($q) => $q->whereIn('siswa_id', AnggotaKelas::where('tahun_ajaran_id', $ta?->id ?? 0)->where('kelas_type', 'reguler')
                ->whereIn('kelas_id', \App\Models\KelasReguler::where('tahun_ajaran_id', $ta?->id ?? 0)->where('tingkat', $tingkat)->pluck('id'))->pluck('siswa_id')))
            ->when($cari !== '', fn ($q) => $q->whereHas('siswa', fn ($s) => $s->where('nama', 'like', "%{$cari}%")->orWhere('nis', 'like', "%{$cari}%")))
            ->orderByDesc(
                JurnalMengajar::select('tanggal')->whereColumn('jurnal_mengajar.id', 'presensi_siswa.jurnal_mengajar_id')
            )
            ->orderBy('id');

        $paginator = $query->paginate(25)->withQueryString();

        $peta = $this->kelasService->petaKelasReguler($paginator->getCollection()->pluck('siswa_id')->unique()->all(), $ta?->id ?? 0);

        // Siswa yang tercatat sakit dalam 3 hari sebelumnya: izin sakit berlaku 2 hari, masih bisa dikonfirmasi sakit.
        $sakitTanggal = PresensiSiswa::where('tahun_ajaran_id', $ta?->id)->where('status', 'sakit')
            ->whereIn('siswa_id', $paginator->getCollection()->pluck('siswa_id')->unique())
            ->with('jurnal:id,tanggal')->get()
            ->groupBy('siswa_id')
            ->map(fn ($g) => $g->map(fn ($x) => $x->jurnal?->tanggal?->toDateString())->filter()->unique()->values());
        // Sakit dari buku tamu / penjemputan juga dihitung (mis. dijemput sakit setelah jam terakhir, jurnal belum terisi).
        foreach (\App\Models\IzinSiswa::where('jenis', 'sakit')->where('tahun_ajaran_id', $ta?->id)
            ->whereIn('siswa_id', $paginator->getCollection()->pluck('siswa_id')->unique())->get() as $iz) {
            $tgl = collect(\Carbon\CarbonPeriod::create($iz->tanggal_mulai, $iz->tanggal_selesai))->map(fn ($d) => $d->toDateString());
            $sakitTanggal[$iz->siswa_id] = collect($sakitTanggal->get($iz->siswa_id, []))->merge($tgl)->unique()->values();
        }
        $batasHari = KehadiranOtomatisService::batasHari();
        $sakitHari = (int) config('santoso.izin_sakit_hari', 2);

        $paginator->through(function (PresensiSiswa $p) use ($peta, $sakitTanggal, $batasHari, $sakitHari) {
            $j = $p->jurnal;

            return [
                'id' => $p->id,
                'tanggal' => $j->tanggal->toDateString(),
                'label_tanggal' => $j->tanggal->locale('id')->translatedFormat('d M Y'),
                'jam' => substr($j->jam_mulai, 0, 5).'-'.substr($j->jam_selesai, 0, 5),
                'mata_pelajaran' => $j->pembelajaran?->mataPelajaran?->nama ?? '-',
                'guru' => $j->guru?->user?->nama ?? '-',
                'siswa_id' => $p->siswa_id,
                'siswa_nama' => $p->siswa?->nama ?? '-',
                'siswa_nis' => $p->siswa?->nis ?? '-',
                'kelas' => $peta[$p->siswa_id] ?? '-',
                'status' => $p->status,
                'keterangan_guru' => $p->keterangan,
                'catatan_tatib' => $p->catatan_tatib,
                'dari_buku_tamu' => $p->izin_id !== null,
                'sisa_hari' => $p->status === 'tidak_masuk' ? max(0, $batasHari - (int) $j->tanggal->diffInDays(today(), false)) : null,
                'sakit_kemarin' => $p->status === 'tidak_masuk' && collect($sakitTanggal->get($p->siswa_id, []))->contains(
                    fn ($t) => $t < $j->tanggal->toDateString() && abs($j->tanggal->diffInDays(\Carbon\Carbon::parse($t))) <= $sakitHari + 1
                ),
            ];
        });

        $belum = PresensiSiswa::where('tahun_ajaran_id', $ta?->id)
            ->where('status_awal', 'tidak_masuk')
            ->where('status', 'tidak_masuk')
            ->count();

        return Inertia::render('Tatib/Kehadiran/Index', [
            'presensi' => $paginator,
            'filters' => ['dari' => $dari, 'sampai' => $sampai, 'status' => $status, 'kelas' => $kelasId, 'tingkat' => $tingkat, 'cari' => $cari],
            'batasHari' => $batasHari,
            'kelasList' => $ta ? $this->kelasService->kelasReguler($ta->id)->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama_kelas, 'tingkat' => (string) $k->tingkat])->values() : [],
            'belumDiverifikasi' => $belum,
        ]);
    }

    /** Unduh Excel rekap kehadiran siswa (semua kelas X, XI, XII, atau satu tingkat/rombel). */
    public function rekapUnduh(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $request->validate(['tingkat' => ['nullable', Rule::in(['10', '11', '12'])], 'kelas' => ['nullable', 'integer'], 'semester' => ['nullable', 'in:ganjil,genap,semua']]);

        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $semester = $request->query('semester', $ta->semester_aktif ?? 'ganjil');
        $kelas = $this->kelasService->kelasReguler($ta->id)
            ->when($request->query('kelas'), fn ($c, $k) => $c->where('id', (int) $k))
            ->when($request->query('tingkat') && ! $request->query('kelas'), fn ($c) => $c->filter(fn ($k) => (string) $k->tingkat === $request->query('tingkat')))
            ->sortBy('nama_kelas', SORT_NATURAL)->values();

        $rekap = app(\App\Services\Kesiswaan\RekapSiswaService::class);
        $baris = collect();

        foreach ($kelas as $k) {
            $siswa = $this->kelasService->siswaDiKelas('reguler', $k->id, $ta->id);
            $h = $rekap->kehadiran($siswa->pluck('id')->all(), $ta->id, $semester === 'semua' ? null : $semester);

            foreach ($siswa as $s) {
                $x = $h[$s->id];
                $baris->push([$k->nama_kelas, $s->nama, (string) $s->nis, $x['hadir'], $x['dispen'], $x['sakit'], $x['izin'], $x['alpa'], $x['total'], $x['persen'] === null ? '-' : $x['persen'].'%']);
            }
        }

        return \App\Support\ExcelDaftar::unduh('rekap-kehadiran-siswa.xlsx', 'Rekap Kehadiran Siswa', 'Tahun ajaran '.$ta->nama.' - '.($semester === 'semua' ? 'Satu tahun' : 'Semester '.$semester),
            ['Kelas', 'Nama', 'NIS', 'Hadir', 'Dispen', 'Sakit', 'Izin', 'Alpa', 'Total Pertemuan', '% Hadir'], $baris, 'Rekap Kehadiran');
    }

    public function update(Request $request, PresensiSiswa $presensi): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(PresensiSiswa::STATUS_TATIB)],
            'catatan_tatib' => ['nullable', 'string', 'max:255'],
        ]);

        abort_unless($presensi->status_awal === 'tidak_masuk', 422, 'Hanya kehadiran berstatus "tidak masuk" dari guru yang dapat diubah tatib.');

        $this->terapkan($presensi, $validated['status'], $validated['catatan_tatib'] ?? null);

        return back()->with('success', 'Status kehadiran diperbarui.');
    }

    public function massal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'exists:presensi_siswa,id'],
            'status' => ['required', Rule::in(PresensiSiswa::STATUS_TATIB)],
            'catatan_tatib' => ['nullable', 'string', 'max:255'],
        ]);

        $rows = PresensiSiswa::whereIn('id', $validated['ids'])->where('status_awal', 'tidak_masuk')->get();

        foreach ($rows as $row) {
            $this->terapkan($row, $validated['status'], $validated['catatan_tatib'] ?? null);
        }

        return back()->with('success', "{$rows->count()} data kehadiran diperbarui.");
    }

    private function terapkan(PresensiSiswa $presensi, string $status, ?string $catatan): void
    {
        $diverifikasi = $status !== 'tidak_masuk';

        $presensi->update([
            'status' => $status,
            'catatan_tatib' => $catatan,
            'diverifikasi_oleh' => $diverifikasi ? auth()->id() : null,
            'diverifikasi_at' => $diverifikasi ? now() : null,
        ]);
    }
}
