<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BukuTamuUmum extends Model
{
    protected $table = 'buku_tamu_umum';

    protected $fillable = ['nama', 'instansi', 'no_hp', 'jumlah_tamu', 'bertemu', 'bertemu_user_id', 'status_temu', 'ditanggapi_at', 'catatan_tanggapan', 'keperluan', 'jam_datang', 'jam_pulang', 'dicatat_oleh'];

    protected function casts(): array
    {
        return ['jam_datang' => 'datetime', 'jam_pulang' => 'datetime', 'ditanggapi_at' => 'datetime'];
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
