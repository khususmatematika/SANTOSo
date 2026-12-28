<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoordinatorMapel extends Model
{
    use HasFactory;

    protected $table = 'koordinator_mapel';

    protected $fillable = [
        'guru_id',
        'mata_pelajaran_id',
        'tahun_ajaran_id',
        'boleh_lihat_nilai_guru_lain',
    ];

    protected function casts(): array
    {
        return [
            'boleh_lihat_nilai_guru_lain' => 'boolean',
        ];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class);
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }
}
