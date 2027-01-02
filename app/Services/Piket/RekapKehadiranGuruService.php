<?php

namespace App\Services\Piket;

use App\Models\JadwalPelajaran;
use App\Models\JurnalMengajar;
use App\Models\KehadiranGuru;
use App\Models\TahunAjaran;
use App\Models\TugasPengganti;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

/**
 * Rekap kehadiran guru per sesi mengajar pada suatu rentang tanggal.
 * Status sesi: hadir (jurnal terisi) > sakit/izin/dinas luar/tanpa keterangan (catatan piket atau tugas pengganti) > belum isi jurnal.
 */
class RekapKehadiranGuruService
{
    public const STATUS = ['hadir', 'sakit', 'izin', 'dinas_luar', 'tanpa_keterangan', 'belum_jurnal'];

    /** Rentang semester aktif: ganjil = awal TA s.d. 31 Des, genap = 1 Jan s.d. akhir TA. */
    public function rentangSemester(TahunAjaran $ta): array
    {
        $mulai = $ta->tanggal_mulai->copy()->startOfDay();
        $selesai = $ta->tanggal_selesai->copy()->startOfDay();
        $akhirGanjil = Carbon::create($mulai->year, 12, 31)->startOfDay();

        if ($ta->semester_aktif === 'genap') {
            $awalGenap = $akhirGanjil->copy()->addDay();

            return [$awalGenap->gt($selesai) ? $mulai : $awalGenap, $selesai];
        }

        return [$mulai, $akhirGanjil->gt($selesai) ? $selesai : $akhirGanjil];
    }

