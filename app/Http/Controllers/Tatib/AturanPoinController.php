<?php

namespace App\Http\Controllers\Tatib;

use App\Http\Controllers\Controller;
use App\Models\JenisPelanggaran;
use App\Models\PembinaanBk;
use App\Models\TingkatSp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AturanPoinController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Tatib/AturanPoin/Index', [
            'jenis' => JenisPelanggaran::withCount('pelanggaran')->orderBy('kode')->get()->map(fn (JenisPelanggaran $j) => [
                'id' => $j->id,
                'kode' => $j->kode,
                'nama' => $j->nama,
                'kategori' => $j->kategori,
                'poin' => $j->poin,
                'aktif' => $j->aktif,
                'dipakai' => $j->pelanggaran_count,
            ]),
            'sp' => TingkatSp::orderBy('ambang_poin')->get()->map(fn (TingkatSp $t) => [
                'id' => $t->id,
                'nama' => $t->nama,
                'ambang_poin' => $t->ambang_poin,
                'tindakan' => $t->tindakan,
            ]),
        ]);
    }

    public function storeJenis(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:jenis_pelanggaran,kode'],
            'nama' => ['required', 'string', 'max:255'],
            'kategori' => ['required', Rule::in(['ringan', 'sedang', 'berat'])],
            'poin' => ['required', 'integer', 'min:1', 'max:1000'],
            'aktif' => ['required', 'boolean'],
        ]);

        JenisPelanggaran::create($validated);

        return back()->with('success', 'Jenis pelanggaran ditambahkan.');
    }

    public function updateJenis(Request $request, JenisPelanggaran $jenis): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('jenis_pelanggaran', 'kode')->ignore($jenis->id)],
            'nama' => ['required', 'string', 'max:255'],
            'kategori' => ['required', Rule::in(['ringan', 'sedang', 'berat'])],
            'poin' => ['required', 'integer', 'min:1', 'max:1000'],
            'aktif' => ['required', 'boolean'],
        ]);

        // Catatan: poin pada pelanggaran yang sudah tercatat tidak ikut berubah (snapshot).
        $jenis->update($validated);

        return back()->with('success', 'Jenis pelanggaran diperbarui.');
    }

    public function destroyJenis(JenisPelanggaran $jenis): RedirectResponse
    {
        if ($jenis->pelanggaran()->exists()) {
            return back()->withErrors(['jenis' => 'Jenis pelanggaran sudah dipakai pada data siswa. Nonaktifkan saja, jangan dihapus.']);
        }

        $jenis->delete();

        return back()->with('success', 'Jenis pelanggaran dihapus.');
    }

    public function storeSp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'ambang_poin' => ['required', 'integer', 'min:1', 'max:100000', 'unique:tingkat_sp,ambang_poin'],
            'tindakan' => ['nullable', 'string', 'max:1000'],
        ]);

        TingkatSp::create($validated);

        return back()->with('success', 'Tingkat SP ditambahkan.');
    }

    public function updateSp(Request $request, TingkatSp $sp): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'ambang_poin' => ['required', 'integer', 'min:1', 'max:100000', Rule::unique('tingkat_sp', 'ambang_poin')->ignore($sp->id)],
            'tindakan' => ['nullable', 'string', 'max:1000'],
        ]);

        $sp->update($validated);

        return back()->with('success', 'Tingkat SP diperbarui.');
    }

    public function destroySp(TingkatSp $sp): RedirectResponse
    {
        if (PembinaanBk::where('tingkat_sp_id', $sp->id)->exists()) {
            return back()->withErrors(['sp' => 'Tingkat SP ini sudah memiliki catatan pembinaan BK sehingga tidak dapat dihapus.']);
        }

        $sp->delete();

        return back()->with('success', 'Tingkat SP dihapus.');
    }
}
