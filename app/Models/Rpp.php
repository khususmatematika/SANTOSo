<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Rpp extends Model
{
    protected $table = 'rpp';

    protected $fillable = [
        'tahun_ajaran_id',
        'guru_id',
        'mata_pelajaran_id',
        'tingkat',
        'semester',
        'judul',
        'keterangan',
        'file_path',
        'file_nama',
        'file_ukuran',
    ];

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class);
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function fileUrl(): string
    {
        return Storage::disk('public')->url($this->file_path);
    }
}
