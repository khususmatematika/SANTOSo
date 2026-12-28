<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PanggilanSiswa extends Model
{
    protected $table = 'panggilan_siswa';

    protected $fillable = [
        'tahun_ajaran_id',
        'siswa_id',
        'kelas_reguler_id',
        'dari',
        'dipanggil_oleh',
        'alasan',
        'status',
        'dipanggil_at',
        'selesai_at',
    ];

    protected function casts(): array
    {
        return [
            'dipanggil_at' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function kelasReguler(): BelongsTo
    {
        return $this->belongsTo(KelasReguler::class);
    }

    public function pemanggil(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dipanggil_oleh');
    }
}
