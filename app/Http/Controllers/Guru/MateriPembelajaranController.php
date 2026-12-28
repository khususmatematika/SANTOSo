<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\KoordinatorMapel;
use App\Models\MataPelajaran;
use App\Models\MateriPembelajaran;
use App\Models\Pembelajaran;
use App\Models\TahunAjaran;
use App\Models\TujuanPembelajaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Materi pembelajaran (dipilih guru saat mengisi jurnal) beserta Tujuan Pembelajaran (dipakai untuk nilai).
 * Satu materi memiliki satu atau lebih tujuan pembelajaran; semuanya dikelola koordinator mapel di halaman ini.
 */
class MateriPembelajaranController extends Controller
{
    public function index(): Response
    {
        $guru = auth()->user()->guru;
        $ta = TahunAjaran::aktif();

        $mapelIds = Pembelajaran::where('guru_id', $guru?->id)->where('tahun_ajaran_id', $ta?->id)->pluck('mata_pelajaran_id');
        $koordinator = KoordinatorMapel::where('guru_id', $guru?->id)->where('tahun_ajaran_id', $ta?->id)->pluck('mata_pelajaran_id');

        $mapel = MataPelajaran::whereIn('id', $mapelIds->merge($koordinator)->unique())
            ->orderBy('nama')
            ->get()
            ->map(fn (MataPelajaran $m) => [
                'id' => $m->id,
                'nama' => $m->nama,
                'is_koordinator' => $koordinator->contains($m->id),
                'jumlah' => MateriPembelajaran::where('mata_pelajaran_id', $m->id)->where('tahun_ajaran_id', $ta?->id)->count(),
                'jumlah_tp' => TujuanPembelajaran::where('mata_pelajaran_id', $m->id)->where('tahun_ajaran_id', $ta?->id)->count(),
            ]);

        return Inertia::render('Guru/Materi/Index', ['mataPelajarans' => $mapel]);
    }

    public function show(MataPelajaran $mataPelajaran): Response
    {
        $ta = TahunAjaran::aktif();
        $isKoordinator = $this->koordinator($mataPelajaran, $ta);
        abort_unless($isKoordinator || $this->mengampu($mataPelajaran, $ta), 403, 'Anda tidak mengampu mata pelajaran ini.');

        $materi = MateriPembelajaran::with('tujuan')
            ->where('mata_pelajaran_id', $mataPelajaran->id)
            ->where('tahun_ajaran_id', $ta?->id)
            ->orderBy('tingkat')
            ->orderByRaw("FIELD(kelas_type, 'reguler', 'pilihan')")
            ->orderBy('semester')
            ->orderBy('urutan')
            ->get();

        return Inertia::render('Guru/Materi/Show', [
            'mataPelajaran' => $mataPelajaran->only(['id', 'nama']),
            'materi' => $materi->map(fn (MateriPembelajaran $m) => [
                'id' => $m->id,
                'tingkat' => $m->tingkat,
                'kelas_type' => $m->kelas_type,
                'semester' => $m->semester,
                'judul' => $m->judul,
                'urutan' => $m->urutan,
                'tujuan' => $m->tujuan->map(fn (TujuanPembelajaran $t) => ['id' => $t->id, 'deskripsi' => $t->deskripsi])->values(),
            ])->values(),
            'tujuanLepas' => TujuanPembelajaran::where('mata_pelajaran_id', $mataPelajaran->id)
                ->where('tahun_ajaran_id', $ta?->id)
                ->whereNull('materi_pembelajaran_id')
                ->orderBy('tingkat')->orderBy('semester')->orderBy('urutan')
                ->get(['id', 'tingkat', 'kelas_type', 'semester', 'deskripsi']),
            'isKoordinator' => $isKoordinator,
            'tahunAjaranAktif' => $ta,
        ]);
    }

    public function store(Request $request, MataPelajaran $mataPelajaran): RedirectResponse
    {
        $ta = TahunAjaran::aktif();
        abort_unless($this->koordinator($mataPelajaran, $ta), 403, 'Hanya koordinator mapel yang dapat mengelola materi.');

        $v = $this->validasi($request);

        $urutan = (int) MateriPembelajaran::where('mata_pelajaran_id', $mataPelajaran->id)
            ->where('tahun_ajaran_id', $ta->id)
            ->where('tingkat', $v['tingkat'])
            ->where('kelas_type', $v['kelas_type'])
            ->where('semester', $v['semester'])
            ->max('urutan');

        MateriPembelajaran::create([
            ...$v,
            'mata_pelajaran_id' => $mataPelajaran->id,
            'tahun_ajaran_id' => $ta->id,
            'urutan' => $urutan + 1,
            'dibuat_oleh_guru_id' => auth()->user()->guru?->id,
        ]);

        return back()->with('success', 'Materi berhasil ditambahkan.');
    }

    public function update(Request $request, MataPelajaran $mataPelajaran, MateriPembelajaran $materi): RedirectResponse
    {
        abort_unless($this->koordinator($mataPelajaran, TahunAjaran::aktif()), 403, 'Hanya koordinator mapel yang dapat mengelola materi.');
        abort_unless($materi->mata_pelajaran_id === $mataPelajaran->id, 404);

        $materi->update($this->validasi($request));

        return back()->with('success', 'Materi berhasil diperbarui.');
    }

    public function destroy(MataPelajaran $mataPelajaran, MateriPembelajaran $materi): RedirectResponse
    {
        abort_unless($this->koordinator($mataPelajaran, TahunAjaran::aktif()), 403, 'Hanya koordinator mapel yang dapat mengelola materi.');
        abort_unless($materi->mata_pelajaran_id === $mataPelajaran->id, 404);

        $materi->delete();

        return back()->with('success', 'Materi berhasil dihapus.');
    }

