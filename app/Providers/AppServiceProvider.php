<?php

namespace App\Providers;

use App\Models\KelasPilihan;
use App\Models\KelasReguler;
use App\Models\PengingatGuru;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(\App\BankSoal\Providers\BankSoalServiceProvider::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'reguler' => KelasReguler::class,
            'pilihan' => KelasPilihan::class,
        ]);

        // Pengingat jurnal dari piket KBM yang belum dibaca (hanya untuk guru).
        Inertia::share('pengingat', function () {
            $user = auth()->user();

            if (! $user || ! $user->hasRole('guru') || ! $user->guru) {
                return [];
            }

            return PengingatGuru::where('guru_id', $user->guru->id)
                ->whereNull('dibaca_at')
                ->orderByDesc('id')
                ->limit(3)
                ->get()
                ->map(fn (PengingatGuru $p) => [
                    'id' => $p->id,
                    'pesan' => $p->pesan,
                    'waktu' => $p->created_at->locale('id')->diffForHumans(),
                ])
                ->values()
                ->all();
        });
    }
}
