<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class PresensiSiswa extends Model
{
    use LogsActivity;

    protected $table = 'presensi_siswa';

    /** Status yang boleh diisi guru. */
    public const STATUS_GURU = ['hadir', 'tidak_masuk', 'dispen'];

    /** Status final yang boleh ditetapkan tatib untuk siswa yang diisi "tidak masuk" oleh guru. */
    public const STATUS_TATIB = ['tidak_masuk', 'sakit', 'izin', 'alpa'];

    protected $fillable = [
        'jurnal_mengajar_id',
        'siswa_id',
        'tahun_ajaran_id',
        'status',
        'status_awal',
        'keterangan',
        'dispensasi_id',
        'izin_id',
        'catatan_tatib',
        'diverifikasi_oleh',
        'diverifikasi_at',
    ];

    protected function casts(): array
    {
        return [
            'diverifikasi_at' => 'datetime',
        ];
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(JurnalMengajar::class, 'jurnal_mengajar_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'keterangan', 'catatan_tatib'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
