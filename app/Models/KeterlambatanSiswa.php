<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Siswa datang terlambat; keterangannya diteruskan ke guru mapel yang sedang/akan mengajar di kelasnya. */
class KeterlambatanSiswa extends Model
{
    protected $table = 'keterlambatan_siswa';

    protected $fillable = ['tahun_ajaran_id', 'siswa_id', 'tanggal', 'jam_datang', 'alasan', 'jadwal_pelajaran_id', 'dicatat_oleh'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPelajaran::class, 'jadwal_pelajaran_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
