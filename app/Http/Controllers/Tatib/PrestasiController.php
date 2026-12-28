<?php

namespace App\Http\Controllers\Tatib;

use App\Http\Controllers\Controller;
use App\Models\PoinPrestasi;
use App\Models\PrestasiSiswa;
use App\Models\TahunAjaran;
use App\Services\Kesiswaan\PrestasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Tatib memutuskan pemakaian prestasi sebagai pengurang poin pelanggaran, dan mengatur poin per tingkat. */
class PrestasiController extends Controller
{
    public function index(PrestasiService $layanan): Response
    {
        $ta = TahunAjaran::aktif();

        $semua = PrestasiSiswa::with('siswa')
            ->where('tahun_ajaran_id', $ta?->id)
            ->whereIn('status', ['menunggu_tatib', 'poin_disetujui', 'poin_ditolak'])
            ->latest()
            ->get();

        return Inertia::render('Tatib/Prestasi/Index', [
            'menunggu' => $semua->where('status', 'menunggu_tatib')->map->ringkas()->values(),
            'riwayat' => $semua->where('status', '!=', 'menunggu_tatib')->map->ringkas()->values(),
            'matriks' => $layanan->matriksPoin(),
            'opsi' => ['tingkat' => PrestasiSiswa::TINGKAT, 'jenis' => PrestasiSiswa::JENIS],
            'tahunAjaran' => $ta,
        ]);
    }

    public function putuskan(Request $request, PrestasiSiswa $prestasi): RedirectResponse
    {
        abort_unless($prestasi->status === 'menunggu_tatib', 422, 'Prestasi ini sudah diputuskan.');

        $v = $request->validate([
            'keputusan' => ['required', 'in:setuju,tolak'],
            'poin' => ['nullable', 'required_if:keputusan,setuju', 'integer', 'min:1', 'max:500'],
            'catatan' => ['nullable', 'required_if:keputusan,tolak', 'string', 'max:500'],
        ], [
            'poin.required_if' => 'Isi poin prestasi yang diterapkan.',
            'catatan.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

        $setuju = $v['keputusan'] === 'setuju';

        $prestasi->update([
            'status' => $setuju ? 'poin_disetujui' : 'poin_ditolak',
            'poin_diterapkan' => $setuju ? (int) $v['poin'] : 0,
            'catatan_tatib' => $v['catatan'] ?? null,
            'diputuskan_tatib_oleh' => $request->user()->id,
            'diputuskan_tatib_at' => now(),
        ]);

        return back()->with('success', $setuju ? 'Poin prestasi diterapkan sebagai pengurang poin pelanggaran.' : 'Pemakaian poin ditolak.');
    }

    /** Batalkan keputusan poin yang sudah disetujui (mis. salah input); kembali ke antrean. */
    public function batalkan(PrestasiSiswa $prestasi): RedirectResponse
    {
        abort_unless(in_array($prestasi->status, ['poin_disetujui', 'poin_ditolak'], true), 422);

        $prestasi->update([
            'status' => 'menunggu_tatib',
            'poin_diterapkan' => 0,
            'diputuskan_tatib_oleh' => null,
            'diputuskan_tatib_at' => null,
            'catatan_tatib' => null,
        ]);

        return back()->with('success', 'Keputusan dibatalkan; prestasi kembali ke antrean.');
    }

    public function simpanAturan(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'poin' => ['required', 'array'],
            'poin.*.*' => ['required', 'integer', 'min:0', 'max:500'],
        ]);

        foreach (array_keys(PrestasiSiswa::TINGKAT) as $tingkat) {
            foreach (array_keys(PrestasiSiswa::JENIS) as $jenis) {
                if (isset($v['poin'][$tingkat][$jenis])) {
                    PoinPrestasi::updateOrCreate(['tingkat' => $tingkat, 'jenis' => $jenis], ['poin' => (int) $v['poin'][$tingkat][$jenis]]);
                }
            }
        }

        return back()->with('success', 'Aturan poin prestasi disimpan.');
    }
}
