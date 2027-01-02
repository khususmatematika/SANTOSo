<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // admin = Kurikulum
        $roles = ['admin', 'guru', 'tatib', 'bk', 'piket', 'kepala_sekolah', 'siswa', 'orang_tua', 'ekstra_bi'];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }
    }
}
