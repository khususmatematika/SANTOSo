<?php

declare(strict_types=1);

namespace App\BankSoal\Http\Middleware;

use App\Http\Controllers\Admin\BeralihAkunController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Aksi penting (mengirim paket, menyetujui soal) tidak boleh dilakukan saat admin sedang Beralih Akun. */
class TidakBeralihAkun
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->session()->has(BeralihAkunController::KUNCI_SESI), 403, 'Aksi ini tidak dapat dilakukan saat Beralih Akun.');

        return $next($request);
    }
}
