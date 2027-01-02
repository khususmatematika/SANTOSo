<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenjemputanSiswa extends Model
{
    protected $table = 'penjemputan_siswa';

    protected $fillable = ['tahun_ajaran_id', 'siswa_id', 'tanggal', 'jam_jemput', 'alasan_jenis', 'alasan', 'nama_penjemput', 'status_penjemput', 'status', 'diajukan_oleh', 'dikonfirmasi_oleh', 'dikonfirmasi_at', 'catatan_konfirmasi', 'izin_id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'dikonfirmasi_at' => 'datetime'];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function pengonfirmasi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikonfirmasi_oleh');
    }
}
