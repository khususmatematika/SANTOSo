<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class KelasPilihan extends Model
{
    use HasFactory;

    protected $table = 'kelas_pilihan';

    protected $fillable = ['tahun_ajaran_id', 'nama_kelas', 'jenis_rombel_id', 'tingkat', 'guru_pengajar_id'];

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function jenisRombel(): BelongsTo
    {
        return $this->belongsTo(JenisRombel::class);
    }

    public function guruPengajar(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_pengajar_id');
    }

    public function anggotaKelas(): MorphMany
    {
        return $this->morphMany(AnggotaKelas::class, 'kelas');
    }
}
