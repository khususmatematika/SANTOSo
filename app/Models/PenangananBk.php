<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Rujukan wali kelas ke BK beserta penanganannya. */
class PenangananBk extends Model
{
    protected $table = 'penanganan_bk';

    public const STATUS = ['baru' => 'Baru dirujuk', 'diproses' => 'Sedang ditangani', 'selesai' => 'Selesai'];

    protected $fillable = [
        'jurnal_pembinaan_id', 'tahun_ajaran_id', 'siswa_id', 'status', 'bk_user_id', 'ringkasan_wali', 'diterima_at', 'selesai_at',
    ];

    protected function casts(): array
    {
        return ['diterima_at' => 'datetime', 'selesai_at' => 'datetime'];
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(JurnalPembinaanWali::class, 'jurnal_pembinaan_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function konselor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bk_user_id');
    }

    public function sesi(): HasMany
    {
        return $this->hasMany(SesiKonselingBk::class)->orderByDesc('tanggal')->orderByDesc('id');
    }
}
