<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembobotanTp extends Model
{
    use HasFactory;

    protected $table = 'pembobotan_tp';

    protected $fillable = ['pembobotan_id', 'tujuan_pembelajaran_id', 'bobot'];

    public function pembobotan(): BelongsTo
    {
        return $this->belongsTo(Pembobotan::class);
    }

    public function tujuanPembelajaran(): BelongsTo
    {
        return $this->belongsTo(TujuanPembelajaran::class);
    }
}
