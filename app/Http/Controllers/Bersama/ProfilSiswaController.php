<?php

namespace App\Http\Controllers\Bersama;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Services\Eligible\EligiblePrestasiService;
use App\Services\Eligible\EligibleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Profil siswa: capaian nilai tiap semester beserta grafik (BK, admin, kepala sekolah, wali kelas untuk siswanya). */
class ProfilSiswaController extends Controller
{
    public function __construct(private readonly EligiblePrestasiService $svc, private readonly EligibleService $elig)
    {
    }

    public function index(Request $request): Response
    {
        $akses = $this->elig->akses($request->user());
        $semua = $akses['semua'];
        abort_unless($semua || collect($akses['murid'] ?? [])->contains(fn ($m) => $m['all']), 403, 'Profil siswa hanya untuk BK, admin, kepala sekolah, dan wali kelas.');

        $profil = null;
        if ($request->filled('siswa')) {
            $siswa = Siswa::findOrFail((int) $request->query('siswa'));
            abort_unless($this->svc->bolehLihat($request->user(), $siswa->id), 403, 'Siswa ini bukan siswa kelas perwalian Anda.');
            $profil = $this->svc->profil($siswa);
        }

        // Wali kelas langsung melihat daftar siswa kelasnya.
        $daftar = [];
        if (! $semua) {
            $ids = collect($akses['murid'])->filter(fn ($m) => $m['all'])->keys()->all();
            foreach (['X', 'XI', 'XII'] as $l) {
                foreach ($this->elig->siswaLevel($l) as $s) {
                    if (in_array($s['id'], $ids, true)) {
                        $daftar[] = ['id' => $s['id'], 'nama' => $s['nama'], 'nis' => $s['nis'], 'kelas' => $s['kelas']];
                    }
                }
            }
            usort($daftar, fn ($a, $b) => strnatcasecmp($a['kelas'], $b['kelas']) ?: strnatcasecmp($a['nama'], $b['nama']));
        }

        return Inertia::render('ProfilSiswa/Index', ['profil' => $profil, 'daftar' => $daftar, 'semua' => $semua]);
    }

    public function cari(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasAnyRole(['bk', 'admin', 'admin_kurikulum', 'admin_kesiswaan', 'kepala_sekolah']), 403);

        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $hasil = Siswa::where('status', 'aktif')
            ->where(fn ($w) => $w->where('nama', 'like', "%$q%")->orWhere('nis', 'like', "%$q%")->orWhere('nisn', 'like', "%$q%"))
            ->orderBy('nama')->limit(20)->get(['id', 'nama', 'nis']);

        $peta = [];
        foreach (['X', 'XI', 'XII'] as $l) {
            foreach ($this->elig->siswaLevel($l) as $s) {
                $peta[$s['id']] = $s['kelas'];
            }
        }

        return response()->json($hasil->map(fn ($s) => ['id' => $s->id, 'nama' => $s->nama, 'nis' => $s->nis, 'kelas' => $peta[$s->id] ?? '-']));
    }
}
