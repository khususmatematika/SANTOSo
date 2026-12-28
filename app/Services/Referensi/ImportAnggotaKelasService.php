<?php

namespace App\Services\Referensi;

use App\Models\AnggotaKelas;
use App\Models\KelasPilihan;
use App\Models\KelasReguler;
use App\Models\Siswa;
use Closure;

class ImportAnggotaKelasService
{
    /**
     * @return array{sukses: int, gagal: array<int, string>}
     */
    public function importReguler(KelasReguler $kelas, string $nisText): array
    {
        return $this->process($nisText, function (Siswa $siswa) use ($kelas) {
            // Upsert: siswa yang sudah di kelas reguler lain dipindahkan ke kelas ini.
            AnggotaKelas::updateOrCreate(
                [
                    'siswa_id' => $siswa->id,
                    'kelas_type' => 'reguler',
                    'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                ],
                ['kelas_id' => $kelas->id]
            );

            return null;
        });
    }

    /**
     * @return array{sukses: int, gagal: array<int, string>}
     */
    public function importPilihan(KelasPilihan $kelas, string $nisText): array
    {
        return $this->process($nisText, function (Siswa $siswa) use ($kelas) {
            AnggotaKelas::firstOrCreate([
                'siswa_id' => $siswa->id,
                'kelas_type' => 'pilihan',
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            ]);

            return null;
        });
    }

    /**
     * @return array{sukses: int, gagal: array<int, string>}
     */
    private function process(string $nisText, Closure $handler): array
    {
        $sukses = 0;
        $gagal = [];

        $nisList = $this->parseNisList($nisText);

        foreach ($nisList as $index => $nis) {
            $baris = $index + 1;

            $siswa = Siswa::where('nis', $nis)->first();

            if (! $siswa) {
                $gagal[] = "Baris {$baris}: NIS {$nis} tidak ditemukan di Data Siswa.";
                continue;
            }

            $pesanError = $handler($siswa);

            if ($pesanError) {
                $gagal[] = "Baris {$baris}: {$pesanError}";
                continue;
            }

            $sukses++;
        }

        return compact('sukses', 'gagal');
    }

    /**
     * Pisahkan input textarea berdasarkan baris baru maupun koma,
     * buang whitespace dan baris kosong.
     *
     * @return array<int, string>
     */
    private function parseNisList(string $text): array
    {
        $parts = preg_split('/[\r\n,]+/', $text) ?: [];

        return array_values(array_filter(
            array_map('trim', $parts),
            fn (string $v) => $v !== ''
        ));
    }
}
