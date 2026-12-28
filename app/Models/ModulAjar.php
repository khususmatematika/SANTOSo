<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Modul ajar yang diunggah guru untuk satu materi pembelajaran; dapat dilihat dan diunduh siswa. */
class ModulAjar extends Model
{
    protected $table = 'modul_ajar';

    protected $fillable = [
        'tahun_ajaran_id', 'guru_id', 'materi_pembelajaran_id', 'catatan',
        'file_path', 'file_nama', 'file_ukuran',
    ];

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function materi(): BelongsTo
    {
        return $this->belongsTo(MateriPembelajaran::class, 'materi_pembelajaran_id');
    }

    public function fileUrl(): string
    {
        return Storage::disk('public')->url($this->file_path);
    }

    public static function ukuranTeks(int $b): string
    {
        return $b >= 1048576 ? round($b / 1048576, 1).' MB' : max(1, round($b / 1024)).' KB';
    }
}
