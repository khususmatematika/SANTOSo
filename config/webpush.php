<?php

/*
| Kunci VAPID untuk notifikasi HP (Web Push).
| Buat dengan: php artisan santoso:vapid   lalu salin 3 baris hasilnya ke file .env
*/
return [
    'public_key' => env('VAPID_PUBLIC_KEY'),
    'private_key' => env('VAPID_PRIVATE_KEY'),
    'subject' => env('VAPID_SUBJECT', 'mailto:admin@smanegeri1turen.sch.id'),
];
