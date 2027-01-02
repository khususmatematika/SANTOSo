<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class TingkatSp extends Model
{
    use LogsActivity;

    protected $table = 'tingkat_sp';

    protected $fillable = ['nama', 'ambang_poin', 'batas_atas', 'pembina', 'tindakan'];

    protected function casts(): array
    {
        return [
            'ambang_poin' => 'integer',
            'batas_atas' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
