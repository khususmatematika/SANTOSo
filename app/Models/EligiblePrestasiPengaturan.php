<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Bobot nilai rapor dan prestasi (sertifikat) untuk potensi eligible, diatur oleh BK. */
class EligiblePrestasiPengaturan extends Model
{
    protected $table = 'eligible_prestasi_pengaturan';

    /** Kategori peringkat yang dikenali dari isian bebas "peringkat". */
    public const KATEGORI = ['juara1' => 'Juara 1', 'juara2' => 'Juara 2', 'juara3' => 'Juara 3', 'harapan' => 'Harapan / Finalis', 'peserta' => 'Peserta / lainnya'];

    public const MATRIKS_BAWAAN = [
        'sekolah' => ['juara1' => 20, 'juara2' => 15, 'juara3' => 10, 'harapan' => 5, 'peserta' => 2],
        'kecamatan' => ['juara1' => 30, 'juara2' => 25, 'juara3' => 20, 'harapan' => 10, 'peserta' => 5],
        'kabupaten' => ['juara1' => 50, 'juara2' => 40, 'juara3' => 30, 'harapan' => 15, 'peserta' => 8],
        'provinsi' => ['juara1' => 70, 'juara2' => 60, 'juara3' => 50, 'harapan' => 25, 'peserta' => 10],
        'nasional' => ['juara1' => 100, 'juara2' => 90, 'juara3' => 80, 'harapan' => 40, 'peserta' => 20],
        'internasional' => ['juara1' => 100, 'juara2' => 100, 'juara3' => 100, 'harapan' => 60, 'peserta' => 30],
    ];

    protected $fillable = ['aktif', 'bobot_rapor', 'bobot_prestasi', 'skor_maks', 'bidang', 'matriks', 'diubah_oleh'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'bobot_rapor' => 'float', 'bobot_prestasi' => 'float', 'skor_maks' => 'float', 'bidang' => 'array', 'matriks' => 'array'];
    }

    /** Pengaturan tersimpan, atau nilai bawaan bila belum pernah disimpan. */
    public static function ambil(): array
    {
        $p = static::first();

        return [
            'aktif' => $p?->aktif ?? false,
            'bobot_rapor' => $p?->bobot_rapor ?? 90.0,
            'bobot_prestasi' => $p?->bobot_prestasi ?? 10.0,
            'skor_maks' => $p?->skor_maks ?? 100.0,
            'bidang' => $p?->bidang ?? array_keys(PrestasiSiswa::BIDANG),
            'matriks' => array_replace_recursive(self::MATRIKS_BAWAAN, $p?->matriks ?? []),
        ];
    }
}
