<?php

namespace App\Support;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pembuat unduhan Excel yang rapi: judul, keterangan, header berwarna (opsional dua tingkat),
 * garis tepi, baris selang-seling, lebar kolom, dan panel beku. Tahan terhadap perbedaan versi OpenSpout 4/5.
 *
 * Satu sheet: [
 *   'nama' => 'Nama sheet', 'judul' => 'Judul', 'sub' => ['baris keterangan', ...],
 *   'kolom' => [['h' => 'Nama', 'w' => 30, 'rata' => 'kiri|tengah|kanan', 'fmt' => '0.00'], ...],
 *   'grup' => [['label' => 'Matematika', 'span' => 6], ...], 'grup_mulai' => 6   // opsional: header dua tingkat; kolom sebelum grup_mulai digabung vertikal
 *   'baris' => [[nilai | ['v' => nilai, 'g' => 'merah|kuning|hijau|tebal'], ...], ...],
 *   'beku' => 4,  // jumlah kolom yang dibekukan di kiri
 * ]
 */
class ExcelRapi
{
    private const WARNA_UTAMA = '3730A3';
    private const WARNA_GRUP = ['C7D2FE', 'E0E7FF'];
    private const WARNA_SUB = ['E0E7FF', 'EEF2FF'];
    private const WARNA_GARIS = 'D1D5DB';
    private const WARNA_BATAS_GRUP = '6366F1';

    private array $gaya = [];

    public static function unduh(string $namaFile, array $sheets): StreamedResponse
    {
        return response()->streamDownload(function () use ($sheets) {
            $tmp = tempnam(sys_get_temp_dir(), 'xl');
            try {
                try {
                    (new self())->tulis($sheets, $tmp);
                } catch (\Throwable $e) {
                    // Gaya tidak didukung versi OpenSpout terpasang: tetap berikan berkas polos agar unduhan tidak gagal.
                    report($e);
                    (new self())->tulisPolos($sheets, $tmp);
                }
                readfile($tmp);
            } finally {
                @unlink($tmp);
            }
        }, $namaFile, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function tulis(array $sheets, string $tujuan): void
    {
        $options = new Options();
        $lebar = [];
        foreach ($sheets as $si => $sh) {
            $n = count($sh['kolom']);
            foreach ($sh['kolom'] as $i => $k) {
                $lebar[$i] = max($lebar[$i] ?? 0, (float) ($k['w'] ?? 12));
            }
            if (method_exists($options, 'mergeCells')) {
                $r = 1;
                $options->mergeCells(0, $r, max(0, $n - 1), $r, $si);
                foreach ($sh['sub'] ?? [] as $_) {
                    $r++;
                    $options->mergeCells(0, $r, max(0, $n - 1), $r, $si);
                }
                if (! empty($sh['grup'])) {
                    $baris = 1 + count($sh['sub'] ?? []) + 1;
                    $mulai = (int) ($sh['grup_mulai'] ?? 0);
                    for ($c = 0; $c < $mulai; $c++) {
                        $options->mergeCells($c, $baris, $c, $baris + 1, $si);
                    }
                    $kol = $mulai;
                    foreach ($sh['grup'] as $g) {
                        if (($g['span'] ?? 1) > 1) {
                            $options->mergeCells($kol, $baris, $kol + $g['span'] - 1, $baris, $si);
                        }
                        $kol += $g['span'] ?? 1;
                    }
                }
            }
        }
        foreach ($lebar as $i => $w) {
            $options->setColumnWidth($w, $i + 1);
        }

        $w = new Writer($options);
        $w->openToFile($tujuan);

        foreach (array_values($sheets) as $si => $sh) {
            $sheet = $si === 0 ? $w->getCurrentSheet() : $w->addNewSheetAndMakeItCurrent();
            $sheet->setName(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $sh['nama']), 0, 31));

            $barisHeader = 1 + count($sh['sub'] ?? []) + 1 + (empty($sh['grup']) ? 0 : 1);
            $this->bekukan($sheet, $barisHeader + 1, (int) ($sh['beku'] ?? 0));

            $n = count($sh['kolom']);
            $w->addRow($this->tinggi($this->barisTeks($sh['judul'], $n, $this->s('judul')), 30));
            foreach (array_values($sh['sub'] ?? []) as $li => $t) {
                $w->addRow($this->tinggi($this->barisTeks($t, $n, $this->s($li === 0 ? 'sub' : 'ket')), $li === 0 ? 18 : 16));
            }

            $mulai = ! empty($sh['grup']) ? (int) ($sh['grup_mulai'] ?? 0) : $n;
            $grupIdx = [];
            $awalGrup = [];
            if (! empty($sh['grup'])) {
                $c = $mulai;
                foreach ($sh['grup'] as $gi => $g) {
                    $awalGrup[$c] = true;
                    for ($j = 0; $j < ($g['span'] ?? 1); $j++) {
                        $grupIdx[$c++] = $gi;
                    }
                }
            }

            if (! empty($sh['grup'])) {
                $cells = [];
                for ($i = 0; $i < $mulai; $i++) {
                    $cells[] = Cell::fromValue(preg_replace('/\s*\n\s*/', ' ', (string) $sh['kolom'][$i]['h']), $this->s('head'));
                }
                foreach ($sh['grup'] as $gi => $g) {
                    $st = $this->s('grup', ['warna' => self::WARNA_GRUP[$gi % 2]]);
                    for ($j = 0; $j < ($g['span'] ?? 1); $j++) {
                        $cells[] = Cell::fromValue($j === 0 ? (string) $g['label'] : '', $st);
                    }
                }
                $w->addRow($this->tinggi(new Row($cells), 36));
                $cells = [];
                for ($i = 0; $i < $n; $i++) {
                    $cells[] = $i < $mulai
                        ? Cell::fromValue('', $this->s('head'))
                        : Cell::fromValue((string) $sh['kolom'][$i]['h'], $this->s('subhead', ['warna' => self::WARNA_SUB[$grupIdx[$i] % 2]]));
                }
                $w->addRow($this->tinggi(new Row($cells), 20));
            } else {
                $cells = [];
                foreach ($sh['kolom'] as $k) {
                    $cells[] = Cell::fromValue((string) $k['h'], $this->s('head'));
                }
                $w->addRow($this->tinggi(new Row($cells), 36));
            }

            foreach ($sh['baris'] as $bi => $b) {
                $cells = [];
                foreach ($sh['kolom'] as $i => $k) {
                    $x = $b[$i] ?? '';
                    $g = null;
                    if (is_array($x)) {
                        $g = $x['g'] ?? null;
                        $x = $x['v'] ?? '';
                    }
                    $st = $this->s('data', ['zebra' => $bi % 2 === 1, 'rata' => $k['rata'] ?? 'kiri', 'fmt' => $k['fmt'] ?? null, 'g' => $g, 'wrap' => $k['wrap'] ?? false, 'mulai' => isset($awalGrup[$i]), 'tebal' => ! empty($k['tebal'])]);
                    $cells[] = Cell::fromValue($x === null ? '' : $x, $st);
                }
                $w->addRow($this->tinggi(new Row($cells), ! empty($sh['tinggi_baris']) ? (float) $sh['tinggi_baris'] : 18));
            }
        }
        $w->close();
    }

