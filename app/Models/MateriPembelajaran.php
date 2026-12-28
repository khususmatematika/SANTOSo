<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MateriPembelajaran extends Model
{
    protected $table = 'materi_pembelajaran';

    protected $fillable = [
        'tahun_ajaran_id',
        'mata_pelajaran_id',
        'tingkat',
        'kelas_type',
        'semester',
        'judul',
        'urutan',
        'dibuat_oleh_guru_id',
    ];

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class);
    }

    public function tujuan(): HasMany
    {
        return $this->hasMany(TujuanPembelajaran::class, 'materi_pembelajaran_id')->orderBy('urutan');
    }
}
