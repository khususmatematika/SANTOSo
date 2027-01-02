<?php

namespace App\Http\Controllers\Bersama;

use App\Support\ExcelRapi;
use App\Http\Controllers\Controller;
use App\Models\EligibleTidakIkut;
use App\Models\Siswa;
use App\Services\Eligible\EligibleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Potensi eligible: guru melihat siswa yang diajar, wali kelas melihat kelasnya, BK/admin melihat semua dan mengonfirmasi keikutsertaan. */
class EligibleController extends Controller
{
    public function __construct(private readonly EligibleService $svc)
    {
    }

    public function index(Request $request): Response
    {
        $akses = $this->svc->akses($request->user());
        abort_unless($akses['ok'], 403, 'Anda belum memiliki siswa yang dapat dilihat.');

        $request->validate(['level' => ['nullable', 'in:X,XI,XII']]);
        $level = $request->query('level');
        $level = in_array($level, $akses['levels'], true) ? $level : ($akses['levels'][array_key_last($akses['levels'])]);

        $data = $this->svc->eligibleUntuk($request->user(), $level);
        $admin = $request->user()->bisaKurikulum();
        $data['mapel'] = $admin ? $data['mapel'] : [];

        return Inertia::render('Eligible/Index', [
            'levels' => $akses['levels'],
            'level' => $level,
            'data' => $data,
            'bisaKonfirmasi' => $request->user()->hasAnyRole(['bk', 'admin', 'admin_kurikulum']),
            'tahunAjaran' => $this->svc->ta(),
        ]);
    }

    /** BK/admin: siswa ikut atau tidak ikut pemeringkatan (tidak ikut wajib beralasan). */
    public function ikut(Request $request, Siswa $siswa): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['bk', 'admin', 'admin_kurikulum']), 403);

        $v = $request->validate([
            'ikut' => ['required', 'boolean'],
            'alasan' => ['nullable', 'string', 'max:300'],
        ]);

        if ($v['ikut']) {
            EligibleTidakIkut::where('siswa_id', $siswa->id)->delete();
            $pesan = $siswa->nama.' diikutkan kembali dalam pemeringkatan.';
        } else {
            $alasan = trim(preg_replace('/\s+/', ' ', (string) ($v['alasan'] ?? '')));
            if (mb_strlen($alasan) < 3) {
                return back()->withErrors(['alasan' => 'Tuliskan alasan siswa tidak ikut (minimal 3 karakter).']);
            }
            EligibleTidakIkut::updateOrCreate(['siswa_id' => $siswa->id], ['alasan' => $alasan, 'oleh_user_id' => $request->user()->id]);
            $pesan = $siswa->nama.' dinyatakan tidak ikut pemeringkatan.';
        }

        activity()->causedBy($request->user())->performedOn($siswa)->log('eligible: '.($v['ikut'] ? 'ikut' : 'tidak ikut'));

        return back()->with('success', $pesan);
    }

    public function unduh(Request $request): StreamedResponse
    {
        $request->validate(['level' => ['required', 'in:X,XI,XII']]);
        $level = $request->query('level');
        $c = $this->svc->eligibleUntuk($request->user(), $level);

        $kolom = [
            ['h' => 'Peringkat', 'w' => 11, 'rata' => 'tengah'], ['h' => 'NIS', 'w' => 12, 'rata' => 'tengah'], ['h' => 'NISN', 'w' => 14, 'rata' => 'tengah'],
            ['h' => 'Nama', 'w' => 36], ['h' => 'Kelas', 'w' => 10, 'rata' => 'tengah'],
        ];
        for ($i = 1; $i <= $c['semester']; $i++) {
            $kolom[] = ['h' => 'Smt '.$i.($c['bobot'] ? "\n(bobot ".$c['bobot'][$i - 1].')' : ''), 'w' => 11, 'rata' => 'tengah', 'fmt' => '0.00'];
        }
        array_push($kolom, ['h' => 'Nilai Eligible', 'w' => 14, 'rata' => 'tengah', 'fmt' => '0.00'], ['h' => 'Peringkat Kelas', 'w' => 12, 'rata' => 'tengah'], ['h' => 'Status', 'w' => 30]);

        $baris = [];
        foreach ($c['rows'] as $r) {
            $status = ! $r['ikut'] ? 'Tidak ikut: '.$r['alasan'] : ($r['potensi'] ? 'Potensi eligible' : ($r['lengkap'] ? 'Di luar kuota' : 'Nilai belum lengkap'));
            $g = $r['potensi'] ? 'hijau' : (! $r['ikut'] || ! $r['lengkap'] ? 'kuning' : null);
            $baris[] = array_merge(
                [$r['rank'] ?? '', $r['nis'], $r['nisn'], $r['nama'], $r['kelas']],
                array_map(fn ($v) => $v ?? '', $r['s']),
                [['v' => $r['nilai'] ?? '', 'g' => 'tebal'], $r['rank_kelas'] ?? '', ['v' => $status, 'g' => $g]]
            );
        }

        return ExcelRapi::unduh('potensi-eligible-kelas-'.$level.'.xlsx', [[
            'nama' => 'Potensi Eligible '.$level,
            'judul' => 'Potensi Eligible Kelas '.$level,
            'sub' => [
                'Tahun ajaran '.($this->svc->ta()?->nama ?? '-').' | Kuota '.($c['kuota'] ?? '-').'% = '.($c['kuota_n'] ?? '-').' siswa | Jumlah siswa '.($c['total'] ?? count($c['rows'])),
                'Dicetak '.now()->format('d/m/Y H:i').' oleh '.$request->user()->nama,
            ],
            'kolom' => $kolom, 'baris' => $baris, 'beku' => 4,
        ]]);
    }

}
