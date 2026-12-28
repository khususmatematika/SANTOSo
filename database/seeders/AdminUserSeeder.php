<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@santoso.test'],
            [
                'username' => 'admin',
                'nama' => 'Administrator SANTOSO',
                'password' => 'password123', // dibiarkan plain, cast 'hashed' di Model yang meng-hash otomatis
                'status' => 'aktif',
                'must_change_password' => true,
                'email_verified_at' => now(),
            ]
        );

        if (! User::where('is_admin_utama', true)->exists()) {
            $admin->forceFill(['is_admin_utama' => true])->saveQuietly();
        }

        if (! $admin->hasRole('admin')) {
            $admin->assignRole('admin');
        }
    }
}
