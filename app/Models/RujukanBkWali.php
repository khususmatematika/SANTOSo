<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Rujukan/rekomendasi dari guru BK kepada wali kelas siswa. */
class RujukanBkWali extends Model
{
    protected $table = 'rujukan_bk_wali';

    public const STATUS = ['baru' => 'Belum ditanggapi', 'ditindaklanjuti' => 'Sudah ditindaklanjuti'];

    protected $fillable = [
        'tahun_ajaran_id', 'siswa_id', 'kelas_reguler_id', 'bk_user_id', 'penanganan_bk_id',
        'pesan', 'status', 'tanggapan_wali', 'ditindaklanjuti_at',
    ];

    protected function casts(): array
    {
        return ['ditindaklanjuti_at' => 'datetime'];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(KelasReguler::class, 'kelas_reguler_id');
    }

    public function konselor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bk_user_id');
    }
}
