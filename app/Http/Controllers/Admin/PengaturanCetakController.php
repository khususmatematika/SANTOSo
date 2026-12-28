<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengaturanCetak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PengaturanCetakController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/PengaturanCetak/Edit', [
            'pengaturan' => PengaturanCetak::instance(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'template_desain' => ['required', Rule::in(['default', 'elegan'])],
            'nama_penandatangan' => ['nullable', 'string', 'max:150'],
            'jabatan_penandatangan' => ['nullable', 'string', 'max:150'],
            'nip_kepala_sekolah' => ['nullable', 'string', 'max:30'],
            'kota_penerbitan' => ['nullable', 'string', 'max:100'],
            'tanggal_rapor' => ['nullable', 'date'],
        ]);

        $pengaturan = PengaturanCetak::instance();

        $data = [
            'template_desain' => $validated['template_desain'],
            'nama_penandatangan' => $validated['nama_penandatangan'] ?? null,
            'jabatan_penandatangan' => $validated['jabatan_penandatangan'] ?? null,
            'nip_kepala_sekolah' => $validated['nip_kepala_sekolah'] ?? null,
            'kota_penerbitan' => $validated['kota_penerbitan'] ?? null,
            'tanggal_rapor' => $validated['tanggal_rapor'] ?? null,
        ];

        $pengaturan->update($data);

        return back()->with('success', 'Pengaturan cetak berhasil disimpan.');
    }
}
