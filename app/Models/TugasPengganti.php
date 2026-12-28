<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Tugas yang dikirim guru berhalangan untuk satu sesi jadwal pada tanggal tertentu. */
class TugasPengganti extends Model
{
    protected $table = 'tugas_pengganti';

    public const ALASAN = ['sakit' => 'Sakit', 'izin' => 'Izin', 'dinas_luar' => 'Dinas luar', 'lainnya' => 'Lainnya'];

    protected $fillable = [
        'tahun_ajaran_id', 'guru_id', 'jadwal_pelajaran_id', 'pembelajaran_id', 'tanggal',
        'alasan', 'judul', 'instruksi', 'tautan', 'lampiran_path', 'lampiran_nama',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPelajaran::class, 'jadwal_pelajaran_id');
    }

    public function pembelajaran(): BelongsTo
    {
        return $this->belongsTo(Pembelajaran::class);
    }

    public function lampiranUrl(): ?string
    {
        return $this->lampiran_path ? Storage::disk('public')->url($this->lampiran_path) : null;
    }
}
