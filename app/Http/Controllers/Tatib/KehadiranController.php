<?php

namespace App\Http\Controllers\Tatib;

use App\Http\Controllers\Controller;
use App\Models\JurnalMengajar;
use App\Models\PresensiSiswa;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KehadiranController extends Controller
{
    public function __construct(private readonly KelasService $kelasService)
    {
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
        ]);

        $ta = TahunAjaran::aktif();
        $dari = $request->query('dari', today()->subDays(6)->toDateString());
        $sampai = $request->query('sampai', today()->toDateString());
        $status = $request->query('status', 'tidak_masuk');
        $kelasId = $request->query('kelas');
        $cari = trim((string) $request->query('cari', ''));

        $query = PresensiSiswa::with(['siswa', 'jurnal.pembelajaran.mataPelajaran', 'jurnal.pembelajaran.kelas', 'jurnal.guru.user'])
            ->where('tahun_ajaran_id', $ta?->id)
            ->where('status_awal', 'tidak_masuk')
            ->whereHas('jurnal', fn ($q) => $q->whereBetween('tanggal', [$dari, $sampai]))
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($kelasId, fn ($q) => $q->whereIn('siswa_id', $this->kelasService->idSiswaKelasReguler((int) $kelasId, $ta?->id ?? 0)))
            ->when($cari !== '', fn ($q) => $q->whereHas('siswa', fn ($s) => $s->where('nama', 'like', "%{$cari}%")->orWhere('nis', 'like', "%{$cari}%")))
            ->orderByDesc(
                JurnalMengajar::select('tanggal')->whereColumn('jurnal_mengajar.id', 'presensi_siswa.jurnal_mengajar_id')
            )
            ->orderBy('id');

        $paginator = $query->paginate(25)->withQueryString();

        $peta = $this->kelasService->petaKelasReguler($paginator->getCollection()->pluck('siswa_id')->unique()->all(), $ta?->id ?? 0);

        $paginator->through(function (PresensiSiswa $p) use ($peta) {
            $j = $p->jurnal;

            return [
                'id' => $p->id,
                'tanggal' => $j->tanggal->toDateString(),
                'label_tanggal' => $j->tanggal->locale('id')->translatedFormat('d M Y'),
                'jam' => substr($j->jam_mulai, 0, 5).'-'.substr($j->jam_selesai, 0, 5),
                'mata_pelajaran' => $j->pembelajaran?->mataPelajaran?->nama ?? '-',
                'guru' => $j->guru?->user?->nama ?? '-',
                'siswa_nama' => $p->siswa?->nama ?? '-',
                'siswa_nis' => $p->siswa?->nis ?? '-',
                'kelas' => $peta[$p->siswa_id] ?? '-',
                'status' => $p->status,
                'keterangan_guru' => $p->keterangan,
                'catatan_tatib' => $p->catatan_tatib,
                'dari_buku_tamu' => $p->izin_id !== null,
            ];
        });

        $belum = PresensiSiswa::where('tahun_ajaran_id', $ta?->id)
            ->where('status_awal', 'tidak_masuk')
            ->where('status', 'tidak_masuk')
            ->count();

        return Inertia::render('Tatib/Kehadiran/Index', [
            'presensi' => $paginator,
            'filters' => ['dari' => $dari, 'sampai' => $sampai, 'status' => $status, 'kelas' => $kelasId, 'cari' => $cari],
            'kelasList' => $ta ? $this->kelasService->kelasReguler($ta->id)->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama_kelas])->values() : [],
            'belumDiverifikasi' => $belum,
        ]);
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
