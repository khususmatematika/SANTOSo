<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class KelasReguler extends Model
{
    use HasFactory;

    protected $table = 'kelas_reguler';

    protected $fillable = ['tahun_ajaran_id', 'nama_kelas', 'jenis_rombel_id', 'tingkat', 'wali_kelas_id'];

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function jenisRombel(): BelongsTo
    {
        return $this->belongsTo(JenisRombel::class);
    }

    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'wali_kelas_id');
    }

    public function anggotaKelas(): MorphMany
    {
        return $this->morphMany(AnggotaKelas::class, 'kelas');
    }
}
