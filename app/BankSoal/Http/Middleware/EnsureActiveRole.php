<?php

declare(strict_types=1);

namespace App\BankSoal\Http\Middleware;

use App\BankSoal\Support\ActiveRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi rute modul berdasarkan PERAN AKTIF modul (admin | validator | teacher).
 * Pemakaian: EnsureActiveRole::class.':teacher' atau ':teacher,validator'.
 */
class EnsureActiveRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $active = ActiveRole::current($request);

        abort_unless($active !== null && in_array($active, $roles, true), 403, 'Anda tidak memiliki akses ke halaman ini.');

        return $next($request);
    }
}
