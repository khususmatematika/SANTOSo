<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EligiblePengaturan;
use App\Models\NilaiLama;
use App\Models\Siswa;
use App\Services\Eligible\EligibleService;
use App\Services\Eligible\ImportNilaiLamaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin: impor nilai semester lalu, koreksi per siswa, dan pengaturan potensi eligible. */
class NilaiLamaController extends Controller
{
    public function __construct(private readonly EligibleService $svc)
    {
    }

    public function index(): Response
    {
        $level = [];
        foreach (EligibleService::SMT as $l => $n) {
            $c = $this->svc->hitung($l);
            $level[$l] = [
                'semester' => $n,
                'bobot' => $c['bobot'] ?? ($c['bobot_lama'] ? null : null),
                'bobot_lama' => $c['bobot_lama'],
                'kuota' => $c['kuota'],
                'exclude' => $c['exclude'],
                'mapel' => $c['mapel'],
                'total' => $c['total'],
                'lengkap' => $c['lengkap'],
                'tidak_ikut' => $c['tidak_ikut'],
                'potensi' => $c['jml_potensi'],
                'kuota_n' => $c['kuota_n'],
            ];
        }

        return Inertia::render('Admin/NilaiLama/Index', [
            'level' => $level,
            'jumlahNilai' => NilaiLama::count(),
            'jumlahSiswa' => NilaiLama::distinct('siswa_id')->count('siswa_id'),
            'hasilImpor' => session('hasilImpor'),
        ]);
    }

    public function simpanPengaturan(Request $request, string $level): RedirectResponse
    {
        abort_unless(isset(EligibleService::SMT[$level]), 404);
        $n = EligibleService::SMT[$level];

        $v = $request->validate([
            'bobot' => ['required', 'array', 'size:'.$n],
            'bobot.*' => ['required', 'numeric', 'min:0'],
            'kuota' => ['required', 'numeric', 'min:0', 'max:100'],
            'exclude' => ['nullable', 'array'],
            'exclude.*' => ['string', 'max:150'],
        ], ['bobot.size' => 'Bobot harus '.$n.' angka.', 'bobot.*.required' => 'Semua bobot semester wajib diisi.']);

        if (array_sum($v['bobot']) <= 0) {
            return back()->withErrors(['bobot' => 'Total bobot harus lebih dari 0.']);
        }

        EligiblePengaturan::updateOrCreate(['level' => $level], [
            'bobot' => array_map('floatval', array_values($v['bobot'])),
            'kuota' => $v['kuota'],
            'exclude' => array_values(array_unique($v['exclude'] ?? [])),
        ]);

        return back()->with('success', 'Pengaturan eligible kelas '.$level.' disimpan.');
    }

    public function impor(Request $request, ImportNilaiLamaService $svc): RedirectResponse
    {
        $request->validate(['berkas' => ['required', 'array', 'min:1'], 'berkas.*' => ['file', 'mimes:xlsx', 'max:10240']]);

        $total = ['siswa' => 0, 'nilai' => 0, 'tidak_ditemukan' => [], 'info' => []];
        $pertama = true;
        try {
            foreach ($request->file('berkas') as $f) {
                $h = $svc->import($f->getRealPath(), $pertama && $request->boolean('ganti_semua'));
                $pertama = false;
                $total['siswa'] += $h['siswa'];
                $total['nilai'] += $h['nilai'];
                $total['tidak_ditemukan'] = array_merge($total['tidak_ditemukan'], $h['tidak_ditemukan']);
                $total['info'] = array_merge($total['info'], $h['info']);
            }
        } catch (\RuntimeException $e) {
            return back()->withErrors(['berkas' => $e->getMessage()]);
        }

        $total['tidak_ditemukan'] = array_slice(array_values(array_unique($total['tidak_ditemukan'])), 0, 30);

        return back()->with('success', $total['siswa'].' siswa dan '.$total['nilai'].' nilai diimpor.')->with('hasilImpor', $total);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $w = new Writer();
            $w->openToFile('php://output');
            $w->getCurrentSheet()->setName('Nilai');
            $w->addRow(Row::fromValues(['NIS', 'NISN', 'Nama', 'Mapel', 'Semester', 'Nilai']));
            $w->addRow(Row::fromValues(['12345', '0012345678', 'Contoh Siswa', 'Matematika', 1, 85.5]));
            $w->addRow(Row::fromValues(['12345', '0012345678', 'Contoh Siswa', 'Bahasa Indonesia', 1, 88]));
            $w->close();
        }, 'template-nilai-semester-lalu.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function cari(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(
            Siswa::where('status', 'aktif')
                ->where(fn ($w) => $w->where('nama', 'like', "%$q%")->orWhere('nis', 'like', "%$q%")->orWhere('nisn', 'like', "%$q%"))
                ->orderBy('nama')->limit(20)->get(['id', 'nama', 'nis', 'nisn'])
        );
    }

    public function nilaiSiswa(Siswa $siswa): JsonResponse
    {
        $level = null;
        foreach (array_keys(EligibleService::SMT) as $l) {
            if ($this->svc->siswaLevel($l)->contains('id', $siswa->id)) {
                $level = $l;
            }
        }
        $max = $level ? EligibleService::SMT[$level] : 5;

        $d = [];
        $mapel = NilaiLama::distinct()->orderBy('mapel')->pluck('mapel')->all();
        foreach (NilaiLama::where('siswa_id', $siswa->id)->get() as $n) {
            $d[$n->mapel.'|'.$n->semester] = $n->nilai;
        }

        return response()->json(['siswa' => ['id' => $siswa->id, 'nama' => $siswa->nama, 'level' => $level], 'max' => $max, 'd' => (object) $d, 'mapel' => $mapel]);
    }

    public function simpanNilaiSiswa(Request $request, Siswa $siswa): RedirectResponse
    {
        $v = $request->validate(['values' => ['required', 'array']]);
        $ubah = 0;

        foreach ($v['values'] as $k => $raw) {
            $p = explode('|', (string) $k);
            $smt = (int) ($p[1] ?? 0);
            $mapel = EligibleService::namaMapel($p[0] ?? '');
            if (count($p) !== 2 || $mapel === '' || $smt < 1 || $smt > 5) {
                return back()->withErrors(['values' => 'Mapel atau semester tidak valid: '.$k]);
            }
            $raw = str_replace(',', '.', trim((string) $raw));
            if ($raw === '') {
                $ubah += NilaiLama::where(['siswa_id' => $siswa->id, 'mapel' => $mapel, 'semester' => $smt])->delete();
                continue;
            }
            if (! is_numeric($raw) || $raw < 0 || $raw > 100) {
                return back()->withErrors(['values' => 'Nilai '.$mapel.' semester '.$smt.' harus angka 0-100.']);
            }
            NilaiLama::updateOrCreate(['siswa_id' => $siswa->id, 'mapel' => $mapel, 'semester' => $smt], ['nilai' => round((float) $raw, 2)]);
            $ubah++;
        }

        activity()->causedBy($request->user())->performedOn($siswa)->log('ubah nilai semester lalu ('.$ubah.')');

        return back()->with('success', $ubah.' nilai disimpan untuk '.$siswa->nama.'.');
    }
}
