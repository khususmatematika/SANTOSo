<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Nilai extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'nilai';

    protected $fillable = [
        'siswa_id',
        'pembelajaran_id',
        'tahun_ajaran_id',
        'semester',
        'nilai_ujian_akhir',
        'nilai_akhir',
        'deskripsi_capaian',
        'diinput_oleh_guru_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'nilai_ujian_akhir' => 'decimal:2',
            'nilai_akhir' => 'decimal:2',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function pembelajaran(): BelongsTo
    {
        return $this->belongsTo(Pembelajaran::class);
    }

    public function diinputOlehGuru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'diinput_oleh_guru_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
