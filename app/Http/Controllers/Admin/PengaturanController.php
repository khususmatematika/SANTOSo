<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengaturanSistem;
use Illuminate\Http\RedirectResponse;

class PengaturanController extends Controller
{
    public function toggleIzinLihatNilaiGuruLain(): RedirectResponse
    {
        $pengaturan = PengaturanSistem::instance();

        $pengaturan->update([
            'boleh_lihat_nilai_guru_lain' => ! $pengaturan->boleh_lihat_nilai_guru_lain,
        ]);

        return back()->with('success', 'Pengaturan izin lihat nilai guru lain diperbarui.');
    }
}