    private function tulisPolos(array $sheets, string $tujuan): void
    {
        $w = new Writer();
        $w->openToFile($tujuan);
        foreach (array_values($sheets) as $si => $sh) {
            $sheet = $si === 0 ? $w->getCurrentSheet() : $w->addNewSheetAndMakeItCurrent();
            $sheet->setName(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $sh['nama']), 0, 31));
            $w->addRow(Row::fromValues(array_map(fn ($k) => (string) $k['h'], $sh['kolom'])));
            foreach ($sh['baris'] as $b) {
                $w->addRow(Row::fromValues(array_map(fn ($x) => is_array($x) ? ($x['v'] ?? '') : ($x ?? ''), array_pad($b, count($sh['kolom']), ''))));
            }
        }
        $w->close();
    }

    private function tinggi(Row $row, float $h): Row
    {
        if (method_exists($row, 'setHeight')) {
            $row->setHeight($h);
        }

        return $row;
    }

    private function bekukan($sheet, int $barisPertama, int $kolom): void
    {
        $kelas = 'OpenSpout\\Writer\\XLSX\\Entity\\SheetView';
        if (! class_exists($kelas) || ! method_exists($sheet, 'setSheetView')) {
            return;
        }
        $kolom = max(0, $kolom);
        $v = new $kelas();
        if (method_exists($v, 'setShowGridLines')) {
            $v->setShowGridLines(false);
        }
        $v->setFreezeRow($barisPertama);
        if ($kolom > 0) {
            $v->setFreezeColumn($this->hurufKolom($kolom));
        }
        $sheet->setSheetView($v);
    }

    private function hurufKolom(int $indeks0): string
    {
        $s = '';
        for ($n = $indeks0 + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $s = chr(65 + (($n - 1) % 26)).$s;
        }

        return $s;
    }

    private function barisTeks(string $teks, int $n, Style $st): Row
    {
        $cells = [Cell::fromValue($teks, $st)];
        for ($i = 1; $i < $n; $i++) {
            $cells[] = Cell::fromValue('', $st);
        }

        return new Row($cells);
    }

    private function garis(string $warna = self::WARNA_GARIS, bool $kiriTebal = false): Border
    {
        $v5 = enum_exists('OpenSpout\\Common\\Entity\\Style\\BorderName');
        $bagian = [];
        foreach (['TOP', 'RIGHT', 'BOTTOM', 'LEFT'] as $sisi) {
            $tebal = $kiriTebal && $sisi === 'LEFT';
            $wr = $tebal ? self::WARNA_BATAS_GRUP : $warna;
            if ($v5) {
                $bagian[] = new BorderPart(
                    constant('OpenSpout\\Common\\Entity\\Style\\BorderName::'.$sisi),
                    $wr,
                    constant('OpenSpout\\Common\\Entity\\Style\\BorderWidth::'.($tebal ? 'MEDIUM' : 'THIN')),
                    constant('OpenSpout\\Common\\Entity\\Style\\BorderStyle::SOLID')
                );
            } else {
                $bagian[] = new BorderPart(constant(Border::class.'::'.$sisi), $wr, $tebal ? Border::WIDTH_MEDIUM : Border::WIDTH_THIN, Border::STYLE_SOLID);
            }
        }

        return new Border(...$bagian);
    }

    private function s(string $jenis, array $o = []): Style
    {
        $kunci = $jenis.'|'.json_encode($o);
        if (isset($this->gaya[$kunci])) {
            return $this->gaya[$kunci];
        }
        $st = new Style();
        switch ($jenis) {
            case 'judul':
                $st->setFontBold()->setFontSize(16)->setFontColor(self::WARNA_UTAMA)->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
                break;
            case 'sub':
                $st->setFontSize(10)->setFontColor('374151')->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
                break;
            case 'ket':
                $st->setFontSize(9)->setFontColor('6B7280')->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
                break;
            case 'grup':
                $st->setFontBold()->setFontSize(10)->setFontColor('1E1B4B')->setBackgroundColor($o['warna'])->setCellAlignment(CellAlignment::CENTER)
                    ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)->setShouldWrapText()->setBorder($this->garis());
                break;
            case 'subhead':
                $st->setFontBold()->setFontSize(9)->setFontColor('312E81')->setBackgroundColor($o['warna'])->setCellAlignment(CellAlignment::CENTER)
                    ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)->setShouldWrapText()->setBorder($this->garis());
                break;
            case 'head':
                $st->setFontBold()->setFontSize(10)->setFontColor(Color::WHITE)->setBackgroundColor(self::WARNA_UTAMA)->setCellAlignment(CellAlignment::CENTER)
                    ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)->setShouldWrapText()->setBorder($this->garis());
                break;
            default:
                $st->setFontSize(10)->setBorder($this->garis(self::WARNA_GARIS, ! empty($o['mulai'])))->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
                $st->setCellAlignment(['tengah' => CellAlignment::CENTER, 'kanan' => CellAlignment::RIGHT][$o['rata'] ?? 'kiri'] ?? CellAlignment::LEFT);
                $st->setBackgroundColor(! empty($o['zebra']) ? 'F8FAFC' : 'FFFFFF');
                if (! empty($o['tebal'])) {
                    $st->setFontBold();
                }
                if (! empty($o['wrap'])) {
                    $st->setShouldWrapText();
                }
                if (! empty($o['fmt']) && method_exists($st, 'setFormat')) {
                    $st->setFormat($o['fmt']);
                }
                match ($o['g'] ?? null) {
                    'merah' => $st->setFontBold()->setFontColor('B91C1C'),
                    'kuning' => $st->setFontColor('B45309'),
                    'hijau' => $st->setFontColor('047857'),
                    'tebal' => $st->setFontBold(),
                    default => null,
                };
        }

        return $this->gaya[$kunci] = $st;
    }
}
