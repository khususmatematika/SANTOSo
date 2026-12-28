<?php

namespace App\Services\Referensi;

use App\Models\KelasPilihan;
use App\Models\KelasReguler;
use App\Models\MataPelajaran;
use App\Models\Pembelajaran;
use App\Models\TahunAjaran;
use App\Models\User;
use OpenSpout\Reader\XLSX\Reader;

class ImportPembelajaranService
{
    /**
     * @return array{sukses: int, gagal: array<int, string>}
     */
    public function import(string $path): array
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        if (! $tahunAjaranAktif) {
            return ['sukses' => 0, 'gagal' => ['Belum ada tahun ajaran aktif.']];
        }

        $sukses = 0;
        $gagal = [];
        $baris = 0;

        $reader = new Reader();
        $reader->open($path);

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $baris++;
                if ($baris === 1) {
                    continue;
                }

                $cells = $row->toArray();
                [$namaMapel, $namaKelas, $tipeKelas, $usernameGuru] = array_pad($cells, 4, null);

                $namaMapel = $this->normalize($namaMapel);
                $namaKelas = $this->normalize($namaKelas);
                $tipeKelas = strtolower((string) $this->normalize($tipeKelas));
                $usernameGuru = $this->normalize($usernameGuru);

                if (blank($namaMapel) && blank($namaKelas) && blank($usernameGuru)) {
                    continue;
                }

                if (! in_array($tipeKelas, ['reguler', 'pilihan'], true)) {
                    $gagal[] = "Baris {$baris}: tipe_kelas harus \"reguler\" atau \"pilihan\", ditemukan \"{$tipeKelas}\".";
                    continue;
                }

                $mataPelajaran = MataPelajaran::whereRaw('LOWER(nama) = ?', [strtolower((string) $namaMapel)])->first();

                if (! $mataPelajaran) {
                    $gagal[] = "Baris {$baris}: mata pelajaran \"{$namaMapel}\" tidak ditemukan.";
                    continue;
                }

                $kelasModel = $tipeKelas === 'reguler'
                    ? KelasReguler::where('tahun_ajaran_id', $tahunAjaranAktif->id)
                        ->whereRaw('LOWER(nama_kelas) = ?', [strtolower((string) $namaKelas)])->first()
                    : KelasPilihan::where('tahun_ajaran_id', $tahunAjaranAktif->id)
                        ->whereRaw('LOWER(nama_kelas) = ?', [strtolower((string) $namaKelas)])->first();

                if (! $kelasModel) {
                    $gagal[] = "Baris {$baris}: kelas \"{$namaKelas}\" ({$tipeKelas}) tidak ditemukan pada tahun ajaran aktif.";
                    continue;
                }

                $user = User::where('username', $usernameGuru)->first();
                $guru = $user?->guru;

                if (! $guru) {
                    $gagal[] = "Baris {$baris}: guru dengan username \"{$usernameGuru}\" tidak ditemukan.";
                    continue;
                }

                // Upsert: kombinasi mapel & kelas yang sudah ada ditimpa guru pengampunya.
                Pembelajaran::updateOrCreate(
                    [
                        'tahun_ajaran_id' => $tahunAjaranAktif->id,
                        'mata_pelajaran_id' => $mataPelajaran->id,
                        'kelas_type' => $tipeKelas,
                        'kelas_id' => $kelasModel->id,
                        'semester' => $tahunAjaranAktif->semester_aktif,
                    ],
                    ['guru_id' => $guru->id]
                );

                $sukses++;
            }
        }

        $reader->close();

        return compact('sukses', 'gagal');
    }

    private function normalize(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return fmod($value, 1.0) === 0.0
                ? number_format($value, 0, '', '')
                : rtrim(rtrim((string) $value, '0'), '.');
        }

        return trim((string) $value);
    }
}
