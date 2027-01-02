<?php

namespace App\Services\Jurnal;

use App\Models\JadwalPelajaran;
use App\Models\KegiatanSekolah;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Kegiatan sekolah yang beririsan dengan jam mengajar. Pada jam tersebut guru tidak wajib mengisi jurnal;
 * jurnal guru terisi otomatis dengan nama kegiatan.
 */
class KegiatanSekolahService
{
    /** @var array<string, Collection<int, KegiatanSekolah>> */
    private array $cache = [];

    /** @return Collection<int, KegiatanSekolah> */
    public function pada(Carbon $tanggal): Collection
    {
        $kunci = $tanggal->toDateString();

        return $this->cache[$kunci] ??= KegiatanSekolah::with('kelas:id')
            ->whereDate('tanggal_mulai', '<=', $kunci)
            ->whereDate('tanggal_selesai', '>=', $kunci)
            ->get();
    }

    /** Nama kegiatan (digabung) yang beririsan dengan sesi jadwal pada tanggal itu, atau null. */
    public function untukJadwal(JadwalPelajaran $j, Carbon $tanggal): ?string
    {
        $daftar = $this->pada($tanggal);

        if ($daftar->isEmpty()) {
            return null;
        }

        $p = $j->pembelajaran;
        $mulai = substr((string) $j->jam_mulai, 0, 5);
        $selesai = substr((string) $j->jam_selesai, 0, 5);

        $nama = $daftar->filter(function (KegiatanSekolah $k) use ($p, $mulai, $selesai) {
            if (! (substr((string) $k->jam_mulai, 0, 5) < $selesai && substr((string) $k->jam_selesai, 0, 5) > $mulai)) {
                return false;
            }

            if ($k->sasaran === 'semua') {
                return true;
            }

            if (! $p) {
                return false;
            }

            // Per tingkat berlaku untuk kelas reguler maupun kelas pilihan (mapel pilihan).
            if ($k->sasaran === 'tingkat') {
                return (string) $p->kelas?->tingkat === (string) $k->tingkat;
            }

            // Per kelas: hanya kelas reguler yang dipilih.
            return $p->kelas_type === 'reguler' && $k->kelas->contains('id', $p->kelas_id);
        })->pluck('nama')->unique()->values();

        return $nama->isEmpty() ? null : $nama->implode(', ');
    }

    /** jadwal_id => nama kegiatan, untuk banyak jadwal pada satu tanggal. */
    public function peta(Collection $jadwal, Carbon $tanggal): Collection
    {
        return $jadwal->mapWithKeys(fn (JadwalPelajaran $j) => [$j->id => $this->untukJadwal($j, $tanggal)])->filter();
    }
}
