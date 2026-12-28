<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JenisRombel extends Model
{
    use HasFactory;

    protected $table = 'jenis_rombel';

    protected $fillable = ['nama', 'tipe'];
}
