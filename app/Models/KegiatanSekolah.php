<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Kegiatan sekolah (mis. classmeeting, upacara, asesmen) yang menggantikan jam pelajaran pada kelas dan jam tertentu. */
class KegiatanSekolah extends Model
{
    protected $table = 'kegiatan_sekolah';

    protected $fillable = ['nama', 'keterangan', 'tanggal_mulai', 'tanggal_selesai', 'jam_mulai', 'jam_selesai', 'sasaran', 'tingkat', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['tanggal_mulai' => 'date', 'tanggal_selesai' => 'date'];
    }

    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(KelasReguler::class, 'kegiatan_sekolah_kelas', 'kegiatan_sekolah_id', 'kelas_reguler_id');
    }
}
