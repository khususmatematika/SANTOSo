<?php

namespace App\Http\Controllers\Bersama;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Services\Push\PushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushController extends Controller
{
    public function kunci(): JsonResponse
    {
        return response()->json([
            'siap' => PushService::siap(),
            'kunci' => PushService::siap() ? config('webpush.public_key') : null,
            'jumlah' => PushSubscription::where('user_id', auth()->id())->count(),
        ]);
    }

    public function simpan(Request $request): JsonResponse
    {
        $d = $request->validate([
            'endpoint' => ['required', 'url', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ]);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => hash('sha256', $d['endpoint'])],
            [
                'user_id' => auth()->id(),
                'endpoint' => $d['endpoint'],
                'p256dh' => $d['keys']['p256dh'],
                'auth' => $d['keys']['auth'],
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
            ]
        );

        return response()->json(['ok' => true]);
    }

    public function hapus(Request $request): JsonResponse
    {
        $d = $request->validate(['endpoint' => ['required', 'url', 'max:2000']]);

        PushSubscription::where('user_id', auth()->id())
            ->where('endpoint_hash', hash('sha256', $d['endpoint']))
            ->delete();

        return response()->json(['ok' => true]);
    }

    public function uji(PushService $push): JsonResponse
    {
        $n = $push->kirimKeUser(auth()->id(), 'SANTOSo', 'Notifikasi HP sudah aktif. Anda akan menerima pengingat dari sini.', '/dashboard', 'uji');

        return response()->json(['terkirim' => $n]);
    }
}
