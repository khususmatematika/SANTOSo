<?php

namespace App\Services\Referensi;

use App\Models\MataPelajaran;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use OpenSpout\Reader\XLSX\Reader;

class ImportMataPelajaranService
{
    /**
     * @return array{sukses: int, gagal: array<int, string>}
     */
    public function import(string $path): array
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
                [$nama, $namaSingkat] = array_pad($cells, 2, null);

                if (blank($nama) && blank($namaSingkat)) {
                    continue;
                }

                $validator = Validator::make(
                    ['nama' => $nama, 'nama_singkat' => $namaSingkat],
                    [
                        'nama' => ['required', 'string', 'max:150'],
                        'nama_singkat' => ['required', 'string', 'max:20'],
                    ]
                );

                if ($validator->fails()) {
                    $gagal[] = "Baris {$baris}: " . $validator->errors()->first();
                    continue;
                }

                // Upsert: nama mapel yang sudah ada ditimpa singkatannya.
                MataPelajaran::updateOrCreate(
                    ['nama' => trim((string) $nama)],
                    ['nama_singkat' => trim((string) $namaSingkat)]
                );

                $sukses++;
            }
        }

        $reader->close();

        return compact('sukses', 'gagal');
    }
}
