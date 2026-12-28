<?php

namespace App\Http\Middleware;

use App\Models\TahunAjaran;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class SetTahunAjaranAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        // Simpan di container agar bisa dipakai controller/service lain
        app()->instance('tahunAjaranAktif', $tahunAjaranAktif);

        // Share ke semua halaman Inertia (frontend)
        Inertia::share('tahunAjaranAktif', $tahunAjaranAktif);

        return $next($request);
    }
}
