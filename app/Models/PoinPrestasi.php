<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PoinPrestasi extends Model
{
    protected $table = 'poin_prestasi';

    protected $fillable = ['tingkat', 'jenis', 'poin'];
}