    public function storeTujuan(Request $request, MataPelajaran $mataPelajaran, MateriPembelajaran $materi): RedirectResponse
    {
        $ta = TahunAjaran::aktif();
        abort_unless($this->koordinator($mataPelajaran, $ta), 403, 'Hanya koordinator mapel yang dapat mengelola tujuan pembelajaran.');
        abort_unless($materi->mata_pelajaran_id === $mataPelajaran->id, 404);

        $v = $request->validate(['deskripsi' => ['required', 'string', 'max:2000']], ['deskripsi.required' => 'Tujuan pembelajaran wajib diisi.']);

        // Urutan dihitung per mapel + tingkat + semester agar urutan di input nilai tetap konsisten.
        $urutan = (int) TujuanPembelajaran::where('mata_pelajaran_id', $mataPelajaran->id)
            ->where('tahun_ajaran_id', $materi->tahun_ajaran_id)
            ->where('tingkat', $materi->tingkat)
            ->where('semester', $materi->semester)
            ->max('urutan');

        TujuanPembelajaran::create([
            'tahun_ajaran_id' => $materi->tahun_ajaran_id,
            'mata_pelajaran_id' => $mataPelajaran->id,
            'materi_pembelajaran_id' => $materi->id,
            'tingkat' => $materi->tingkat,
            'kelas_type' => $materi->kelas_type,
            'semester' => $materi->semester,
            'fase' => TujuanPembelajaran::hitungFase((string) $materi->tingkat, $materi->kelas_type),
            'deskripsi' => trim($v['deskripsi']),
            'urutan' => $urutan + 1,
            'dibuat_oleh_guru_id' => auth()->user()->guru?->id,
        ]);

        return back()->with('success', 'Tujuan pembelajaran ditambahkan pada materi.');
    }

    public function updateTujuan(Request $request, MataPelajaran $mataPelajaran, TujuanPembelajaran $tujuan): RedirectResponse
    {
        abort_unless($this->koordinator($mataPelajaran, TahunAjaran::aktif()), 403, 'Hanya koordinator mapel yang dapat mengelola tujuan pembelajaran.');
        abort_unless($tujuan->mata_pelajaran_id === $mataPelajaran->id, 404);

        $v = $request->validate(['deskripsi' => ['required', 'string', 'max:2000']], ['deskripsi.required' => 'Tujuan pembelajaran wajib diisi.']);
        $tujuan->update(['deskripsi' => trim($v['deskripsi'])]);

        return back()->with('success', 'Tujuan pembelajaran diperbarui.');
    }

    public function destroyTujuan(MataPelajaran $mataPelajaran, TujuanPembelajaran $tujuan): RedirectResponse
    {
        abort_unless($this->koordinator($mataPelajaran, TahunAjaran::aktif()), 403, 'Hanya koordinator mapel yang dapat mengelola tujuan pembelajaran.');
        abort_unless($tujuan->mata_pelajaran_id === $mataPelajaran->id, 404);

        $tujuan->delete();

        return back()->with('success', 'Tujuan pembelajaran dihapus.');
    }

    /** Kaitkan tujuan pembelajaran lama (belum punya materi) ke sebuah materi yang sejenis. */
    public function kaitkanTujuan(Request $request, MataPelajaran $mataPelajaran, TujuanPembelajaran $tujuan): RedirectResponse
    {
        abort_unless($this->koordinator($mataPelajaran, TahunAjaran::aktif()), 403, 'Hanya koordinator mapel yang dapat mengelola tujuan pembelajaran.');
        abort_unless($tujuan->mata_pelajaran_id === $mataPelajaran->id, 404);

        $v = $request->validate(['materi_pembelajaran_id' => ['required', 'integer']], ['materi_pembelajaran_id.required' => 'Pilih materi.']);

        $materi = MateriPembelajaran::where('id', $v['materi_pembelajaran_id'])
            ->where('mata_pelajaran_id', $mataPelajaran->id)
            ->where('tahun_ajaran_id', $tujuan->tahun_ajaran_id)
            ->where('tingkat', $tujuan->tingkat)
            ->where('kelas_type', $tujuan->kelas_type)
            ->where('semester', $tujuan->semester)
            ->first();

        if (! $materi) {
            return back()->withErrors(['kaitkan' => 'Materi harus sejenis (tingkat, jenis kelas, dan semester yang sama).']);
        }

        $tujuan->update(['materi_pembelajaran_id' => $materi->id]);

        return back()->with('success', 'Tujuan pembelajaran dikaitkan ke materi.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'tingkat' => ['required', Rule::in(['10', '11', '12'])],
            'kelas_type' => ['required', Rule::in(['reguler', 'pilihan'])],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'judul' => ['required', 'string', 'max:500'],
        ], ['judul.required' => 'Materi wajib diisi.']);
    }

    private function koordinator(MataPelajaran $m, ?TahunAjaran $ta): bool
    {
        return KoordinatorMapel::where('guru_id', auth()->user()->guru?->id)
            ->where('mata_pelajaran_id', $m->id)
            ->where('tahun_ajaran_id', $ta?->id)
            ->exists();
    }

    private function mengampu(MataPelajaran $m, ?TahunAjaran $ta): bool
    {
        return Pembelajaran::where('guru_id', auth()->user()->guru?->id)
            ->where('mata_pelajaran_id', $m->id)
            ->where('tahun_ajaran_id', $ta?->id)
            ->exists();
    }
}
