<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class JadwalPelajaran extends Model
{
    use LogsActivity;

    protected $table = 'jadwal_pelajaran';

    protected $fillable = [
        'tahun_ajaran_id',
        'semester',
        'pembelajaran_id',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'ruang',
    ];

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function pembelajaran(): BelongsTo
    {
        return $this->belongsTo(Pembelajaran::class);
    }

    public function jurnal(): HasMany
    {
        return $this->hasMany(JurnalMengajar::class, 'jadwal_pelajaran_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
