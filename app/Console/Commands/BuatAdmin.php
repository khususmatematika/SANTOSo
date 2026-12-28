<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class BuatAdmin extends Command
{
    protected $signature = 'santoso:admin {username=admin} {password=password123} {--email=} {--nama=Administrator SANTOSO}';

    protected $description = 'Membuat atau mereset akun admin SANTOSO';

    public function handle(): int
    {
        Role::findOrCreate('admin', 'web');

        $username = $this->argument('username');

        $user = User::updateOrCreate(
            ['username' => $username],
            [
                'nama' => $this->option('nama'),
                'email' => $this->option('email') ?: $username.'@santoso.test',
                'password' => $this->argument('password'),
                'must_change_password' => true,
                'status' => 'aktif',
                'email_verified_at' => now(),
            ]
        );

        $user->syncRoles(['admin']);

        $this->info("Admin siap. Username: {$username} | Password: {$this->argument('password')}");

        return self::SUCCESS;
    }
}
