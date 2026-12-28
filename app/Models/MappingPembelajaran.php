<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MappingPembelajaran extends Model
{
    use HasFactory;

    protected $table = 'mapping_pembelajaran';

    protected $fillable = ['tahun_ajaran_id', 'tingkat', 'mata_pelajaran_id', 'kelompok', 'nomor_urut'];

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class);
    }
}
