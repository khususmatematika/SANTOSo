<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PrestasiSiswa extends Model
{
    protected $table = 'prestasi_siswa';

    public const TINGKAT = [
        'sekolah' => 'Sekolah',
        'kecamatan' => 'Kecamatan',
        'kabupaten' => 'Kabupaten/Kota',
        'provinsi' => 'Provinsi',
        'nasional' => 'Nasional',
        'internasional' => 'Internasional',
    ];

    public const JENIS = ['perorangan' => 'Perorangan', 'beregu' => 'Beregu'];

    public const BIDANG = [
        'akademik' => 'Akademik',
        'olahraga' => 'Olahraga',
        'seni' => 'Seni',
        'keagamaan' => 'Keagamaan',
        'lainnya' => 'Lainnya',
    ];

    public const STATUS = [
        'menunggu_wali' => 'Menunggu verifikasi wali kelas',
        'ditolak_wali' => 'Ditolak wali kelas',
        'disetujui_wali' => 'Terverifikasi',
        'menunggu_tatib' => 'Menunggu keputusan tatib (poin)',
        'poin_disetujui' => 'Poin disetujui',
        'poin_ditolak' => 'Poin ditolak tatib',
    ];

    protected $fillable = [
        'tahun_ajaran_id', 'semester', 'siswa_id', 'nama_prestasi', 'bidang', 'tingkat', 'jenis', 'nama_tim',
        'peringkat', 'penyelenggara', 'tanggal', 'piagam_path', 'piagam_nama', 'gunakan_poin', 'poin_usulan',
        'status', 'diverifikasi_wali_oleh', 'diverifikasi_wali_at', 'catatan_wali', 'poin_diterapkan',
        'diputuskan_tatib_oleh', 'diputuskan_tatib_at', 'catatan_tatib',
        'eligible_dicabut', 'eligible_dicabut_oleh', 'eligible_dicabut_at', 'eligible_dicabut_catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'gunakan_poin' => 'boolean',
            'diverifikasi_wali_at' => 'datetime',
            'diputuskan_tatib_at' => 'datetime',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function piagamUrl(): string
    {
        return Storage::disk('public')->url($this->piagam_path);
    }

    /** Representasi umum untuk dikirim ke halaman. */
    public function ringkas(): array
    {
        return [
            'id' => $this->id,
            'siswa_id' => $this->siswa_id,
            'siswa_nama' => $this->siswa?->nama,
            'siswa_nis' => $this->siswa?->nis,
            'nama_prestasi' => $this->nama_prestasi,
            'bidang' => self::BIDANG[$this->bidang] ?? $this->bidang,
            'tingkat' => $this->tingkat,
            'tingkat_label' => self::TINGKAT[$this->tingkat] ?? $this->tingkat,
            'jenis' => $this->jenis,
            'jenis_label' => self::JENIS[$this->jenis] ?? $this->jenis,
            'nama_tim' => $this->nama_tim,
            'peringkat' => $this->peringkat,
            'penyelenggara' => $this->penyelenggara,
            'tanggal' => $this->tanggal?->locale('id')->translatedFormat('d M Y'),
            'piagam_url' => $this->piagamUrl(),
            'piagam_nama' => $this->piagam_nama,
            'gunakan_poin' => $this->gunakan_poin,
            'poin_usulan' => $this->poin_usulan,
            'poin_diterapkan' => $this->poin_diterapkan,
            'status' => $this->status,
            'status_label' => self::STATUS[$this->status] ?? $this->status,
            'catatan_wali' => $this->catatan_wali,
            'catatan_tatib' => $this->catatan_tatib,
            'diajukan' => $this->created_at?->locale('id')->translatedFormat('d M Y'),
        ];
    }
}
