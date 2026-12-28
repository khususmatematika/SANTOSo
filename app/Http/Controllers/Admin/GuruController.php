<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\MataPelajaran;
use App\Models\PengaturanSistem;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GuruController extends Controller
{
    public function index(): Response
    {
        // Pastikan setiap user dengan role "guru" punya baris di tabel guru
        User::role('guru')->get()->each(function (User $user) {
            Guru::firstOrCreate(['user_id' => $user->id]);
        });

        // NIP selalu mengikuti username: angka = NIP, nama = kosong.
        Guru::with('user')->get()->each(fn (Guru $g) => $g->sinkronNip());

        $tahunAjaranAktif = TahunAjaran::aktif();

        $gurus = Guru::with(['user', 'koordinatorMapel' => function ($query) use ($tahunAjaranAktif) {
            $query->where('tahun_ajaran_id', $tahunAjaranAktif?->id)->with('mataPelajaran');
        }])->get()->sortBy(fn (Guru $g) => mb_strtolower($g->user->nama))->values()->map(fn (Guru $g) => [
            'id' => $g->id,
            'nip' => $g->nip,
            'kode' => $g->kode,
            'nama' => $g->user->nama,
            'email' => $g->user->email,
            'koordinatorMapel' => $g->koordinatorMapel->map(fn ($km) => [
                'id' => $km->id,
                'mata_pelajaran_id' => $km->mata_pelajaran_id,
                'nama_mapel' => $km->mataPelajaran->nama,
            ]),
        ]);

        return Inertia::render('Admin/Guru/Index', [
            'gurus' => $gurus,
            'mataPelajarans' => MataPelajaran::orderBy('nama')->get(['id', 'nama']),
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'pengaturan' => PengaturanSistem::instance(),
        ]);
    }

    public function updateKode(Request $request, Guru $guru): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['nullable', 'integer', 'between:1,9999', Rule::unique('guru', 'kode')->ignore($guru->id)],
        ], [
            'kode.unique' => 'Kode tersebut sudah dipakai guru lain.',
        ]);

        $guru->update(['kode' => $validated['kode'] ?? null]);

        return back()->with('success', 'Kode guru diperbarui.');
    }
}
