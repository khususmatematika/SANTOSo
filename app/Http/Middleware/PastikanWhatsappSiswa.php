<?php

namespace App\Http\Middleware;

use App\Models\Siswa;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun siswa wajib mengganti password, mengisi WhatsApp, jenis kelamin dan mengonfirmasi agama pada login pertama.
 * Orang tua tidak dikenai kewajiban ini.
 */
class PastikanWhatsappSiswa
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Admin yang sedang beralih akun tidak dipaksa mengisi data siswa.
        if ($request->session()->has('beralih_akun_admin_id')) {
            return $next($request);
        }

        if ($user && $user->hasRole('siswa')) {
            $belumIsi = $user->must_change_password
                || Siswa::where('user_id', $user->id)
                    ->where(fn ($q) => $q->whereNull('no_whatsapp')
                        ->orWhereNull('jenis_kelamin')
                        ->orWhereNull('profil_dikonfirmasi_at'))
                    ->exists();

            if ($belumIsi) {
                return redirect()->route('portal.lengkapi-data');
            }
        }

        return $next($request);
    }
}
