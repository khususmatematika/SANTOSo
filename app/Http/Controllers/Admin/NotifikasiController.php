<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\Nilai;
use App\Models\NotifikasiLog;
use App\Models\Pembelajaran;
use App\Models\PengaturanSistem;
use App\Models\TahunAjaran;
use App\Services\Notifikasi\PengingatGuruService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotifikasiController extends Controller
{
    public function index(): Response
    {
        $tahunAjaranAktif = TahunAjaran::aktif();
        $pengaturan = PengaturanSistem::instance();

        $gurus = Guru::with('user')->get()->map(function (Guru $g) use ($tahunAjaranAktif) {
            $progress = $this->hitungProgress($g, $tahunAjaranAktif);

            $terakhirDikirim = NotifikasiLog::where('guru_id', $g->id)
                ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
                ->latest('dikirim_pada')
                ->first();

            return [
                'id' => $g->id,
                'nama' => $g->user->nama,
                'email' => $g->user->email,
                'progress' => $progress,
                'terakhir_dikirim' => $terakhirDikirim?->dikirim_pada?->diffForHumans(),
            ];
        })->sortBy('nama')->values();

        return Inertia::render('Admin/Notifikasi/Index', [
            'gurus' => $gurus,
            'ambangBatas' => $pengaturan->ambang_batas_notifikasi,
        ]);
    }

    public function updateAmbangBatas(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ambang_batas_notifikasi' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $pengaturan = PengaturanSistem::instance();
        $pengaturan->update($validated);

        return back()->with('success', 'Ambang batas notifikasi berhasil diperbarui.');
    }

    public function kirim(Request $request, PengingatGuruService $service): RedirectResponse
    {
        $validated = $request->validate([
            'guru_ids' => ['required', 'array', 'min:1'],
            'guru_ids.*' => ['exists:guru,id'],
        ]);

        $tahunAjaranAktif = TahunAjaran::aktif();

        foreach ($validated['guru_ids'] as $guruId) {
            $guru = Guru::find($guruId);
            $progress = $this->hitungProgress($guru, $tahunAjaranAktif);
            $service->kirim($guru, $progress);
        }

        return back()->with('success', 'Notifikasi berhasil dikirim.');
    }

    private function hitungProgress(Guru $guru, ?TahunAjaran $tahunAjaranAktif): int
    {
        $pembelajarans = Pembelajaran::where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->where('semester', $tahunAjaranAktif?->semester_aktif)
            ->get();

        $total = 0;
        $lengkap = 0;

        foreach ($pembelajarans as $p) {
            $total += AnggotaKelas::where('kelas_type', $p->kelas_type)
                ->where('kelas_id', $p->kelas_id)
                ->where('tahun_ajaran_id', $p->tahun_ajaran_id)
                ->count();

            $lengkap += Nilai::where('pembelajaran_id', $p->id)
                ->where('status', 'lengkap')
                ->count();
        }

        return $total > 0 ? (int) round($lengkap / $total * 100) : 0;
    }
}
