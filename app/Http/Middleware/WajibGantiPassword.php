<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengguna yang akunnya baru dibuat (atau kata sandinya diatur ulang admin) wajib mengganti kata sandi
 * sebelum memakai aplikasi. Siswa memakai alur "Lengkapi Data" sendiri.
 */
class WajibGantiPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->must_change_password) {
            return $next($request);
        }

        // Admin yang sedang beralih akun tidak dipaksa.
        if ($request->session()->has('beralih_akun_admin_id')) {
            return $next($request);
        }

        // Siswa ditangani oleh alur Lengkapi Data.
        if ($user->hasRole('siswa')) {
            return $next($request);
        }

        if ($request->routeIs('password.wajib', 'password.wajib.simpan', 'logout', 'beralih-akun.kembali', 'push.*')) {
            return $next($request);
        }

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['message' => 'Anda wajib mengganti kata sandi terlebih dahulu.'], 423);
        }

        return redirect()->route('password.wajib');
    }
}