    /**
     * @return array{guru: array<int, array<string, mixed>>, total: array<string, int>, sesi: array<int, array<string, mixed>>}
     */
    public function hitung(TahunAjaran $ta, Carbon $dari, Carbon $sampai, ?int $mapelId = null, bool $denganSesi = false): array
    {
        // Hanya sesi yang sudah lewat/berlangsung hari ini yang dihitung; tanggal di luar tahun ajaran diabaikan.
        $sampai = $sampai->copy()->min(today());
        $dari = $dari->copy()->max($ta->tanggal_mulai->copy()->startOfDay());
        $sampai = $sampai->min($ta->tanggal_selesai->copy()->startOfDay());

        $kosong = ['guru' => [], 'total' => $this->nolStatus(), 'sesi' => []];

        if ($dari->gt($sampai)) {
            return $kosong;
        }

        $jadwal = JadwalPelajaran::with(['pembelajaran.mataPelajaran', 'pembelajaran.kelas', 'pembelajaran.guru.user'])
            ->where('tahun_ajaran_id', $ta->id)
            ->where('semester', $ta->semester_aktif)
            ->when($mapelId, fn ($q) => $q->whereHas('pembelajaran', fn ($p) => $p->where('mata_pelajaran_id', $mapelId)))
            ->orderBy('jam_mulai')
            ->get()
            ->filter(fn (JadwalPelajaran $j) => $j->pembelajaran?->guru)
            ->groupBy('hari');

        if ($jadwal->isEmpty()) {
            return $kosong;
        }

        $idJadwal = $jadwal->flatten(1)->pluck('id');
        $rentang = [$dari->toDateString(), $sampai->toDateString()];

        $jurnal = JurnalMengajar::whereIn('jadwal_pelajaran_id', $idJadwal)
            ->whereBetween('tanggal', $rentang)
            ->get(['jadwal_pelajaran_id', 'tanggal'])
            ->mapWithKeys(fn ($j) => [$j->jadwal_pelajaran_id.'|'.$j->tanggal->toDateString() => true]);

        $kehadiran = KehadiranGuru::whereBetween('tanggal', $rentang)
            ->get()
            ->mapWithKeys(fn ($k) => [$k->guru_id.'|'.$k->tanggal->toDateString() => $k->status]);

        $tugas = TugasPengganti::whereIn('jadwal_pelajaran_id', $idJadwal)
            ->whereBetween('tanggal', $rentang)
            ->get(['jadwal_pelajaran_id', 'tanggal', 'alasan'])
            ->mapWithKeys(fn ($t) => [$t->jadwal_pelajaran_id.'|'.$t->tanggal->toDateString() => $t->alasan]);

        $guru = [];
        $total = $this->nolStatus();
        $sesiList = [];

        foreach (CarbonPeriod::create($dari, $sampai) as $tgl) {
            $hari = $tgl->dayOfWeekIso;

            if ($hari > 5 || ! $jadwal->has($hari)) {
                continue;
            }

            $tglStr = $tgl->toDateString();

            foreach ($jadwal->get($hari) as $j) {
                $p = $j->pembelajaran;
                $gid = (int) $p->guru_id;
                $kunci = $j->id.'|'.$tglStr;

                if ($jurnal->has($kunci) || app(\App\Services\Jurnal\KegiatanSekolahService::class)->untukJadwal($j, $tgl)) {
                    $status = 'hadir';
                } elseif ($k = $kehadiran->get($gid.'|'.$tglStr)) {
                    $status = $k === 'hadir' ? 'belum_jurnal' : $k;
                } elseif ($a = $tugas->get($kunci)) {
                    $status = match ($a) {
                        'sakit' => 'sakit',
                        'dinas_luar' => 'dinas_luar',
                        default => 'izin',
                    };
                } else {
                    $status = 'belum_jurnal';
                }

                $guru[$gid] ??= [
                    'guru_id' => $gid,
                    'nama' => $p->guru->user?->nama ?? '-',
                    'sesi' => 0,
                    ...$this->nolStatus(),
                    'rincian' => [],
                ];

                $guru[$gid]['sesi']++;
                $guru[$gid][$status]++;
                $total[$status]++;

                $kunciR = $p->id;
                $guru[$gid]['rincian'][$kunciR] ??= [
                    'mata_pelajaran' => $p->mataPelajaran?->nama ?? '-',
                    'kelas' => $p->kelas?->nama_kelas ?? '-',
                    'sesi' => 0,
                    ...$this->nolStatus(),
                ];
                $guru[$gid]['rincian'][$kunciR]['sesi']++;
                $guru[$gid]['rincian'][$kunciR][$status]++;

                if ($denganSesi) {
                    $sesiList[] = [
                        'guru_id' => $gid,
                        'tanggal' => $tglStr,
                        'jam' => substr($j->jam_mulai, 0, 5).' - '.substr($j->jam_selesai, 0, 5),
                        'kelas' => $p->kelas?->nama_kelas ?? '-',
                        'mata_pelajaran' => $p->mataPelajaran?->nama ?? '-',
                        'status' => $status,
                    ];
                }
            }
        }

        $hasil = collect($guru)->map(function (array $g) {
            $g['persen'] = $g['sesi'] > 0 ? (int) round($g['hadir'] / $g['sesi'] * 100) : 0;
            $g['rincian'] = collect($g['rincian'])
                ->map(function (array $r) {
                    $r['persen'] = $r['sesi'] > 0 ? (int) round($r['hadir'] / $r['sesi'] * 100) : 0;

                    return $r;
                })
                ->sort(fn ($a, $b) => strnatcasecmp($a['mata_pelajaran'], $b['mata_pelajaran']) ?: strnatcasecmp($a['kelas'], $b['kelas']))
                ->values()->all();

            return $g;
        })->sort(fn ($a, $b) => strnatcasecmp($a['nama'], $b['nama']))->values()->all();

        $total['sesi'] = array_sum($total);
        $total['persen'] = $total['sesi'] > 0 ? (int) round($total['hadir'] / $total['sesi'] * 100) : 0;

        return ['guru' => $hasil, 'total' => $total, 'sesi' => $sesiList];
    }

    /** @return array<string, int> */
    private function nolStatus(): array
    {
        return array_fill_keys(self::STATUS, 0);
    }
}
