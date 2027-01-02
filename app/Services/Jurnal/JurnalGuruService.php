<?php

namespace App\Services\Jurnal;

use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JurnalMengajar;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Data jurnal mengajar untuk guru: jadwal per tanggal, jurnal belum diisi, dan rekap bulanan.
 * Dipakai halaman Jurnal Mengajar, Dashboard Guru, dan cetak rekap.
 */
class JurnalGuruService
{
    private function kegiatan(): KegiatanSekolahService
    {
        return app(KegiatanSekolahService::class);
    }

    public function batasHari(): int
    {
        return (int) config('santoso.batas_isi_jurnal_hari');
    }

    /** @return Collection<int, JadwalPelajaran> */
    public function jadwalGuru(?Guru $guru, ?TahunAjaran $ta): Collection
    {
        if (! $guru || ! $ta) {
            return collect();
        }

        return JadwalPelajaran::with(['pembelajaran.mataPelajaran', 'pembelajaran.kelas'])
            ->where('tahun_ajaran_id', $ta->id)
            ->where('semester', $ta->semester_aktif)
            ->whereHas('pembelajaran', fn ($q) => $q->where('guru_id', $guru->id))
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();
    }

    /** Jadwal mengajar pada satu tanggal, lengkap dengan status jurnal. */
    public function jadwalTanggal(Collection $jadwalGuru, Carbon $tanggal): Collection
    {
        $jadwal = $jadwalGuru->where('hari', $tanggal->dayOfWeekIso);

        $terisi = JurnalMengajar::whereIn('jadwal_pelajaran_id', $jadwal->pluck('id'))
            ->whereDate('tanggal', $tanggal->toDateString())
            ->pluck('id', 'jadwal_pelajaran_id');

        $awal = today()->subDays($this->batasHari());
        $kegiatan = $this->kegiatan()->peta($jadwal, $tanggal);

        return $jadwal->map(fn (JadwalPelajaran $j) => [
            'kegiatan' => $kegiatan->get($j->id),
            'jadwal_id' => $j->id,
            'jam' => substr($j->jam_mulai, 0, 5).' - '.substr($j->jam_selesai, 0, 5),
            'mata_pelajaran' => $j->pembelajaran?->mataPelajaran?->nama ?? '-',
            'kelas' => $j->pembelajaran?->kelas?->nama_kelas ?? '-',
            'ruang' => $j->ruang,
            'terisi' => $terisi->has($j->id) || $kegiatan->has($j->id),
            'bisa_diisi' => ! $kegiatan->has($j->id) && $tanggal->lte(today()) && $tanggal->gte($awal),
        ])->values();
    }

    /** Jadwal yang jurnalnya belum diisi pada hari-hari sebelumnya (dalam batas pengisian). */
    public function belumTerisi(Collection $jadwalGuru, ?TahunAjaran $ta): Collection
    {
        if (! $ta) {
            return collect();
        }

        $batas = $this->batasHari();

        $terisi = JurnalMengajar::whereIn('jadwal_pelajaran_id', $jadwalGuru->pluck('id'))
            ->whereBetween('tanggal', [today()->subDays($batas)->toDateString(), today()->toDateString()])
            ->get()
            ->mapWithKeys(fn (JurnalMengajar $j) => [$j->jadwal_pelajaran_id.'|'.$j->tanggal->toDateString() => true]);

        $hasil = collect();

        for ($i = 1; $i <= $batas; $i++) {
            $tgl = today()->subDays($i);

            if ($tgl->lt($ta->tanggal_mulai) || $tgl->gt($ta->tanggal_selesai)) {
                continue;
            }

            foreach ($jadwalGuru->where('hari', $tgl->dayOfWeekIso) as $j) {
                if (! $terisi->has($j->id.'|'.$tgl->toDateString()) && ! $this->kegiatan()->untukJadwal($j, $tgl)) {
                    $hasil->push([
                        'jadwal_id' => $j->id,
                        'tanggal' => $tgl->toDateString(),
                        'label_tanggal' => $tgl->locale('id')->translatedFormat('l, d F Y'),
                        'jam' => substr($j->jam_mulai, 0, 5).' - '.substr($j->jam_selesai, 0, 5),
                        'mata_pelajaran' => $j->pembelajaran?->mataPelajaran?->nama ?? '-',
                        'kelas' => $j->pembelajaran?->kelas?->nama_kelas ?? '-',
                    ]);
                }
            }
        }

        return $hasil->values();
    }

