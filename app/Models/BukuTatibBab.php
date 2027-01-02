<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BukuTatibBab extends Model
{
    protected $table = 'buku_tatib_bab';

    protected $fillable = ['jenis', 'huruf', 'judul', 'ikon', 'urut', 'blok'];

    protected function casts(): array
    {
        return ['blok' => 'array'];
    }

    /** Isi buku untuk ditampilkan: bab berurutan, catatan tahapan, dan tanggal berlaku. */
    public static function isiBuku(): array
    {
        $semua = static::orderBy('urut')->orderBy('id')->get();

        return [
            'bab' => $semua->where('jenis', 'bab')->map(fn (self $b) => [
                'id' => 'b'.$b->id, 'huruf' => $b->huruf, 'judul' => $b->judul, 'ikon' => $b->ikon ?: 'article', 'blok' => $b->blok ?? [],
            ])->values(),
            'catatan' => collect($semua->firstWhere('jenis', 'catatan')?->blok ?? [])->pluck('ol')->flatten(1)->map(fn ($c) => is_array($c) ? ($c['t'] ?? '') : $c)->filter()->values(),
            'berlaku' => $semua->firstWhere('jenis', 'meta')?->judul ?? '',
        ];
    }
}
