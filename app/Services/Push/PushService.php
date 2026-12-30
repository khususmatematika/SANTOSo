<?php

namespace App\Services\Push;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Log;

/**
 * Mengirim notifikasi ke HP/perangkat pengguna (Web Push).
 * Aman dipanggil kapan saja: bila paket/kunci belum siap atau pengiriman gagal,
 * tidak ada galat yang dilempar (fitur utama tetap berjalan).
 */
class PushService
{
    public static function siap(): bool
    {
        return class_exists(\Minishlink\WebPush\WebPush::class)
            && config('webpush.public_key')
            && config('webpush.private_key');
    }

    /** @param  int|null  $userId */
    public function kirimKeUser(?int $userId, string $judul, string $isi, string $url = '/', string $tag = 'santoso'): int
    {
        if (! $userId || ! self::siap()) {
            return 0;
        }

        try {
            $langganan = PushSubscription::where('user_id', $userId)->get();
            if ($langganan->isEmpty()) {
                return 0;
            }

            $webPush = new \Minishlink\WebPush\WebPush(['VAPID' => [
                'subject' => config('webpush.subject'),
                'publicKey' => config('webpush.public_key'),
                'privateKey' => config('webpush.private_key'),
            ]], ['TTL' => 3600]);

            $muatan = json_encode(['title' => $judul, 'body' => $isi, 'url' => $url, 'tag' => $tag], JSON_UNESCAPED_UNICODE);

            foreach ($langganan as $l) {
                $webPush->queueNotification(
                    \Minishlink\WebPush\Subscription::create([
                        'endpoint' => $l->endpoint,
                        'publicKey' => $l->p256dh,
                        'authToken' => $l->auth,
                        'contentEncoding' => 'aes128gcm',
                    ]),
                    $muatan
                );
            }

            $terkirim = 0;
            foreach ($webPush->flush() as $laporan) {
                if ($laporan->isSuccess()) {
                    $terkirim++;

                    continue;
                }
                Log::warning('Web Push ditolak: '.$laporan->getReason());

                // Langganan sudah kedaluwarsa/dicabut: hapus.
                if ($laporan->isSubscriptionExpired()) {
                    PushSubscription::where('endpoint_hash', hash('sha256', $laporan->getEndpoint()))->delete();
                }
            }

            return $terkirim;
        } catch (\Throwable $e) {
            Log::warning('Web Push gagal: '.$e->getMessage());

            return 0;
        }
    }
}
