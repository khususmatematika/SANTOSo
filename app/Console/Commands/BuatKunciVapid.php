<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class BuatKunciVapid extends Command
{
    protected $signature = 'santoso:vapid';

    protected $description = 'Membuat kunci VAPID untuk notifikasi HP (Web Push)';

    public function handle(): int
    {
        if (! class_exists(\Minishlink\WebPush\VAPID::class)) {
            $this->error('Paket belum terpasang. Jalankan dulu: composer require minishlink/web-push');

            return self::FAILURE;
        }

        $k = \Minishlink\WebPush\VAPID::createVapidKeys();
        $this->line('Salin 3 baris ini ke file .env (jangan dibagikan, kunci privat bersifat rahasia):');
        $this->newLine();
        $this->line('VAPID_PUBLIC_KEY='.$k['publicKey']);
        $this->line('VAPID_PRIVATE_KEY='.$k['privateKey']);
        $this->line('VAPID_SUBJECT=mailto:admin@smanegeri1turen.sch.id');
        $this->newLine();
        $this->info('Setelah itu jalankan: php artisan config:clear');

        return self::SUCCESS;
    }
}
