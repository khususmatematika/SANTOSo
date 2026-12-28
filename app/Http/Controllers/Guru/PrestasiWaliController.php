<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\PrestasiSiswa;
use App\Models\TahunAjaran;
use App\Services\Kesiswaan\PrestasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Wali kelas memverifikasi prestasi siswa di kelasnya. */
class PrestasiWaliController extends Controller
{
    public function __construct(private readonly PrestasiService $layanan)
    {
    }

    public function index(Request $request): Response
    {
        $ta = TahunAjaran::aktif();
        $ids = $this->idSiswa($ta);

        $semua = PrestasiSiswa::with('siswa')
            ->where('tahun_ajaran_id', $ta?->id)
            ->whereIn('siswa_id', $ids ?: [0])
            ->latest()
            ->get();

        return Inertia::render('Guru/Prestasi/Index', [
            'menunggu' => $semua->where('status', 'menunggu_wali')->map->ringkas()->values(),
            'riwayat' => $semua->where('status', '!=', 'menunggu_wali')->map->ringkas()->values(),
            'tahunAjaran' => $ta,
        ]);
    }

    public function verifikasi(Request $request, PrestasiSiswa $prestasi): RedirectResponse
    {
        $ta = TahunAjaran::aktif();
        abort_unless(in_array($prestasi->siswa_id, $this->idSiswa($ta), true), 403, 'Siswa ini bukan di kelas perwalian Anda.');
        abort_unless($prestasi->status === 'menunggu_wali', 422, 'Prestasi ini sudah diverifikasi.');

        $v = $request->validate([
            'keputusan' => ['required', 'in:setuju,tolak'],
            'catatan' => ['nullable', 'required_if:keputusan,tolak', 'string', 'max:500'],
        ], ['catatan.required_if' => 'Alasan penolakan wajib diisi.']);

        $setuju = $v['keputusan'] === 'setuju';

        $prestasi->update([
            // Bila siswa mengajukan pemakaian poin, diteruskan ke tatib; bila tidak, selesai di wali kelas.
            'status' => ! $setuju ? 'ditolak_wali' : ($prestasi->gunakan_poin ? 'menunggu_tatib' : 'disetujui_wali'),
            'catatan_wali' => $v['catatan'] ?? null,
            'diverifikasi_wali_oleh' => $request->user()->id,
            'diverifikasi_wali_at' => now(),
        ]);

        return back()->with('success', $setuju
            ? ($prestasi->gunakan_poin ? 'Prestasi diverifikasi dan diteruskan ke tatib.' : 'Prestasi diverifikasi.')
            : 'Prestasi ditolak.');
    }

    /** @return array<int, int> */
    private function idSiswa(?TahunAjaran $ta): array
    {
        return $ta ? $this->layanan->idSiswaWali(auth()->user()->guru, $ta->id) : [];
    }
}
