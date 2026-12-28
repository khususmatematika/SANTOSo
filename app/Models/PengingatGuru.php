<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengingatGuru extends Model
{
    protected $table = 'pengingat_guru';

    protected $fillable = ['guru_id', 'tanggal', 'pesan', 'dikirim_oleh', 'dibaca_at'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'dibaca_at' => 'datetime',
        ];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikirim_oleh');
    }
}
