<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class KehadiranGuru extends Model
{
    use LogsActivity;

    protected $table = 'kehadiran_guru';

    public const STATUS = ['hadir', 'sakit', 'izin', 'dinas_luar', 'tanpa_keterangan'];

    /** Status yang berarti guru tidak berada di sekolah (jurnal tidak ditagih). */
    public const STATUS_TIDAK_DI_SEKOLAH = ['sakit', 'izin', 'dinas_luar'];

    protected $fillable = ['tahun_ajaran_id', 'guru_id', 'tanggal', 'status', 'keterangan', 'dicatat_oleh'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['guru_id', 'tanggal', 'status', 'keterangan'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
