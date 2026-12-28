<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Dispensasi siswa (mis. lomba, tugas sekolah) yang diberikan guru; otomatis masuk ke jurnal guru kelasnya. */
class DispensasiSiswa extends Model
{
    protected $table = 'dispensasi_siswa';

    protected $fillable = [
        'tahun_ajaran_id', 'siswa_id', 'tanggal_mulai', 'tanggal_selesai',
        'jam_mulai', 'jam_selesai', 'alasan', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return ['tanggal_mulai' => 'date', 'tanggal_selesai' => 'date'];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
