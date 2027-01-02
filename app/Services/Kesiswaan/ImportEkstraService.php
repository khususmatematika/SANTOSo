<?php

namespace App\Services\Kesiswaan;

use App\Models\KegiatanEkstra;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use OpenSpout\Reader\XLSX\Reader;
use Spatie\Permission\Models\Role;

/**
 * Impor kegiatan Ekstra dan BI: kolom kegiatan | jenis (ekstrakurikuler / pramuka / bakat istimewa; kosong = ditebak dari nama)
 * | hari (boleh lebih dari satu, mis. "Senin, Kamis"; boleh kosong) | pembina (username, pisahkan koma).
 * Kegiatan bernama sama pada tahun ajaran aktif diperbarui. Anggota ditambahkan terpisah (tempel NIS).
 */
class ImportEkstraService
{
    private const HARI = ['senin' => 1, 'selasa' => 2, 'rabu' => 3, 'kamis' => 4, 'jumat' => 5, "jum'at" => 5, 'sabtu' => 6, 'minggu' => 7];

    /** @return array{sukses:int, gagal:array<int,string>, info:array<int,string>} */
    public function import(string $path): array
    {
        $ta = TahunAjaran::aktif();
        if (! $ta) {
            return ['sukses' => 0, 'gagal' => ['Belum ada tahun ajaran aktif.'], 'info' => []];
        }

        $gagal = [];
        $info = [];
        $kegiatan = 0;
        $roleBaru = [];

        $reader = new Reader();
        $reader->open($path);
        $baris = 0;
        $sheetPertama = true;
        $rows = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            if (! $sheetPertama) {
                break;
            }
            $sheetPertama = false;
            foreach ($sheet->getRowIterator() as $row) {
                $baris++;
                if ($baris === 1) {
                    continue;
                }
                $c = array_map(fn ($v) => is_string($v) ? trim($v) : $v, array_pad($row->toArray(), 4, null));
                if (! blank($c[0])) {
                    $rows[] = [$baris, $c];
                }
            }
        }
        $reader->close();

        Role::findOrCreate('ekstra_bi', 'web');

        foreach ($rows as [$baris, $c]) {
            [$nama, $jenisIsi, $hari, $pembina] = $c;

            $j = filled($jenisIsi) ? $this->jenisEksplisit((string) $jenisIsi) : $this->jenis((string) $nama);
            if (! $j) {
                $gagal[] = "Baris {$baris}: jenis \"{$jenisIsi}\" tidak dikenal (ekstrakurikuler / pramuka / bakat istimewa).";
                continue;
            }

            $daftarHari = [];
            $hariSalah = false;
            foreach (array_filter(array_map('trim', preg_split('/[,;&\/]+|\s+dan\s+/iu', (string) $hari))) as $h1) {
                $n = is_numeric($h1) ? (int) $h1 : (self::HARI[mb_strtolower($h1)] ?? null);
                if (! $n || $n < 1 || $n > 7) {
                    $gagal[] = "Baris {$baris}: hari \"{$h1}\" tidak dikenal.";
                    $hariSalah = true;
                    break;
                }
                $daftarHari[] = $n;
            }
            if ($hariSalah) {
                continue;
            }
            $daftarHari = array_values(array_unique($daftarHari));
            sort($daftarHari);

            $k = KegiatanEkstra::updateOrCreate(['tahun_ajaran_id' => $ta->id, 'nama' => (string) $nama], ['jenis' => $j, 'hari' => $daftarHari ? implode(',', $daftarHari) : null, 'aktif' => true]);

            $ids = [];
            foreach (array_filter(array_map('trim', explode(',', (string) $pembina))) as $uname) {
                $u = User::where('username', $uname)->first();
                if (! $u) {
                    $gagal[] = "Baris {$baris}: username pembina \"{$uname}\" tidak ditemukan (tambahkan dulu di Data Pengguna).";
                    continue;
                }
                if (! $u->hasRole('ekstra_bi')) {
                    $u->assignRole('ekstra_bi');
                    $roleBaru[] = $u->nama;
                }
                $ids[] = $u->id;
            }
            if ($ids) {
                $k->pembina()->syncWithoutDetaching($ids);
            }
            $kegiatan++;
        }

        $info[] = "{$kegiatan} kegiatan diproses.";
        if ($roleBaru) {
            $info[] = 'Peran "Ekstra dan BI" diberikan ke: '.implode(', ', array_unique($roleBaru)).'.';
        }

        return ['sukses' => $kegiatan, 'gagal' => $gagal, 'info' => $info];
    }

    private function jenisEksplisit(string $v): ?string
    {
        $v = mb_strtolower(trim($v));

        return match (true) {
            str_contains($v, 'pramuka') => 'pramuka',
            str_contains($v, 'bakat') || $v === 'bi' => 'bakat_istimewa',
            str_contains($v, 'ekstra') || $v === 'ekskul' => 'ekstrakurikuler',
            default => null,
        };
    }

    private function jenis(string $v): string
    {
        $v = mb_strtolower(trim($v));

        return match (true) {
            str_contains($v, 'pramuka') => 'pramuka',
            str_contains($v, 'bakat') || preg_match('/\bbi\b/u', $v) === 1 => 'bakat_istimewa',
            default => 'ekstrakurikuler',
        };
    }
}
