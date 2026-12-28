<?php

namespace App\Http\Controllers\Bersama;

use App\Support\ExcelRapi;
use App\Http\Controllers\Controller;
use App\Services\Eligible\EligibleService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Nilai semester lalu (guru, wali kelas, BK, admin, kepala sekolah). */
class NilaiLamaController extends Controller
{
    public function __construct(private readonly EligibleService $svc)
    {
    }

    public function index(Request $request): Response
    {
        $akses = $this->svc->akses($request->user());
        abort_unless($akses['ok'], 403, 'Anda belum memiliki siswa yang dapat dilihat nilainya.');

        $request->validate(['level' => ['nullable', 'in:X,XI,XII'], 'kelas' => ['nullable', 'string', 'max:30']]);
        $level = $request->query('level');
        $level = in_array($level, $akses['levels'], true) ? $level : $akses['levels'][0];

        return Inertia::render('NilaiLama/Index', [
            'levels' => $akses['levels'],
            'level' => $level,
            'kelasKunci' => (string) $request->query('kelas', ''),
            'kelasOptions' => $this->svc->pilihanKelas($request->user(), $level),
            'data' => $this->svc->semesterLalu($request->user(), $level, $request->query('kelas') ?: null),
            'tahunAjaran' => $this->svc->ta(),
        ]);
    }

    public function unduh(Request $request): StreamedResponse
    {
        $akses = $this->svc->akses($request->user());
        abort_unless($akses['ok'], 403);

        $request->validate(['level' => ['required', 'in:X,XI,XII'], 'kelas' => ['nullable', 'string', 'max:30']]);
        $level = $request->query('level');
        $d = $this->svc->semesterLalu($request->user(), $level, $request->query('kelas') ?: null);

        $kolom = [['h' => 'No', 'w' => 5, 'rata' => 'tengah'], ['h' => 'NISN', 'w' => 13, 'rata' => 'tengah'], ['h' => 'NIS', 'w' => 13, 'rata' => 'tengah'], ['h' => 'Nama', 'w' => 34, 'tebal' => true], ['h' => 'Kelas', 'w' => 13, 'rata' => 'tengah']];
        if ($d['lihat_agama']) {
            $kolom[] = ['h' => 'Agama', 'w' => 11, 'rata' => 'tengah'];
        }
        $mulai = count($kolom);
        $grup = [];
        foreach ($d['mapel'] as $m) {
            $grup[] = ['label' => $m, 'span' => $d['max']];
            for ($s = 1; $s <= $d['max']; $s++) {
                $kolom[] = ['h' => 'Smt '.$s, 'w' => 7.5, 'rata' => 'tengah'];
            }
        }

        $baris = [];
        foreach ($d['rows'] as $i => $r) {
            $b = [$i + 1, $r['nisn'], $r['nis'], $r['nama'], $r['kelas']];
            if ($d['lihat_agama']) {
                $b[] = $r['agama'];
            }
            foreach ($d['mapel'] as $m) {
                for ($s = 1; $s <= $d['max']; $s++) {
                    $v = $r['d'][$m.'|'.$s] ?? '';
                    $b[] = $v === '' ? '' : ['v' => (float) $v, 'g' => $v < 70 ? 'merah' : ($v >= 90 ? 'hijau' : null)];
                }
            }
            $baris[] = $b;
        }

        $tgl = now()->locale('id')->translatedFormat('j F Y');

        return ExcelRapi::unduh('nilai_semester_lalu_'.$level.'_'.now()->format('Y-m-d').'.xlsx', [[
            'nama' => 'Nilai '.$level,
            'judul' => 'NILAI SEMESTER SEBELUMNYA · KELAS '.$level,
            'sub' => [
                'Semester 1–'.$d['max'].'   ·   '.count($d['rows']).' siswa   ·   '.count($d['mapel']).' mapel   ·   Diunduh '.$tgl,
                'Keterangan: angka merah = di bawah 70 · angka hijau = 90 ke atas',
            ],
            'kolom' => $kolom, 'grup' => $grup, 'grup_mulai' => $mulai, 'baris' => $baris, 'beku' => 4,
        ]]);
    }

}
