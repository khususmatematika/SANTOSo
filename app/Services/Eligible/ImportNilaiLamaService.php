<?php

namespace App\Services\Eligible;

use App\Models\NilaiLama;
use App\Models\Siswa;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Impor nilai semester lalu. Format yang didukung:
 * 1) Ekspor e-rapor per kelas dan semester (semester dibaca dari kelas dan judul);
 * 2) Leger lama: sheet "Kelas X" / "Kelas XI" dengan kolom per mapel (Smt1, Smt2, ..., rerata);
 * 3) Template SANTOSO (kolom NIS, NISN, Mapel, Semester, Nilai).
 */
class ImportNilaiLamaService
{
    private const ALIAS = ['Matematika (Umum)' => 'Matematika', 'Seni dan Budaya' => 'Seni Budaya'];

    /** @return array{siswa: int, nilai: int, tidak_ditemukan: array<int, string>, info: array<int, string>} */
    public function import(string $path, bool $gantiSemua): array
    {
        @set_time_limit(600);

        $sheets = $this->bacaSemua($path);
        $baris = [];   // [{nis, nisn, nama, d: {"Mapel|smt": nilai}}]
        $info = [];

        foreach ($sheets as $nama => $d) {
            if ($this->apakahLegerLama($nama, $d)) {
                $p = $this->parseLegerLama($d);
                $info[] = 'Leger lama "'.$nama.'": '.count($p).' siswa';
                array_push($baris, ...$p);
            } elseif ($this->apakahErapor($d)) {
                $p = $this->parseErapor($d);
                $info[] = $p['kelas'].' - semester '.$p['smt'].' ('.$p['mapel'].' mapel, '.count($p['rows']).' siswa)';
                array_push($baris, ...$p['rows']);
            } elseif ($this->apakahTemplate($d)) {
                $p = $this->parseTemplate($d);
                $info[] = 'Template SANTOSO: '.count($p).' siswa';
                array_push($baris, ...$p);
            }
        }

        if (! $baris) {
            throw new \RuntimeException('Format berkas tidak dikenali. Gunakan ekspor e-rapor per kelas atau template SANTOSO.');
        }

        $byNis = [];
        $byNisn = [];
        foreach (Siswa::get(['id', 'nis', 'nisn']) as $s) {
            if (EligibleService::nk($s->nis) !== '') {
                $byNis[EligibleService::nk($s->nis)] = $s->id;
            }
            $byNisn[EligibleService::nk($s->nisn)] = $s->id;
        }

        if ($gantiSemua) {
            NilaiLama::query()->delete();
        }

        $siswa = 0;
        $nilai = 0;
        $hilang = [];
        $now = now();
        $antre = [];

        $tulis = function () use (&$antre) {
            if ($antre) {
                NilaiLama::upsert($antre, ['siswa_id', 'mapel', 'semester'], ['nilai', 'updated_at']);
                $antre = [];
            }
        };

        foreach ($baris as $r) {
            $id = $byNis[EligibleService::nk($r['nis'])] ?? $byNisn[EligibleService::nk($r['nisn'])] ?? null;
            if (! $id) {
                $hilang[] = $r['nama'].' (NIS '.($r['nis'] ?: '-').')';
                continue;
            }
            $siswa++;
            foreach ($r['d'] as $k => $v) {
                [$mapel, $smt] = explode('|', $k);
                $antre[$id.'|'.$k] = ['siswa_id' => $id, 'mapel' => $mapel, 'semester' => (int) $smt, 'nilai' => $v, 'created_at' => $now, 'updated_at' => $now];
                $nilai++;
                if (count($antre) >= 500) {
                    $antre = array_values($antre);
                    $tulis();
                }
            }
        }
        $antre = array_values($antre);
        $tulis();

        return ['siswa' => $siswa, 'nilai' => $nilai, 'tidak_ditemukan' => array_values(array_unique($hilang)), 'info' => $info];
    }

