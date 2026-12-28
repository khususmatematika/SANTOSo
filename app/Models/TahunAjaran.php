<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class TahunAjaran extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'nama',
        'status',
        'semester_aktif',
        'tanggal_mulai',
        'tanggal_selesai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public static function aktif(): ?self
    {
        return static::where('status', 'aktif')->first();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'semester_aktif'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
