<?php

namespace Database\Seeders;

use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;

class TahunAjaranSeeder extends Seeder
{
    public function run(): void
    {
        TahunAjaran::firstOrCreate(
            ['nama' => '2025/2026'],
            [
                'status' => 'aktif',
                'semester_aktif' => 'ganjil',
                'tanggal_mulai' => '2025-07-14',
                'tanggal_selesai' => '2026-06-30',
            ]
        );
    }
}
