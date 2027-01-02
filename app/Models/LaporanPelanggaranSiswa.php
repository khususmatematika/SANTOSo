<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanPelanggaranSiswa extends Model
{
    protected $table = 'laporan_pelanggaran_siswa';

    protected $fillable = ['tahun_ajaran_id', 'siswa_id', 'jenis_pelanggaran_id', 'tanggal', 'uraian', 'status', 'ditinjau_oleh', 'ditinjau_at', 'catatan_tinjau', 'pelanggaran_siswa_id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'ditinjau_at' => 'datetime'];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisPelanggaran::class, 'jenis_pelanggaran_id');
    }

    public function peninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }
}
