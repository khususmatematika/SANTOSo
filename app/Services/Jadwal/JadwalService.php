<?php

namespace App\Services\Jadwal;

use App\Models\JadwalPelajaran;
use App\Models\Pembelajaran;
use DateTimeInterface;

class JadwalService
{
    private const HARI = [
        'senin' => 1,
        'selasa' => 2,
        'rabu' => 3,
        'kamis' => 4,
        'jumat' => 5,
        "jum'at" => 5,
    ];

    /** "Senin" / "senin" / 1 => 1. Null jika tidak dikenali. */
    public function parseHari(mixed $nilai): ?int
    {
        if (is_numeric($nilai) && (int) $nilai >= 1 && (int) $nilai <= 5) {
            return (int) $nilai;
        }

        return self::HARI[strtolower(trim((string) $nilai))] ?? null;
    }

    /**
     * Normalisasi isi sel jam (string "7:00", "07.00", DateTime, atau pecahan hari Excel) ke "HH:MM".
     */
    public function normalisasiJam(mixed $nilai): ?string
    {
        if ($nilai instanceof DateTimeInterface) {
            return $nilai->format('H:i');
        }

        if (is_int($nilai) || is_float($nilai)) {
            if ($nilai >= 0 && $nilai < 1) {
                $detik = (int) round($nilai * 86400);

                return sprintf('%02d:%02d', intdiv($detik, 3600), intdiv($detik % 3600, 60));
            }

            return null;
        }

        $teks = str_replace('.', ':', trim((string) $nilai));

        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $teks, $m)) {
            $jam = (int) $m[1];
            $menit = (int) $m[2];

            if ($jam < 24 && $menit < 60) {
                return sprintf('%02d:%02d', $jam, $menit);
            }
        }

        return null;
    }

    /**
     * Cek bentrok jadwal (guru yang sama atau kelas yang sama pada rentang jam yang beririsan).
     * Mengembalikan pesan kesalahan, atau null jika aman.
     */
    public function cekBentrok(Pembelajaran $pembelajaran, int $hari, string $mulai, string $selesai, ?int $kecualiId = null): ?string
    {
        $kandidat = JadwalPelajaran::with(['pembelajaran.mataPelajaran', 'pembelajaran.guru.user', 'pembelajaran.kelas'])
            ->where('tahun_ajaran_id', $pembelajaran->tahun_ajaran_id)
            ->where('semester', $pembelajaran->semester)
            ->where('hari', $hari)
            ->where('jam_mulai', '<', $selesai.':00')
            ->where('jam_selesai', '>', $mulai.':00')
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->get();

        foreach ($kandidat as $j) {
            $lain = $j->pembelajaran;

            if (! $lain) {
                continue;
            }

            $jam = substr($j->jam_mulai, 0, 5).'-'.substr($j->jam_selesai, 0, 5);
            $mapel = $lain->mataPelajaran?->nama ?? '-';
            $kelas = $lain->kelas?->nama_kelas ?? '-';

            // Pendidikan Agama berjalan bersamaan: siswa berbeda agama belajar di kelas yang sama pada jam yang sama,
            // dan guru agama non-Islam (mis. Kristen/Katolik) boleh mengajar beberapa kelas sekaligus pada jam yang sama persis.
            $agamaIni = AgamaJadwalService::agamaMapel($pembelajaran->mataPelajaran?->nama);
            $agamaLain = AgamaJadwalService::agamaMapel($lain->mataPelajaran?->nama);
            $keduanyaAgama = $agamaIni !== '' && $agamaLain !== '';
            $jamSama = substr($j->jam_mulai, 0, 5) === $mulai && substr($j->jam_selesai, 0, 5) === $selesai;

            if ((int) $lain->guru_id === (int) $pembelajaran->guru_id) {
                if ($keduanyaAgama && $jamSama && AgamaJadwalService::gabunganBolehSama($pembelajaran->mataPelajaran?->nama)) {
                    continue;
                }

                $guru = $lain->guru?->user?->nama ?? 'Guru';

                return "Bentrok guru: {$guru} sudah mengajar {$mapel} di {$kelas} pada {$jam}.";
            }

            if ($lain->kelas_type === $pembelajaran->kelas_type && (int) $lain->kelas_id === (int) $pembelajaran->kelas_id) {
                if ($keduanyaAgama && $agamaIni !== $agamaLain) {
                    continue;
                }

                return "Bentrok kelas: {$kelas} sudah memiliki pelajaran {$mapel} pada {$jam}.";
            }
        }

        return null;
    }
}
