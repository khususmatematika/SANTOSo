<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class PengaturanCetak extends Model
{
    use LogsActivity;

    protected $table = 'pengaturan_cetak';

    protected $fillable = [
        'logo_kop_path',
        'kop_tinggi_logo',
        'kop_gaya',
        'baris_pemerintah',
        'baris_dinas',
        'nama_sekolah',
        'alamat_sekolah',
        'kontak_sekolah',
        'template_desain',
        'nama_penandatangan',
        'jabatan_penandatangan',
        'nip_kepala_sekolah',
        'kota_penerbitan',
        'tanggal_rapor',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_rapor' => 'date',
            'kop_gaya' => 'array',
        ];
    }

    /** Ukuran (pt) dan tebal/tidak untuk 5 baris kop. */
    public const GAYA_DEFAULT = [
        ['ukuran' => 13, 'tebal' => true],
        ['ukuran' => 13, 'tebal' => true],
        ['ukuran' => 20, 'tebal' => true],
        ['ukuran' => 10, 'tebal' => false],
        ['ukuran' => 10, 'tebal' => false],
    ];

    /** @return array<int, array{ukuran: int, tebal: bool}> */
    public function gayaKop(): array
    {
        $tersimpan = is_array($this->kop_gaya) ? $this->kop_gaya : [];

        return collect(self::GAYA_DEFAULT)->map(fn ($d, $i) => [
            'ukuran' => (int) ($tersimpan[$i]['ukuran'] ?? $d['ukuran']),
            'tebal' => (bool) ($tersimpan[$i]['tebal'] ?? $d['tebal']),
        ])->all();
    }

    public static function instance(): self
    {
        return static::firstOrCreate(['id' => 1], [
            'baris_pemerintah' => 'PEMERINTAH PROVINSI JAWA TIMUR',
            'baris_dinas' => 'DINAS PENDIDIKAN',
            'nama_sekolah' => 'SMA NEGERI 1 TUREN',
            'alamat_sekolah' => 'Jalan Mayjend Panjaitan 65 Turen, Malang 65175, Telp (0341) 824711',
            'kontak_sekolah' => 'Laman: www.smanegeri1turen.sch.id, pos-el: admin@smanegeri1turen.sch.id',
            'jabatan_penandatangan' => 'Kepala Sekolah',
            'kota_penerbitan' => 'Turen',
        ]);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
