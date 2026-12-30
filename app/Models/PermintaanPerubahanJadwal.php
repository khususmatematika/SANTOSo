<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermintaanPerubahanJadwal extends Model
{
    protected $table = 'permintaan_perubahan_jadwal';

    protected $fillable = [
        'jadwal_pelajaran_id', 'guru_id',
        'hari_lama', 'jam_mulai_lama', 'jam_selesai_lama', 'ruang_lama',
        'hari_baru', 'jam_mulai_baru', 'jam_selesai_baru', 'ruang_baru',
        'alasan', 'status', 'catatan_admin', 'diproses_oleh', 'diproses_pada',
    ];

    protected function casts(): array
    {
        return ['diproses_pada' => 'datetime'];
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPelajaran::class, 'jadwal_pelajaran_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }
}
