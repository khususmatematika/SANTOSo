<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\StoreTujuanPembelajaranRequest;
use App\Http\Requests\Guru\UpdateTujuanPembelajaranRequest;
use App\Models\KoordinatorMapel;
use App\Models\MataPelajaran;
use App\Models\Pembelajaran;
use App\Models\TahunAjaran;
use App\Models\TujuanPembelajaran;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TujuanPembelajaranController extends Controller
{
    public function index(): Response
    {
        $guru = auth()->user()->guru;
        $tahunAjaranAktif = TahunAjaran::aktif();

        $mapelIds = Pembelajaran::where('guru_id', $guru?->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->pluck('mata_pelajaran_id')
            ->unique();

        $koordinatorMapelIds = KoordinatorMapel::where('guru_id', $guru?->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->pluck('mata_pelajaran_id')
            ->toArray();

        $mataPelajarans = MataPelajaran::whereIn('id', $mapelIds)
            ->orderBy('nama')
            ->get()
            ->map(fn (MataPelajaran $mp) => [
                'id' => $mp->id,
                'nama' => $mp->nama,
                'is_koordinator' => in_array($mp->id, $koordinatorMapelIds, true),
            ]);

        return Inertia::render('Guru/TujuanPembelajaran/Index', [
            'mataPelajarans' => $mataPelajarans,
        ]);
    }

    public function show(MataPelajaran $mataPelajaran): Response
    {
        $guru = auth()->user()->guru;
        $tahunAjaranAktif = TahunAjaran::aktif();

        $isKoordinator = KoordinatorMapel::where('guru_id', $guru?->id)
            ->where('mata_pelajaran_id', $mataPelajaran->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->exists();

        $mengampu = Pembelajaran::where('guru_id', $guru?->id)
            ->where('mata_pelajaran_id', $mataPelajaran->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->exists();

        abort_unless($isKoordinator || $mengampu, 403, 'Anda tidak mengampu mata pelajaran ini.');

        $tujuanPembelajarans = TujuanPembelajaran::where('mata_pelajaran_id', $mataPelajaran->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->orderBy('tingkat')
            ->orderByRaw("FIELD(kelas_type, 'reguler', 'pilihan')")
            ->orderBy('semester')
            ->orderBy('urutan')
            ->get();

        return Inertia::render('Guru/TujuanPembelajaran/Show', [
            'mataPelajaran' => $mataPelajaran->only(['id', 'nama']),
            'tujuanPembelajarans' => $tujuanPembelajarans,
            'isKoordinator' => $isKoordinator,
            'tahunAjaranAktif' => $tahunAjaranAktif,
        ]);
    }

    public function store(StoreTujuanPembelajaranRequest $request, MataPelajaran $mataPelajaran): RedirectResponse
    {
        $this->authorizeKoordinator($mataPelajaran);

        $tahunAjaranAktif = TahunAjaran::aktif();
        $guru = auth()->user()->guru;
        $validated = $request->validated();

        $urutanTerakhir = TujuanPembelajaran::where('mata_pelajaran_id', $mataPelajaran->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
            ->where('tingkat', $validated['tingkat'])
            ->where('semester', $validated['semester'])
            ->max('urutan');

        TujuanPembelajaran::create([
            ...$validated,
            'mata_pelajaran_id' => $mataPelajaran->id,
            'tahun_ajaran_id' => $tahunAjaranAktif->id,
            'fase' => TujuanPembelajaran::hitungFase($validated['tingkat'], $validated['kelas_type']),
            'dibuat_oleh_guru_id' => $guru->id,
            'urutan' => ($urutanTerakhir ?? 0) + 1,
        ]);

        return back()->with('success', 'Tujuan Pembelajaran berhasil ditambahkan.');
    }

    public function update(UpdateTujuanPembelajaranRequest $request, MataPelajaran $mataPelajaran, TujuanPembelajaran $tujuanPembelajaran): RedirectResponse
    {
        $this->authorizeKoordinator($mataPelajaran);
        abort_unless($tujuanPembelajaran->mata_pelajaran_id === $mataPelajaran->id, 404);

        $validated = $request->validated();
        $validated['fase'] = TujuanPembelajaran::hitungFase($validated['tingkat'], $validated['kelas_type']);

        $tujuanPembelajaran->update($validated);

        return back()->with('success', 'Tujuan Pembelajaran berhasil diperbarui.');
    }

    public function destroy(MataPelajaran $mataPelajaran, TujuanPembelajaran $tujuanPembelajaran): RedirectResponse
    {
        $this->authorizeKoordinator($mataPelajaran);
        abort_unless($tujuanPembelajaran->mata_pelajaran_id === $mataPelajaran->id, 404);

        $tujuanPembelajaran->delete();

        return back()->with('success', 'Tujuan Pembelajaran berhasil dihapus.');
    }

    private function authorizeKoordinator(MataPelajaran $mataPelajaran): void
    {
        $guru = auth()->user()->guru;
        $tahunAjaranAktif = TahunAjaran::aktif();

        $isKoordinator = KoordinatorMapel::where('guru_id', $guru?->id)
            ->where('mata_pelajaran_id', $mataPelajaran->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->exists();

        abort_unless($isKoordinator, 403, 'Hanya koordinator mapel yang dapat mengelola Tujuan Pembelajaran.');
    }
}
