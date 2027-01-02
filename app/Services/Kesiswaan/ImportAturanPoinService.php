<?php

namespace App\Services\Kesiswaan;

use App\Models\JenisPelanggaran;
use App\Models\TingkatSp;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Impor aturan poin dari satu berkas Excel dengan dua sheet:
 * - "Pelanggaran": kode | nama | kategori (ringan/sedang/berat) | poin | aktif (ya/tidak)
 * - "SP": nama | ambang_poin | tindakan
 * Data yang sudah ada diperbarui (kode pelanggaran / ambang poin SP sama), yang baru ditambahkan.
 */
class ImportAturanPoinService
{
    /** @return array{sukses:int, gagal:array<int,string>, info:array<int,string>} */
    public function import(string $path): array
    {
        $gagal = [];
        $info = [];
        $pelanggaran = 0;
        $sp = 0;

        $reader = new Reader();
        $reader->open($path);

        $urut = 0;
        foreach ($reader->getSheetIterator() as $sheet) {
            $urut++;
            $nama = mb_strtolower(trim($sheet->getName()));
            $untukSp = str_contains($nama, 'sp') || str_contains($nama, 'peringatan');
            if (! $untukSp && ! str_contains($nama, 'pelanggaran') && $urut > 1) {
                continue;
            }

            $baris = 0;
            foreach ($sheet->getRowIterator() as $row) {
                $baris++;
                if ($baris === 1) {
                    continue;
                }
                $c = array_map(fn ($v) => is_string($v) ? trim($v) : $v, array_pad($row->toArray(), 5, null));

                if (blank($c[0]) && blank($c[1])) {
                    continue;
                }

                if ($untukSp) {
                    $sp += $this->barisSp($c, $baris, $gagal);
                } else {
                    $pelanggaran += $this->barisPelanggaran($c, $baris, $gagal);
                }
            }
        }

        $reader->close();

        $info[] = "{$pelanggaran} jenis pelanggaran dan {$sp} tingkat SP diproses.";

        return ['sukses' => $pelanggaran + $sp, 'gagal' => $gagal, 'info' => $info];
    }

    private function barisPelanggaran(array $c, int $baris, array &$gagal): int
    {
        [$kode, $nama, $kategori, $poin, $aktif] = $c;
        $kategori = mb_strtolower((string) $kategori);
        $aktifBool = ! in_array(mb_strtolower((string) $aktif), ['tidak', 'nonaktif', '0', 'false', 'n'], true);

        $v = Validator::make(
            ['kode' => (string) $kode, 'nama' => $nama, 'kategori' => $kategori, 'poin' => is_numeric($poin) ? (int) $poin : $poin],
            [
                'kode' => ['required', 'string', 'max:20'],
                'nama' => ['required', 'string', 'max:255'],
                'kategori' => ['required', Rule::in(['ringan', 'sedang', 'berat'])],
                'poin' => ['required', 'integer', 'min:1', 'max:1000'],
            ],
        );

        if ($v->fails()) {
            $gagal[] = "Sheet Pelanggaran baris {$baris}: ".$v->errors()->first();

            return 0;
        }

        JenisPelanggaran::updateOrCreate(['kode' => (string) $kode], ['nama' => $nama, 'kategori' => $kategori, 'poin' => (int) $poin, 'aktif' => $aktifBool]);

        return 1;
    }

    private function barisSp(array $c, int $baris, array &$gagal): int
    {
        [$nama, $ambang, $tindakan] = $c;

        $v = Validator::make(
            ['nama' => $nama, 'ambang_poin' => is_numeric($ambang) ? (int) $ambang : $ambang, 'tindakan' => $tindakan],
            ['nama' => ['required', 'string', 'max:50'], 'ambang_poin' => ['required', 'integer', 'min:1', 'max:100000'], 'tindakan' => ['nullable', 'string', 'max:1000']],
        );

        if ($v->fails()) {
            $gagal[] = "Sheet SP baris {$baris}: ".$v->errors()->first();

            return 0;
        }

        TingkatSp::updateOrCreate(['ambang_poin' => (int) $ambang], ['nama' => $nama, 'tindakan' => $tindakan ?: null]);

        return 1;
    }
}
