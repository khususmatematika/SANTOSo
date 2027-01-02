<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class JenisPelanggaran extends Model
{
    use LogsActivity;

    protected $table = 'jenis_pelanggaran';

    protected $fillable = ['kode', 'kelompok', 'no_urut', 'nama', 'kategori', 'poin', 'aktif', 'langsung_dikembalikan'];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'langsung_dikembalikan' => 'boolean',
            'poin' => 'integer',
        ];
    }

    public function pelanggaran(): HasMany
    {
        return $this->hasMany(PelanggaranSiswa::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
