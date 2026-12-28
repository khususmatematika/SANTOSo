<?php

namespace App\Services\Referensi;

use App\Models\JenisRombel;
use App\Models\KelasPilihan;
use App\Models\KelasReguler;
use App\Models\TahunAjaran;
use App\Models\User;
use Closure;
use OpenSpout\Reader\XLSX\Reader;

class ImportKelasService
{
    /**
     * @return array{sukses: int, gagal: array<int, string>}
     */
    public function importReguler(string $path): array
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        if (! $tahunAjaranAktif) {
            return ['sukses' => 0, 'gagal' => ['Belum ada tahun ajaran aktif.']];
        }

        $jenisRombel = JenisRombel::firstOrCreate(['tipe' => 'reguler'], ['nama' => 'Reguler']);

        return $this->process($path, function (string $namaKelas, string $tingkat, ?string $username) use ($tahunAjaranAktif, $jenisRombel) {
            $waliKelasId = null;

            if (filled($username)) {
                $guru = User::where('username', $username)->first()?->guru;

                if (! $guru) {
                    return "Wali kelas dengan username \"{$username}\" tidak ditemukan.";
                }

                $waliKelasId = $guru->id;
            }

            // Upsert: kelas dengan nama sama ditimpa tingkat & wali kelasnya.
            KelasReguler::updateOrCreate(
                ['tahun_ajaran_id' => $tahunAjaranAktif->id, 'nama_kelas' => $namaKelas],
                ['jenis_rombel_id' => $jenisRombel->id, 'tingkat' => $tingkat, 'wali_kelas_id' => $waliKelasId]
            );

            return null;
        });
    }

    /**
     * @return array{sukses: int, gagal: array<int, string>}
     */
    public function importPilihan(string $path): array
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        if (! $tahunAjaranAktif) {
            return ['sukses' => 0, 'gagal' => ['Belum ada tahun ajaran aktif.']];
        }

        $jenisRombel = JenisRombel::firstOrCreate(['tipe' => 'pilihan'], ['nama' => 'Pilihan']);

        return $this->process($path, function (string $namaKelas, string $tingkat, ?string $username) use ($tahunAjaranAktif, $jenisRombel) {
            $guruPengajarId = null;

            if (filled($username)) {
                $guru = User::where('username', $username)->first()?->guru;

                if (! $guru) {
                    return "Guru pengajar dengan username \"{$username}\" tidak ditemukan.";
                }

                $guruPengajarId = $guru->id;
            }

            KelasPilihan::updateOrCreate(
                ['tahun_ajaran_id' => $tahunAjaranAktif->id, 'nama_kelas' => $namaKelas],
                ['jenis_rombel_id' => $jenisRombel->id, 'tingkat' => $tingkat, 'guru_pengajar_id' => $guruPengajarId]
            );

            return null;
        });
    }

    /**
     * @return array{sukses: int, gagal: array<int, string>}
     */
    private function process(string $path, Closure $handler): array
    {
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
                $namaKelas = $this->normalize($cells[0] ?? null);
                $tingkat = $this->normalize($cells[1] ?? null);
                $username = $this->normalize($cells[2] ?? null);

                if (blank($namaKelas) && blank($tingkat)) {
                    continue;
                }

                if (! in_array($tingkat, ['10', '11', '12'], true)) {
                    $gagal[] = "Baris {$baris}: tingkat harus 10, 11, atau 12.";
                    continue;
                }

                $pesanError = $handler($namaKelas, $tingkat, $username);

                if ($pesanError) {
                    $gagal[] = "Baris {$baris}: {$pesanError}";
                    continue;
                }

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
