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
        'ganjil_mulai',
        'ganjil_selesai',
        'genap_mulai',
        'genap_selesai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'ganjil_mulai' => 'date:Y-m-d',
            'ganjil_selesai' => 'date:Y-m-d',
            'genap_mulai' => 'date:Y-m-d',
            'genap_selesai' => 'date:Y-m-d',
        ];
    }

    /** Rentang tanggal semester aktif (atau yang diminta): [mulai, selesai] bisa null bila belum diisi. */
    public function rentangSemester(?string $semester = null): array
    {
        $s = $semester ?? $this->semester_aktif;
        if (! in_array($s, ['ganjil', 'genap'], true)) {
            return [null, null];
        }

        return [$this->{$s.'_mulai'}, $this->{$s.'_selesai'}];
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
