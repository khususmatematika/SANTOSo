<?php

namespace Database\Seeders;

use App\Models\JenisRombel;
use Illuminate\Database\Seeder;

class JenisRombelSeeder extends Seeder
{
    public function run(): void
    {
        JenisRombel::firstOrCreate(['tipe' => 'reguler'], ['nama' => 'Reguler']);
        JenisRombel::firstOrCreate(['tipe' => 'pilihan'], ['nama' => 'Pilihan']);
    }
}
