<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTahunAjaranRequest;
use App\Http\Requests\Admin\UpdateTahunAjaranRequest;
use App\Models\TahunAjaran;
use App\Services\TahunAjaran\TahunAjaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TahunAjaranController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', TahunAjaran::class);

        return Inertia::render('Admin/TahunAjaran/Index', [
            'tahunAjarans' => TahunAjaran::orderByDesc('tanggal_mulai')->get(),
        ]);
    }

    public function store(StoreTahunAjaranRequest $request): RedirectResponse
    {
        TahunAjaran::create([
            ...$request->validated(),
            'status' => 'draft',
        ]);

        return back()->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function update(UpdateTahunAjaranRequest $request, TahunAjaran $tahunAjaran): RedirectResponse
    {
        $this->authorize('update', $tahunAjaran);

        $tahunAjaran->update($request->validated());

        return back()->with('success', 'Tahun ajaran berhasil diperbarui.');
    }

    public function destroy(TahunAjaran $tahunAjaran): RedirectResponse
    {
        $this->authorize('delete', $tahunAjaran);

        if ($tahunAjaran->status !== 'draft') {
            return back()->withErrors([
                'tahun_ajaran' => 'Hanya tahun ajaran berstatus draft yang dapat dihapus.',
            ]);
        }

        $tahunAjaran->delete();

        return back()->with('success', 'Tahun ajaran berhasil dihapus.');
    }

    public function aktifkan(Request $request, TahunAjaran $tahunAjaran, TahunAjaranService $service): RedirectResponse
    {
        $this->authorize('update', $tahunAjaran);

        $validated = $request->validate([
            'semester_aktif' => ['required', 'in:ganjil,genap'],
        ]);

        $hasilRollover = $service->aktifkan($tahunAjaran, $validated['semester_aktif']);

        $pesan = "Tahun ajaran \"{$tahunAjaran->nama}\" berhasil diaktifkan.";

        if ($hasilRollover['lulus'] > 0 || $hasilRollover['naik_tingkat'] > 0) {
            $pesan .= " {$hasilRollover['lulus']} siswa ditandai lulus, {$hasilRollover['naik_tingkat']} siswa siap naik tingkat"
                . ' (masukkan ke kelas baru lewat menu Data Kelas > Import Anggota).';
        }

        return back()->with('success', $pesan);
    }

    public function gantiSemester(Request $request, TahunAjaran $tahunAjaran, TahunAjaranService $service): RedirectResponse
    {
        $this->authorize('update', $tahunAjaran);

        $validated = $request->validate([
            'semester_aktif' => ['required', 'in:ganjil,genap'],
        ]);

        abort_unless($tahunAjaran->status === 'aktif', 422, 'Hanya tahun ajaran aktif yang bisa diganti semesternya.');

        $service->gantiSemester($tahunAjaran, $validated['semester_aktif']);

        return back()->with('success', "Semester tahun ajaran \"{$tahunAjaran->nama}\" berhasil diganti ke {$validated['semester_aktif']}.");
    }
}
