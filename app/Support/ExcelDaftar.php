<?php

namespace App\Support;

use App\Models\PengaturanCetak;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Unduhan daftar dalam Excel: kop (nama sekolah, alamat), judul, tabel. Tanpa tanda tangan. */
class ExcelDaftar
{
    /**
     * @param  list<string>  $kolom  judul kolom (kolom "No" ditambahkan otomatis)
     * @param  iterable<int, list<mixed>>  $baris  nilai tiap baris, urut sesuai $kolom
     */
    public static function unduh(string $namaFile, string $judul, string $subjudul, array $kolom, iterable $baris, string $namaSheet = 'Daftar'): StreamedResponse
    {
        $p = PengaturanCetak::instance();

        return response()->streamDownload(function () use ($p, $judul, $subjudul, $kolom, $baris, $namaSheet) {
            $tebal = (new Style())->setFontBold();
            $w = new Writer();
            $w->openToFile('php://output');
            $w->getCurrentSheet()->setName(mb_substr($namaSheet, 0, 31));

            foreach ([$p->baris_pemerintah, $p->baris_dinas, $p->nama_sekolah, $p->alamat_sekolah] as $i => $teks) {
                if (filled($teks)) {
                    $w->addRow(Row::fromValues([$teks], $i === 2 ? $tebal : null));
                }
            }
            $w->addRow(Row::fromValues([]));
            $w->addRow(Row::fromValues([$judul], $tebal));
            if ($subjudul !== '') {
                $w->addRow(Row::fromValues([$subjudul]));
            }
            $w->addRow(Row::fromValues([]));
            $w->addRow(Row::fromValues(array_merge(['No'], $kolom), $tebal));

            $no = 0;
            foreach ($baris as $b) {
                $w->addRow(Row::fromValues(array_merge([++$no], array_map(fn ($v) => $v ?? '', array_values($b)))));
            }

            $w->close();
        }, $namaFile, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
