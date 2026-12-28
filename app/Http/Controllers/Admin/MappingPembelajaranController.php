<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MataPelajaran;
use App\Models\MappingPembelajaran;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MappingPembelajaranController extends Controller
{
    public function index(Request $request): Response
    {
        $tingkat = $request->query('tingkat', '10');
        $tahunAjaranAktif = TahunAjaran::aktif();

        $mataPelajarans = MataPelajaran::orderBy('nama')->get();

        $existingMapping = MappingPembelajaran::where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->where('tingkat', $tingkat)
            ->get()
            ->keyBy('mata_pelajaran_id');

        $data = $mataPelajarans->map(fn (MataPelajaran $mp) => [
            'mata_pelajaran_id' => $mp->id,
            'nama_mapel' => $mp->nama,
            'kelompok' => $existingMapping->get($mp->id)?->kelompok ?? '',
            'nomor_urut' => $existingMapping->get($mp->id)?->nomor_urut,
        ]);

        return Inertia::render('Admin/MappingPembelajaran/Index', [
            'tingkat' => $tingkat,
            'data' => $data,
            'tahunAjaranAktif' => $tahunAjaranAktif,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        if (! $tahunAjaranAktif) {
            return back()->withErrors(['tahun_ajaran' => 'Belum ada tahun ajaran aktif.']);
        }

        $validated = $request->validate([
            'tingkat' => ['required', 'in:10,11,12'],
            'items' => ['required', 'array'],
            'items.*.mata_pelajaran_id' => ['required', 'exists:mata_pelajaran,id'],
            'items.*.kelompok' => ['nullable', 'string', 'max:100'],
            'items.*.nomor_urut' => ['nullable', 'integer', 'min:1'],
        ]);

        foreach ($validated['items'] as $item) {
            if (blank($item['kelompok'] ?? null) && blank($item['nomor_urut'] ?? null)) {
                continue;
            }

            MappingPembelajaran::updateOrCreate(
                [
                    'tahun_ajaran_id' => $tahunAjaranAktif->id,
                    'tingkat' => $validated['tingkat'],
                    'mata_pelajaran_id' => $item['mata_pelajaran_id'],
                ],
                [
                    'kelompok' => $item['kelompok'] ?? null,
                    'nomor_urut' => $item['nomor_urut'] ?? null,
                ]
            );
        }

        return back()->with('success', 'Mapping pembelajaran berhasil disimpan.');
    }
}
