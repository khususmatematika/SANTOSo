<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Bobot semester, kuota (%), dan mapel yang dikecualikan untuk pemeringkatan potensi eligible per jenjang. */
class EligiblePengaturan extends Model
{
    protected $table = 'eligible_pengaturan';

    protected $fillable = ['level', 'bobot', 'kuota', 'exclude'];

    protected function casts(): array
    {
        return ['bobot' => 'array', 'exclude' => 'array', 'kuota' => 'float'];
    }
}
