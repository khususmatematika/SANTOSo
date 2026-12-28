<?php

namespace App\Http\Controllers\Bersama;

use App\Http\Controllers\Controller;
use App\Models\KelasReguler;
use App\Models\PanggilanSiswa;
use App\Services\Akademik\KelasService;
use Illuminate\Http\JsonResponse;

class KelasSiswaController extends Controller
{
    /** Daftar siswa aktif satu kelas reguler (JSON) untuk pemilih "klik kelas -> klik siswa". */
    public function show(KelasReguler $kelasReguler, KelasService $kelasService): JsonResponse
    {
        $siswa = $kelasService->siswaDiKelas('reguler', $kelasReguler->id, $kelasReguler->tahun_ajaran_id);

        $dipanggil = PanggilanSiswa::where('status', 'dipanggil')
            ->whereIn('siswa_id', $siswa->pluck('id'))
            ->pluck('siswa_id')
            ->all();

        return response()->json([
            'kelas' => ['id' => $kelasReguler->id, 'nama' => $kelasReguler->nama_kelas],
            'siswa' => $siswa->map(fn ($s) => [
                'id' => $s->id,
                'nama' => $s->nama,
                'nis' => $s->nis,
                'jenis_kelamin' => $s->jenis_kelamin,
                'sedang_dipanggil' => in_array($s->id, $dipanggil, true),
            ])->values(),
        ]);
    }
}
