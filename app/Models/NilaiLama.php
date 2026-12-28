<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nilai satu mapel pada satu semester (1-5) dari leger/e-rapor sebelumnya. */
class NilaiLama extends Model
{
    protected $table = 'nilai_lama';

    protected $fillable = ['siswa_id', 'mapel', 'semester', 'nilai'];

    protected function casts(): array
    {
        return ['nilai' => 'float', 'semester' => 'integer'];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }
}
