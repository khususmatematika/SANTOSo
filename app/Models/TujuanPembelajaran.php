<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class TujuanPembelajaran extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'tujuan_pembelajaran';

    protected $fillable = [
        'tahun_ajaran_id',
        'mata_pelajaran_id',
        'materi_pembelajaran_id',
        'tingkat',
        'fase',
        'semester',
        'kelas_type',
        'deskripsi',
        'urutan',
        'dibuat_oleh_guru_id',
    ];

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class);
    }

    public function materi(): BelongsTo
    {
        return $this->belongsTo(MateriPembelajaran::class, 'materi_pembelajaran_id');
    }

    public function dibuatOlehGuru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'dibuat_oleh_guru_id');
    }

    /**
     * Aturan fase Kurikulum Merdeka yang dipakai sekolah ini:
     * - Tingkat 10 -> Fase E
     * - Tingkat 11/12 Reguler -> Fase F
     * - Tingkat 11/12 Pilihan -> Fase F+
     */
    public static function hitungFase(string $tingkat, string $kelasType): string
    {
        if ($tingkat === '10') {
            return 'E';
        }

        return $kelasType === 'pilihan' ? 'F+' : 'F';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
