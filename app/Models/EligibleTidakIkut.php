<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Siswa yang tidak ikut pemeringkatan potensi eligible, beserta alasan dari BK. */
class EligibleTidakIkut extends Model
{
    protected $table = 'eligible_tidak_ikut';

    protected $fillable = ['siswa_id', 'alasan', 'oleh_user_id'];

    public function oleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'oleh_user_id');
    }
}