    /** @return array<string, array<int, array<int, string>>> */
    private function bacaSemua(string $path): array
    {
        $reader = new Reader();
        $reader->open($path);
        $out = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = array_map(fn ($c) => is_object($c) ? (string) ($c instanceof \DateTimeInterface ? $c->format('Y-m-d') : '') : $c, $row->toArray());
            }
            $out[$sheet->getName()] = $rows;
        }
        $reader->close();

        return $out;
    }

    private function sel(array $d, int $r, int $c): string
    {
        return trim((string) ($d[$r][$c] ?? ''));
    }

    private function apakahErapor(array $d): bool
    {
        return strtoupper($this->sel($d, 3, 0)) === 'NO' && preg_match('/mata pelajaran/i', $this->sel($d, 3, 4));
    }

    private function apakahLegerLama(string $nama, array $d): bool
    {
        if (! preg_match('/kelas/i', $nama) || $this->apakahErapor($d)) {
            return false;
        }
        foreach ($d[3] ?? [] as $c) {
            if (preg_match('/^smt\d+$/i', trim((string) $c))) {
                return true;
            }
        }

        return false;
    }

    /** Leger lama: baris 2 = nama mapel (di kolom Smt1), baris 4 = label Smt1..SmtN, data mulai baris 5; kolom: kelas(B), nama(D), NISN(E), NIS(F). */
    private function parseLegerLama(array $d): array
    {
        $r2 = $d[1] ?? [];
        $r3 = $d[2] ?? [];
        $cols = [];
        $name = '';
        foreach ($d[3] ?? [] as $j => $l) {
            if (! preg_match('/^smt(\d+)$/i', trim((string) $l), $m)) {
                continue;
            }
            $smt = (int) $m[1];
            if ($smt === 1) {
                $n = trim((string) ($r3[$j] ?? ''));
                $n = $n !== '' ? $n : trim((string) ($r2[$j] ?? ''));
                $name = $n !== '' ? $n : $name;
                $name = self::ALIAS[$name] ?? $name;
            }
            if ($name !== '' && $smt >= 1 && $smt <= 5) {
                $cols[] = [$j, EligibleService::namaMapel($name).'|'.$smt];
            }
        }

        $out = [];
        for ($i = 4; $i < count($d); $i++) {
            $r = $d[$i];
            $nama = trim((string) ($r[3] ?? ''));
            if ($nama === '') {
                continue;
            }
            $o = ['nisn' => trim((string) ($r[4] ?? '')), 'nis' => trim((string) ($r[5] ?? '')), 'nama' => $nama, 'd' => []];
            foreach ($cols as [$j, $k]) {
                $v = $r[$j] ?? '';
                if ($v !== '' && $v !== null && is_numeric($v)) {
                    $o['d'][$k] = round((float) $v, 2);
                }
            }
            $out[] = $o;
        }

        return $out;
    }

    private function apakahTemplate(array $d): bool
    {
        $h = array_map(fn ($x) => mb_strtolower(trim((string) $x)), $d[0] ?? []);

        return in_array('mapel', $h, true) && in_array('semester', $h, true) && in_array('nilai', $h, true);
    }

    private function parseTemplate(array $d): array
    {
        $h = array_map(fn ($x) => mb_strtolower(trim((string) $x)), array_shift($d));
        $ix = fn ($n) => array_search($n, $h, true);
        [$iNis, $iNisn, $iNama, $iM, $iS, $iN] = [$ix('nis'), $ix('nisn'), $ix('nama'), $ix('mapel'), $ix('semester'), $ix('nilai')];

        $out = [];
        foreach ($d as $r) {
            $mapel = EligibleService::namaMapel((string) ($r[$iM] ?? ''));
            $smt = (int) ($r[$iS] ?? 0);
            $v = str_replace(',', '.', trim((string) ($r[$iN] ?? '')));
            if ($mapel === '' || $smt < 1 || $smt > 5 || $v === '' || ! is_numeric($v)) {
                continue;
            }
            $nis = $iNis === false ? '' : trim((string) ($r[$iNis] ?? ''));
            $nisn = $iNisn === false ? '' : trim((string) ($r[$iNisn] ?? ''));
            $key = $nis.'|'.$nisn;
            $out[$key] ??= ['nis' => $nis, 'nisn' => $nisn, 'nama' => $iNama === false ? ($nis ?: $nisn) : trim((string) ($r[$iNama] ?? '')), 'd' => []];
            $out[$key]['d'][$mapel.'|'.$smt] = round(max(0, min(100, (float) $v)), 2);
        }

        return array_values($out);
    }

    private function parseErapor(array $d): array
    {
        $title = $this->sel($d, 0, 0);
        $kl = trim(preg_replace('/^[\s:]+/', '', $this->sel($d, 2, 2)));
        if (! preg_match('/^(XII|XI|X)(?![A-Z])/i', $kl, $m)) {
            throw new \RuntimeException('Kelas pada leger tidak terbaca (baris 3): "'.$kl.'"');
        }
        $smt = ['X' => 1, 'XI' => 3, 'XII' => 5][strtoupper($m[1])] + (preg_match('/genap/i', $title) ? 1 : 0);

        // Kolom mapel berakhir sebelum kolom "Ketidakhadiran" (sel baris 4 terisi).
        $end = 4;
        $lebar = count($d[3] ?? []);
        while ($end < $lebar && ($end === 4 || $this->sel($d, 3, $end) === '')) {
            $end++;
        }
        $cols = [];
        for ($j = 4; $j < $end; $j++) {
            if ($this->sel($d, 4, $j) !== '') {
                $cols[] = $j;
            }
        }

        // Keterangan mapel di bawah tabel: "KODE : Nama Mapel", urut sesuai kolom.
        $ki = null;
        foreach ($d as $i => $r) {
            foreach ($r as $c) {
                if (preg_match('/^keterangan\s*mapel/i', trim((string) $c))) {
                    $ki = $i;
                    break 2;
                }
            }
        }
        if ($ki === null) {
            throw new \RuntimeException('Keterangan mapel di bawah tabel tidak ditemukan.');
        }
        $leg = [];
        for ($i = $ki + 1; $i < count($d); $i++) {
            $x = '';
            foreach ($d[$i] as $c) {
                if (trim((string) $c) !== '') {
                    $x = trim((string) $c);
                    break;
                }
            }
            if ($x === '') {
                break;
            }
            $t = preg_split('/\s+:\s+/', $x);
            $leg[] = [trim($t[0]), trim(implode(' : ', array_slice($t, 1)))];
        }

        $nama = [];
        $salah = [];
        foreach ($cols as $k => $j) {
            $n = $this->sel($d, 4, $j);
            if (isset($leg[$k])) {
                if (strtoupper($leg[$k][0]) !== strtoupper($n)) {
                    $salah[] = $n.' <> '.$leg[$k][0];
                }
                $n = $leg[$k][1];
            }
            $nama[$k] = EligibleService::namaMapel(self::ALIAS[$n] ?? $n);
        }
        if ($salah) {
            throw new \RuntimeException('Keterangan mapel tidak sejajar dengan kolom ('.implode(', ', array_slice($salah, 0, 3)).'). Periksa berkas leger.');
        }

        $rows = [];
        for ($i = 7; $i < count($d); $i++) {
            $r = $d[$i];
            if (! is_numeric($r[0] ?? null) || trim((string) ($r[1] ?? '')) === '') {
                break;
            }
            $o = ['nisn' => trim((string) ($r[2] ?? '')), 'nis' => trim((string) ($r[3] ?? '')), 'nama' => trim((string) $r[1]), 'd' => []];
            foreach ($cols as $k => $j) {
                $v = $r[$j] ?? '';
                $key = $nama[$k].'|'.$smt;
                if ($v !== '' && $v !== null && is_numeric($v) && ! isset($o['d'][$key])) {
                    $o['d'][$key] = round((float) $v, 2);
                }
            }
            $rows[] = $o;
        }

        return ['rows' => $rows, 'kelas' => $kl, 'smt' => $smt, 'mapel' => count(array_unique($nama))];
    }
}
