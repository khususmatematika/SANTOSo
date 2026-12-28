<?php

namespace App\Services\Akademik;

use App\Models\AnggotaKelas;
use App\Models\KelasReguler;
use App\Models\Siswa;
use Illuminate\Support\Collection;

class KelasService
{
    /**
     * Siswa AKTIF pada sebuah kelas (reguler/pilihan) untuk satu tahun ajaran, urut nama.
     *
     * @return Collection<int, Siswa>
     */
    public function siswaDiKelas(string $type, int $kelasId, int $tahunAjaranId): Collection
    {
        return AnggotaKelas::with('siswa')
            ->where('kelas_type', $type)
            ->where('kelas_id', $kelasId)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->get()
            ->pluck('siswa')
            ->filter(fn (?Siswa $s) => $s && $s->status === 'aktif')
            ->sortBy('nama')
            ->values();
    }

    /** Daftar kelas reguler pada tahun ajaran tertentu. */
    public function kelasReguler(int $tahunAjaranId): Collection
    {
        return KelasReguler::with('waliKelas.user')
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();
    }

    /** Kelas reguler seorang siswa pada tahun ajaran tertentu. */
    public function kelasRegulerSiswa(int $siswaId, int $tahunAjaranId): ?KelasReguler
    {
        $anggota = AnggotaKelas::where('siswa_id', $siswaId)
            ->where('kelas_type', 'reguler')
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->first();

        return $anggota ? KelasReguler::with('waliKelas.user')->find($anggota->kelas_id) : null;
    }

    /**
     * Peta siswa_id => nama kelas reguler (untuk menampilkan kolom "Kelas" di tabel).
     *
     * @param  array<int, int>  $siswaIds
     * @return array<int, string>
     */
    public function petaKelasReguler(array $siswaIds, int $tahunAjaranId): array
    {
        if (empty($siswaIds)) {
            return [];
        }

        $rows = AnggotaKelas::where('kelas_type', 'reguler')
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->whereIn('siswa_id', $siswaIds)
            ->get(['siswa_id', 'kelas_id']);

        $kelas = KelasReguler::whereIn('id', $rows->pluck('kelas_id')->unique())->pluck('nama_kelas', 'id');

        return $rows->mapWithKeys(fn ($r) => [$r->siswa_id => $kelas[$r->kelas_id] ?? '-'])->all();
    }

    /**
     * ID siswa yang menjadi anggota sebuah kelas reguler.
     *
     * @return array<int, int>
     */
    public function idSiswaKelasReguler(int $kelasRegulerId, int $tahunAjaranId): array
    {
        return AnggotaKelas::where('kelas_type', 'reguler')
            ->where('kelas_id', $kelasRegulerId)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->pluck('siswa_id')
            ->all();
    }
}
