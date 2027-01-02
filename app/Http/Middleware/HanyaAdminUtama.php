<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hanya Admin Utama (pengguna, tahun ajaran, kop surat, audit trail). */
class HanyaAdminUtama
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->adalahAdminUtama(), 403, 'Menu ini hanya untuk Admin Utama.');

        return $next($request);
    }
}
