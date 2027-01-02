<?php

namespace App\Console\Commands;

use App\Services\Kesiswaan\KehadiranOtomatisService;
use Illuminate\Console\Command;

class AlpaOtomatis extends Command
{
    protected $signature = 'santoso:alpa-otomatis';

    protected $description = 'Ubah ketidakhadiran yang belum dikonfirmasi tatib melewati batas hari menjadi alpa';

    public function handle(KehadiranOtomatisService $service): int
    {
        $n = $service->alpakanKedaluwarsa();
        $this->info("{$n} data kehadiran diubah menjadi alpa (batas ".KehadiranOtomatisService::batasHari().' hari).');

        return self::SUCCESS;
    }
}