    /**
     * Rekap jurnal satu bulan.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function rekap(?Guru $guru, ?TahunAjaran $ta, string $bulan, ?int $pembelajaranId = null): Collection
    {
        if (! $guru || ! $ta) {
            return collect();
        }

        try {
            $awalBulan = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfMonth();
        } catch (\Throwable) {
            $awalBulan = today()->startOfMonth();
        }

        $awal = today()->subDays($this->batasHari());
        $kegiatanRows = $this->barisKegiatan($guru, $ta, $awalBulan, $pembelajaranId);

        return JurnalMengajar::with(['pembelajaran.mataPelajaran', 'pembelajaran.kelas'])
            ->withCount([
                'presensi as jml_hadir' => fn ($q) => $q->where('status_awal', 'hadir'),
                'presensi as jml_tidak_masuk' => fn ($q) => $q->where('status_awal', 'tidak_masuk'),
                'presensi as jml_dispen' => fn ($q) => $q->where('status_awal', 'dispen'),
            ])
            ->where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $ta->id)
            ->whereBetween('tanggal', [$awalBulan->toDateString(), $awalBulan->copy()->endOfMonth()->toDateString()])
            ->when($pembelajaranId, fn ($q) => $q->where('pembelajaran_id', $pembelajaranId))
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->get()
            ->map(fn (JurnalMengajar $j) => [
                'id' => $j->id,
                'jadwal_id' => $j->jadwal_pelajaran_id,
                'tanggal' => $j->tanggal->toDateString(),
                'label_tanggal' => $j->tanggal->locale('id')->translatedFormat('d M Y'),
                'jam' => substr($j->jam_mulai, 0, 5).'-'.substr($j->jam_selesai, 0, 5),
                'mata_pelajaran' => $j->pembelajaran?->mataPelajaran?->nama ?? '-',
                'kelas' => $j->pembelajaran?->kelas?->nama_kelas ?? '-',
                'materi' => $j->materi,
                'hadir' => $j->jml_hadir,
                'tidak_masuk' => $j->jml_tidak_masuk,
                'dispen' => $j->jml_dispen,
                'bisa_diubah' => $j->jadwal_pelajaran_id !== null && $j->tanggal->gte($awal),
            ])
            ->concat($kegiatanRows)
            ->sortBy([['tanggal', 'desc'], ['jam', 'desc']])
            ->values();
    }

    /** Baris jurnal otomatis untuk jam mengajar yang bertepatan dengan kegiatan sekolah. */
    public function barisKegiatan(Guru $guru, TahunAjaran $ta, Carbon $awalBulan, ?int $pembelajaranId): Collection
    {
        $jadwal = $this->jadwalGuru($guru, $ta)->when($pembelajaranId, fn ($c) => $c->where('pembelajaran_id', $pembelajaranId));
        $akhir = $awalBulan->copy()->endOfMonth()->min(today());
        $hasil = collect();

        for ($tgl = $awalBulan->copy(); $tgl->lte($akhir); $tgl->addDay()) {
            if ($tgl->lt($ta->tanggal_mulai) || $tgl->gt($ta->tanggal_selesai)) {
                continue;
            }

            foreach ($jadwal->where('hari', $tgl->dayOfWeekIso) as $j) {
                $nama = $this->kegiatan()->untukJadwal($j, $tgl);

                if ($nama) {
                    $hasil->push([
                        'id' => null,
                        'jadwal_id' => $j->id,
                        'tanggal' => $tgl->toDateString(),
                        'label_tanggal' => $tgl->locale('id')->translatedFormat('d M Y'),
                        'jam' => substr($j->jam_mulai, 0, 5).'-'.substr($j->jam_selesai, 0, 5),
                        'mata_pelajaran' => $j->pembelajaran?->mataPelajaran?->nama ?? '-',
                        'kelas' => $j->pembelajaran?->kelas?->nama_kelas ?? '-',
                        'materi' => 'Kegiatan sekolah: '.$nama,
                        'kegiatan' => true,
                        'hadir' => 0,
                        'tidak_masuk' => 0,
                        'dispen' => 0,
                        'bisa_diubah' => false,
                    ]);
                }
            }
        }

        return $hasil;
    }
}
