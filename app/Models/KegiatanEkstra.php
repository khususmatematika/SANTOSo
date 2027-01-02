<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KegiatanEkstra extends Model
{
    protected $table = 'kegiatan_ekstra';

    public const JENIS = ['ekstrakurikuler' => 'Ekstrakurikuler', 'pramuka' => 'Pramuka', 'bakat_istimewa' => 'Bakat Istimewa (BI)'];

    protected $fillable = ['tahun_ajaran_id', 'nama', 'jenis', 'hari', 'keterangan', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function pembina(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'kegiatan_ekstra_pembina', 'kegiatan_ekstra_id', 'user_id');
    }

    public function anggota(): BelongsToMany
    {
        return $this->belongsToMany(Siswa::class, 'kegiatan_ekstra_anggota', 'kegiatan_ekstra_id', 'siswa_id');
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(PresensiEkstra::class, 'kegiatan_ekstra_id');
    }
}
