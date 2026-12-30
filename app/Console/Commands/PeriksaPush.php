<?php

namespace App\Console\Commands;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Console\Command;

class PeriksaPush extends Command
{
    protected $signature = 'santoso:push-cek {--kirim= : Username pengguna yang akan dikirimi notifikasi uji}';

    protected $description = 'Memeriksa kesiapan notifikasi HP (Web Push) di server dan menampilkan penyebab bila belum jalan';

    public function handle(): int
    {
        $masalah = 0;
        $cek = function (string $nama, bool $ok, string $saran = '') use (&$masalah) {
            $this->line(($ok ? '  [OK]    ' : '  [GAGAL] ').$nama);
            if (! $ok) {
                $masalah++;
                if ($saran) {
                    $this->line('          -> '.$saran);
                }
            }
        };

        $this->info('1. Paket & ekstensi PHP');
        $cek('Paket minishlink/web-push terpasang', class_exists(\Minishlink\WebPush\WebPush::class), 'Jalankan: composer require minishlink/web-push (lalu composer install --no-dev --optimize-autoloader di server).');
        foreach (['openssl', 'mbstring', 'curl'] as $ext) {
            $cek("Ekstensi PHP {$ext}", extension_loaded($ext), "Pasang: apt install php-{$ext} lalu restart php-fpm.");
        }
        $cek('Ekstensi gmp atau bcmath', extension_loaded('gmp') || extension_loaded('bcmath'), 'Pasang: apt install php-gmp (atau php-bcmath) lalu restart php-fpm.');

        $this->info('2. Kunci VAPID (.env)');
        $pub = (string) config('webpush.public_key');
        $priv = (string) config('webpush.private_key');
        $cek('VAPID_PUBLIC_KEY terisi', $pub !== '', 'Jalankan php artisan santoso:vapid, salin hasilnya ke .env, lalu php artisan config:clear.');
        $cek('VAPID_PRIVATE_KEY terisi', $priv !== '', 'Sama seperti di atas. Jangan membagikan kunci privat.');
        $cek('Kunci publik panjangnya wajar (87 karakter)', $pub === '' || strlen($pub) === 87, 'Kunci publik mungkin terpotong/ada spasi di .env.');
        $cek('Konfigurasi tidak tersimpan cache lama', ! app()->configurationIsCached() || $pub !== '', 'Jalankan php artisan config:clear atau php artisan optimize:clear.');

        $this->info('3. Database');
        try {
            $jumlah = PushSubscription::count();
            $cek("Tabel push_subscriptions ada ({$jumlah} langganan)", true);
            $cek('Sudah ada HP yang mengaktifkan notifikasi', $jumlah > 0, 'Di HP: buka lonceng > baris "Notifikasi di HP" > Aktifkan. Wajib lewat https dan izin notifikasi di browser diizinkan.');
        } catch (\Throwable $e) {
            $cek('Tabel push_subscriptions ada', false, 'Jalankan: php artisan migrate --force');
        }

        $this->info('4. Alamat situs');
        $url = (string) config('app.url');
        $cek('APP_URL memakai https ('.$url.')', str_starts_with($url, 'https://'), 'Web Push hanya jalan di https. Atur APP_URL=https://santoso.smanegeri1turen.sch.id lalu config:clear.');

        if ($u = $this->option('kirim')) {
            $this->info("5. Uji kirim ke {$u}");
            $user = User::where('username', $u)->first();
            if (! $user) {
                $this->error('Pengguna tidak ditemukan.');
            } elseif (! \App\Services\Push\PushService::siap()) {
                $this->error('Belum siap (lihat bagian 1 dan 2).');
            } else {
                $langganan = PushSubscription::where('user_id', $user->id)->get();
                $this->line('Jumlah perangkat terdaftar: '.$langganan->count());
                if ($langganan->isEmpty()) {
                    $this->warn('Pengguna ini belum mengaktifkan notifikasi di HP.');
                } else {
                    $wp = new \Minishlink\WebPush\WebPush(['VAPID' => ['subject' => config('webpush.subject'), 'publicKey' => $pub, 'privateKey' => $priv]], ['TTL' => 600]);
                    foreach ($langganan as $l) {
                        $wp->queueNotification(\Minishlink\WebPush\Subscription::create(['endpoint' => $l->endpoint, 'publicKey' => $l->p256dh, 'authToken' => $l->auth, 'contentEncoding' => 'aes128gcm']), json_encode(['title' => 'SANTOSo', 'body' => 'Uji notifikasi dari server.', 'url' => '/dashboard', 'tag' => 'uji']));
                    }
                    foreach ($wp->flush() as $r) {
                        $host = parse_url($r->getEndpoint(), PHP_URL_HOST);
                        $this->line(($r->isSuccess() ? '  [TERKIRIM] ' : '  [DITOLAK]  ').$host.($r->isSuccess() ? '' : ' - '.$r->getReason()));
                    }
                }
            }
        }

        $this->newLine();
        $masalah === 0 ? $this->info('Semua pemeriksaan lulus.') : $this->warn("{$masalah} masalah ditemukan. Perbaiki yang bertanda [GAGAL], lalu jalankan perintah ini lagi.");

        return $masalah === 0 ? self::SUCCESS : self::FAILURE;
    }
}
