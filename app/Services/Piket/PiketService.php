<?php

namespace App\Services\Piket;

use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JurnalMengajar;
use App\Models\KehadiranGuru;
use App\Models\PengingatGuru;
use App\Models\TahunAjaran;
use App\Models\TugasPengganti;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PiketService
{
    public const NAMA_STATUS_SESI = ['terisi', 'tugas', 'terlambat', 'berlangsung', 'belum_mulai'];

    public const RINGKASAN_KOSONG = [
        'total' => 0, 'terisi' => 0, 'tugas' => 0, 'terlambat' => 0, 'berlangsung' => 0, 'belum_mulai' => 0,
        'guru_perlu_diingatkan' => 0, 'guru_total' => 0, 'guru_hadir' => 0, 'guru_berhalangan' => 0, 'guru_belum_isi' => 0,
    ];

    /**
     * Ringkasan jurnal & kehadiran guru pada satu tanggal, dikelompokkan per guru.
     *
     * @return array{guru: array<int, array<string, mixed>>, ringkasan: array<string, int>, hariLibur: bool}
     */
    public function ringkasan(Carbon $tanggal, TahunAjaran $ta): array
    {
        $hari = $tanggal->dayOfWeekIso;

        $kosong = [
            'guru' => [],
            'ringkasan' => self::RINGKASAN_KOSONG,
            'hariLibur' => $hari > 5,
        ];

        if ($hari > 5) {
            return $kosong;
        }

        $jadwal = JadwalPelajaran::with(['pembelajaran.mataPelajaran', 'pembelajaran.kelas', 'pembelajaran.guru.user'])
            ->where('tahun_ajaran_id', $ta->id)
            ->where('semester', $ta->semester_aktif)
            ->where('hari', $hari)
            ->orderBy('jam_mulai')
            ->get();

        if ($jadwal->isEmpty()) {
            return $kosong;
        }

        $jurnal = JurnalMengajar::whereIn('jadwal_pelajaran_id', $jadwal->pluck('id'))
            ->whereDate('tanggal', $tanggal->toDateString())
            ->get()
            ->keyBy('jadwal_pelajaran_id');

        $tugas = TugasPengganti::whereDate('tanggal', $tanggal->toDateString())
            ->whereIn('jadwal_pelajaran_id', $jadwal->pluck('id'))
            ->get()
            ->keyBy('jadwal_pelajaran_id');

        $kehadiran = KehadiranGuru::whereDate('tanggal', $tanggal->toDateString())->get()->keyBy('guru_id');

        $pengingat = PengingatGuru::whereDate('tanggal', $tanggal->toDateString())
            ->orderByDesc('id')
            ->get()
            ->groupBy('guru_id');

        $kegiatan = app(\App\Services\Jurnal\KegiatanSekolahService::class)->peta($jadwal, $tanggal);

        $sesi = $jadwal->map(function (JadwalPelajaran $j) use ($jurnal, $tanggal, $tugas, $kegiatan) {
            $terisi = $jurnal->has($j->id) || $kegiatan->has($j->id);
            $t = $tugas->get($j->id);

            return [
                'jadwal_id' => $j->id,
                'guru_id' => (int) $j->pembelajaran?->guru_id,
                'guru_nama' => $j->pembelajaran?->guru?->user?->nama ?? '-',
                'jam' => substr($j->jam_mulai, 0, 5).' - '.substr($j->jam_selesai, 0, 5),
                'kelas' => $j->pembelajaran?->kelas?->nama_kelas ?? '-',
                'mata_pelajaran' => $j->pembelajaran?->mataPelajaran?->nama ?? '-',
                'status' => $terisi ? 'terisi' : ($t ? 'tugas' : $this->statusSesi($tanggal, $j, false)),
                'materi' => $jurnal->get($j->id)?->materi ?? ($kegiatan->has($j->id) ? 'Kegiatan sekolah: '.$kegiatan->get($j->id) : null),
                'tugas_judul' => $t?->judul,
            ];
        });

        $guru = $sesi->groupBy('guru_id')->map(function (Collection $items, int $guruId) use ($kehadiran, $pengingat, $tugas, $jadwal) {
            $h = $kehadiran->get($guruId);
            $terlambat = $items->where('status', 'terlambat')->count();
            $tidakDiSekolah = $h && in_array($h->status, [...KehadiranGuru::STATUS_TIDAK_DI_SEKOLAH, 'tanpa_keterangan'], true);
            $terakhir = $pengingat->get($guruId)?->first();

            $tugasGuru = $tugas->filter(fn (TugasPengganti $t) => (int) $t->guru_id === $guruId)
                ->map(function (TugasPengganti $t) use ($jadwal) {
                    $j = $jadwal->firstWhere('id', $t->jadwal_pelajaran_id);

                    return [
                        'jam' => $j ? substr($j->jam_mulai, 0, 5).' - '.substr($j->jam_selesai, 0, 5) : '-',
                        'kelas' => $j?->pembelajaran?->kelas?->nama_kelas ?? '-',
                        'judul' => $t->judul,
                        'instruksi' => $t->instruksi,
                        'tautan' => $t->tautan,
                        'lampiran_nama' => $t->lampiran_nama,
                        'lampiran_url' => $t->lampiranUrl(),
                        'alasan' => TugasPengganti::ALASAN[$t->alasan] ?? $t->alasan,
                    ];
                })->sortBy('jam')->values()->all();

            // Status guru: default HADIR. Berubah menjadi berhalangan hanya bila guru mengirim tugas
            // atau piket mencatat sakit/izin/dinas luar/tanpa keterangan. Jurnal yang belum diisi
            // tidak mengubah status, hanya ditandai terpisah (lihat 'terlambat').
            $status = ($tidakDiSekolah || $tugasGuru) ? 'berhalangan' : 'hadir';

            return [
                'guru_id' => $guruId,
                'nama' => $items->first()['guru_nama'],
                'status' => $status,
                'tugas' => $tugasGuru,
                'terisi' => $items->where('status', 'terisi')->count(),
                'sesi' => $items->values()->all(),
                'terlambat' => $terlambat,
                'kehadiran' => $h ? ['status' => $h->status, 'keterangan' => $h->keterangan] : null,
                'bisa_diingatkan' => $terlambat > 0 && $status !== 'berhalangan',
                'pengingat' => $terakhir ? [
                    'jam' => $terakhir->created_at->format('H:i'),
                    'dibaca' => $terakhir->dibaca_at !== null,
                    'jumlah' => $pengingat->get($guruId)->count(),
                ] : null,
            ];
        })->sortBy('nama')->values();

        return [
            'guru' => $guru->all(),
            'ringkasan' => [
                'total' => $sesi->count(),
                'terisi' => $sesi->where('status', 'terisi')->count(),
                'tugas' => $sesi->where('status', 'tugas')->count(),
                'guru_total' => $guru->count(),
                'guru_hadir' => $guru->where('status', 'hadir')->count(),
                'guru_berhalangan' => $guru->where('status', 'berhalangan')->count(),
                'guru_belum_isi' => $guru->where('status', 'hadir')->where('terlambat', '>', 0)->count(),
                'terlambat' => $sesi->where('status', 'terlambat')->count(),
                'berlangsung' => $sesi->where('status', 'berlangsung')->count(),
                'belum_mulai' => $sesi->where('status', 'belum_mulai')->count(),
                'guru_perlu_diingatkan' => $guru->where('bisa_diingatkan', true)->count(),
            ],
            'hariLibur' => false,
        ];
    }

    /**
     * Kirim pengingat ke satu guru untuk jurnal yang terlambat pada $tanggal.
     *
     * @return array{hasil: string, pesan: string} hasil: dikirim | tidak_ada | tidak_di_sekolah | sudah_ada
     */
    public function kirimPengingat(Guru $guru, Carbon $tanggal, TahunAjaran $ta, User $pengirim): array
    {
        $data = $this->ringkasan($tanggal, $ta);
        $baris = collect($data['guru'])->firstWhere('guru_id', $guru->id);

        if (! $baris || $baris['terlambat'] === 0) {
            return ['hasil' => 'tidak_ada', 'pesan' => 'Tidak ada jurnal yang terlambat untuk guru ini.'];
        }

        if (! $baris['bisa_diingatkan']) {
            return ['hasil' => 'tidak_di_sekolah', 'pesan' => 'Guru tercatat tidak berada di sekolah (sakit/izin/dinas luar).'];
        }

        $adaBelumDibaca = PengingatGuru::where('guru_id', $guru->id)
            ->whereDate('tanggal', $tanggal->toDateString())
            ->whereNull('dibaca_at')
            ->exists();

        if ($adaBelumDibaca) {
            return ['hasil' => 'sudah_ada', 'pesan' => 'Guru sudah diingatkan dan belum membaca pengingatnya.'];
        }

        $daftar = collect($baris['sesi'])
            ->where('status', 'terlambat')
            ->map(fn ($s) => "{$s['mata_pelajaran']} {$s['kelas']} ({$s['jam']})")
            ->implode('; ');

        $label = $tanggal->copy()->locale('id')->translatedFormat('l, d F Y');

        PengingatGuru::create([
            'guru_id' => $guru->id,
            'tanggal' => $tanggal->toDateString(),
            'pesan' => "Jurnal & kehadiran siswa {$label} belum Anda isi: {$daftar}. Mohon segera dilengkapi.",
            'dikirim_oleh' => $pengirim->id,
        ]);

        // Notifikasi ke HP guru (bila sudah mengaktifkannya).
        app(\App\Services\Push\PushService::class)->kirimKeUser(
            $guru->user_id ?? $guru->user?->id,
            'Pengingat dari Piket KBM',
            "Jurnal & kehadiran siswa belum diisi: {$daftar}",
            '/guru/jurnal',
            'piket-jurnal'
        );

        return ['hasil' => 'dikirim', 'pesan' => 'Pengingat terkirim.'];
    }

    private function statusSesi(Carbon $tanggal, JadwalPelajaran $j, bool $terisi): string
    {
        if ($terisi) {
            return 'terisi';
        }

        if ($tanggal->lt(today())) {
            return 'terlambat';
        }

        if ($tanggal->gt(today())) {
            return 'belum_mulai';
        }

        $sekarang = now()->format('H:i:s');

        if ($j->jam_selesai <= $sekarang) {
            return 'terlambat';
        }

        return $j->jam_mulai <= $sekarang ? 'berlangsung' : 'belum_mulai';
    }
}
