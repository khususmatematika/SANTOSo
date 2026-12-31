<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class PelanggaranSiswa extends Model
{
    use LogsActivity;

    protected $table = 'pelanggaran_siswa';

    protected $fillable = [
        'tahun_ajaran_id',
        'semester',
        'siswa_id',
        'jenis_pelanggaran_id',
        'tanggal',
        'poin',
        'status_poin',
        'urutan_ke',
        'dikonfirmasi_oleh',
        'dikonfirmasi_at',
        'catatan_konfirmasi',
        'keterangan',
        'dicatat_oleh',
    ];

    /** Poin dihitung hanya bila sudah diterapkan oleh tatib. */
    public const POIN_DITERAPKAN = 'diterapkan';
    public const POIN_MENUNGGU = 'menunggu';
    public const POIN_PEMBINAAN = 'pembinaan';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'poin' => 'integer',
            'dikonfirmasi_at' => 'datetime',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisPelanggaran::class, 'jenis_pelanggaran_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
