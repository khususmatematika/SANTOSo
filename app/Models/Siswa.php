<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Siswa extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'siswa';

    protected $fillable = ['user_id', 'nama', 'nis', 'nisn', 'jenis_kelamin', 'agama', 'no_whatsapp', 'status', 'profil_dikonfirmasi_at'];

    protected function casts(): array
    {
        return ['profil_dikonfirmasi_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orangTua(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'orang_tua_siswa', 'siswa_id', 'user_id')
            ->withPivot('hubungan')
            ->withTimestamps();
    }

    public function anggotaKelas(): HasMany
    {
        return $this->hasMany(AnggotaKelas::class);
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(PresensiSiswa::class);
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
