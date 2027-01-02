<?php

namespace App\Http\Controllers;

use App\Models\ModulAjar;
use App\Models\PrestasiSiswa;
use App\Models\Rpp;
use App\Models\Siswa;
use App\Models\TugasPengganti;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Berkas unggahan disimpan privat; hanya bisa dibuka setelah login dan sesuai hak akses. */
class BerkasController extends Controller
{
    private const PENGELOLA = ['admin', 'admin_kurikulum', 'admin_kesiswaan', 'kepala_sekolah'];

    public function rpp(Request $request, Rpp $rpp): StreamedResponse
    {
        abort_unless($request->user()->hasAnyRole(array_merge(self::PENGELOLA, ['guru'])), 403);

        return $this->kirim($rpp->file_path, $rpp->file_nama);
    }

    public function modul(Request $request, ModulAjar $modul): StreamedResponse
    {
        // Modul ajar juga ditampilkan kepada siswa/orang tua di portal.
        abort_unless($request->user()->hasAnyRole(array_merge(self::PENGELOLA, ['guru', 'siswa', 'orang_tua'])), 403);

        return $this->kirim($modul->file_path, $modul->file_nama);
    }

    public function tugas(Request $request, TugasPengganti $tugas): StreamedResponse
    {
        // Guru, piket, pengelola, dan siswa/orang tua (tugas pengganti ditampilkan di portal kelasnya).
        abort_unless($request->user()->hasAnyRole(array_merge(self::PENGELOLA, ['guru', 'piket', 'siswa', 'orang_tua'])), 403);

        return $this->kirim($tugas->lampiran_path, $tugas->lampiran_nama);
    }

    public function piagam(Request $request, PrestasiSiswa $prestasi): StreamedResponse
    {
        $user = $request->user();

        if ($user->hasAnyRole(array_merge(self::PENGELOLA, ['guru', 'tatib', 'bk']))) {
            return $this->kirim($prestasi->piagam_path, $prestasi->piagam_nama);
        }

        // Siswa: miliknya sendiri. Orang tua: anaknya.
        $milikSendiri = Siswa::where('id', $prestasi->siswa_id)->where('user_id', $user->id)->exists();
        $anak = $user->hasRole('orang_tua')
            && $user->anak()->where('siswa.id', $prestasi->siswa_id)->exists();

        abort_unless($milikSendiri || $anak, 403);

        return $this->kirim($prestasi->piagam_path, $prestasi->piagam_nama);
    }

    private function kirim(?string $path, ?string $nama): StreamedResponse
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $nama = preg_replace('/[^A-Za-z0-9._ -]+/', '_', (string) ($nama ?: basename($path)));

        return Storage::disk('local')->response($path, $nama, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }
}
