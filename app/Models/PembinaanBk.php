<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembinaanBk extends Model
{
    protected $table = 'pembinaan_bk';

    protected $fillable = [
        'tahun_ajaran_id',
        'siswa_id',
        'tingkat_sp_id',
        'tanggal',
        'catatan',
        'status',
        'bk_user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function tingkatSp(): BelongsTo
    {
        return $this->belongsTo(TingkatSp::class);
    }

    public function konselor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bk_user_id');
    }
}
