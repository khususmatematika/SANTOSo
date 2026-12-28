<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JurnalPembinaanWali extends Model
{
    protected $table = 'jurnal_pembinaan_wali';

    public const BIDANG = [
        'akademik' => 'Akademik / belajar',
        'kedisiplinan' => 'Kedisiplinan',
        'kehadiran' => 'Kehadiran',
        'karakter' => 'Karakter dan sosial',
        'pribadi_keluarga' => 'Pribadi / keluarga',
        'prestasi' => 'Prestasi dan minat',
        'lainnya' => 'Lainnya',
    ];

    public const STATUS = [
        'selesai' => 'Selesai',
        'dipantau' => 'Dipantau',
        'rujuk_bk' => 'Dirujuk ke BK',
    ];

    protected $fillable = [
        'tahun_ajaran_id', 'semester', 'guru_id', 'kelas_reguler_id', 'siswa_id', 'sasaran', 'tanggal',
        'bidang', 'topik', 'uraian', 'tindakan', 'tindak_lanjut', 'status',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function penangananBk(): HasOne
    {
        return $this->hasOne(PenangananBk::class, 'jurnal_pembinaan_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(KelasReguler::class, 'kelas_reguler_id');
    }
}
