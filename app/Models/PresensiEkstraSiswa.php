<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PresensiEkstraSiswa extends Model
{
    protected $table = 'presensi_ekstra_siswa';

    public $timestamps = false;

    public function presensi(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PresensiEkstra::class, 'presensi_ekstra_id');
    }

    public function siswa(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    protected $fillable = ['presensi_ekstra_id', 'siswa_id', 'status', 'status_awal', 'keterangan', 'catatan_tatib', 'izin_id', 'diverifikasi_oleh', 'diverifikasi_at', 'dikoreksi_oleh', 'dikoreksi_at'];

    protected function casts(): array
    {
        return ['dikoreksi_at' => 'datetime', 'diverifikasi_at' => 'datetime'];
    }
}
