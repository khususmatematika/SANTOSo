<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Pembobotan extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'pembobotan';

    protected $fillable = ['pembelajaran_id', 'tahun_ajaran_id', 'semester', 'bobot_ujian_akhir'];

    protected function casts(): array
    {
        return [
            'bobot_ujian_akhir' => 'decimal:2',
        ];
    }

    public function pembelajaran(): BelongsTo
    {
        return $this->belongsTo(Pembelajaran::class);
    }

    public function pembobotanTp(): HasMany
    {
        return $this->hasMany(PembobotanTp::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
