<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JurnalMengajar extends Model
{
    protected $table = 'jurnal_mengajar';

    protected $fillable = [
        'tahun_ajaran_id',
        'semester',
        'jadwal_pelajaran_id',
        'pembelajaran_id',
        'tujuan_pembelajaran_id',
        'materi_pembelajaran_id',
        'guru_id',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'materi',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPelajaran::class, 'jadwal_pelajaran_id');
    }

    public function tujuanPembelajaran(): BelongsTo
    {
        return $this->belongsTo(TujuanPembelajaran::class);
    }

    public function pembelajaran(): BelongsTo
    {
        return $this->belongsTo(Pembelajaran::class);
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(PresensiSiswa::class, 'jurnal_mengajar_id');
    }
}
