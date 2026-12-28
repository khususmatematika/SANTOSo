<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengaturanCetak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Pengaturan kop surat untuk semua cetakan (leger, rapor, jurnal mengajar). */
class KopSuratController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/KopSurat/Edit', [
            'kop' => [
                ...PengaturanCetak::instance()->only([
                    'logo_kop_path', 'kop_tinggi_logo', 'baris_pemerintah', 'baris_dinas',
                    'nama_sekolah', 'alamat_sekolah', 'kontak_sekolah',
                    'nama_penandatangan', 'nip_kepala_sekolah',
                ]),
                'gaya' => PengaturanCetak::instance()->gayaKop(),
            ],
        ]);
    }

    /** Menyajikan logo langsung dari penyimpanan (tidak bergantung pada `php artisan storage:link`). */
    public function logo(): BinaryFileResponse
    {
        $path = PengaturanCetak::instance()->logo_kop_path;
        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return response()->file(Storage::disk('public')->path($path), ['Cache-Control' => 'private, max-age=0, must-revalidate']);
    }

    public function update(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'baris_pemerintah' => ['nullable', 'string', 'max:150'],
            'baris_dinas' => ['nullable', 'string', 'max:150'],
            'nama_sekolah' => ['required', 'string', 'max:150'],
            'alamat_sekolah' => ['nullable', 'string', 'max:255'],
            'kontak_sekolah' => ['nullable', 'string', 'max:255'],
            'kop_tinggi_logo' => ['required', 'integer', 'min:30', 'max:120'],
            'nama_penandatangan' => ['nullable', 'string', 'max:150'],
            'nip_kepala_sekolah' => ['nullable', 'string', 'max:30'],
            'gaya' => ['required', 'array', 'size:5'],
            'gaya.*.ukuran' => ['required', 'integer', 'min:6', 'max:40'],
            'gaya.*.tebal' => ['required', 'boolean'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'hapus_logo' => ['nullable', 'boolean'],
        ], ['nama_sekolah.required' => 'Nama sekolah wajib diisi.']);

        $p = PengaturanCetak::instance();

        $data = collect($v)->only([
            'baris_pemerintah', 'baris_dinas', 'nama_sekolah', 'alamat_sekolah', 'kontak_sekolah', 'kop_tinggi_logo',
            'nama_penandatangan', 'nip_kepala_sekolah',
        ])->all();

        $data['kop_gaya'] = collect($v['gaya'])->map(fn ($g) => ['ukuran' => (int) $g['ukuran'], 'tebal' => (bool) $g['tebal']])->values()->all();

        if ($request->boolean('hapus_logo') && $p->logo_kop_path) {
            Storage::disk('public')->delete($p->logo_kop_path);
            $data['logo_kop_path'] = null;
        }

        if ($request->hasFile('logo')) {
            if ($p->logo_kop_path) {
                Storage::disk('public')->delete($p->logo_kop_path);
            }
            $data['logo_kop_path'] = $request->file('logo')->store('kop', 'public');
        }

        $p->update($data);

        return back()->with('success', 'Kop surat berhasil disimpan.');
    }
}
