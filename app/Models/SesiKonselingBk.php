<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SesiKonselingBk extends Model
{
    protected $table = 'sesi_konseling_bk';

    protected $fillable = ['penanganan_bk_id', 'tanggal', 'catatan', 'tindak_lanjut', 'bk_user_id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }
}
