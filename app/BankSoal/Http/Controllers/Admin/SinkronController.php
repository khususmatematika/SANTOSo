<?php

declare(strict_types=1);

namespace App\BankSoal\Http\Controllers\Admin;

use App\BankSoal\Services\SantosoSync;
use App\BankSoal\Support\ActivityLogger;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class SinkronController extends Controller
{
    /** Tarik ulang tahun ajaran, mapel, dan penugasan guru dari SANTOSO. */
    public function __invoke(): RedirectResponse
    {
        $hasil = SantosoSync::run();

        ActivityLogger::log('santoso.sinkron', null, $hasil);

        return back()->with('success', "Data SANTOSO diselaraskan: {$hasil['mapel']} mapel, {$hasil['penugasan']} penugasan guru.");
    }
}
