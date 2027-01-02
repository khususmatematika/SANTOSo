<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PresensiEkstra extends Model
{
    protected $table = 'presensi_ekstra';

    protected $fillable = ['kegiatan_ekstra_id', 'tanggal', 'materi', 'catatan', 'dicatat_oleh'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanEkstra::class, 'kegiatan_ekstra_id');
    }

    public function baris(): HasMany
    {
        return $this->hasMany(PresensiEkstraSiswa::class, 'presensi_ekstra_id');
    }
}
