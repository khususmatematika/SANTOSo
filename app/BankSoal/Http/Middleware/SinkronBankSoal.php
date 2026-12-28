<?php

declare(strict_types=1);

namespace App\BankSoal\Http\Middleware;

use App\BankSoal\Services\SantosoSync;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Menyelaraskan data akademik SANTOSO ke Bank Soal (paling sering tiap 5 menit). */
class SinkronBankSoal
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET')) {
            SantosoSync::otomatis();
        }

        return $next($request);
    }
}
