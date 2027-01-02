<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Buku tamu perizinan siswa (sakit/izin) yang dicatat petugas saat orang tua/wali datang. */
class IzinSiswa extends Model
{
    protected $table = 'izin_siswa';

    public const STATUS_TAMU = ['orang_tua' => 'Orang tua', 'wali' => 'Wali siswa', 'keluarga' => 'Keluarga lain', 'siswa' => 'Siswa sendiri', 'lainnya' => 'Lainnya'];

    protected $fillable = ['tahun_ajaran_id', 'nama_tamu', 'status_tamu', 'siswa_id', 'jenis', 'keterangan', 'tanggal_mulai', 'tanggal_selesai', 'jam_mulai', 'dicatat_oleh'];

    protected function casts(): array
    {
        return ['tanggal_mulai' => 'date', 'tanggal_selesai' => 'date'];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
