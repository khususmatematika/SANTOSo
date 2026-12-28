<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\KoordinatorMapel;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KoordinatorMapelController extends Controller
{
    public function store(Request $request, Guru $guru): RedirectResponse
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        if (! $tahunAjaranAktif) {
            return back()->withErrors(['tahun_ajaran' => 'Belum ada tahun ajaran aktif.']);
        }

        $validated = $request->validate([
            'mata_pelajaran_id' => ['required', 'exists:mata_pelajaran,id'],
        ]);

        KoordinatorMapel::firstOrCreate([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $validated['mata_pelajaran_id'],
            'tahun_ajaran_id' => $tahunAjaranAktif->id,
        ]);

        return back()->with('success', 'Koordinator mapel berhasil ditetapkan.');
    }

    public function destroy(KoordinatorMapel $koordinatorMapel): RedirectResponse
    {
        $koordinatorMapel->delete();

        return back()->with('success', 'Penetapan koordinator mapel dihapus.');
    }
}
