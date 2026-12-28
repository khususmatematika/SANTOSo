<?php

namespace App\Http\Controllers\Guru;

use App\Support\ExcelRapi;
use App\Http\Controllers\Controller;
use App\Services\Eligible\EligibleService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Nilai dan deskripsi mapel gabungan IPA/IPS kelas X, dihitung dari nilai akhir dan TP tertinggi yang sudah diinput guru mapel. */
class GabunganController extends Controller
{
    public function __construct(private readonly EligibleService $svc)
    {
    }

    public function index(Request $request): Response
    {
        $ta = $this->svc->ta();
        $pasangan = $this->svc->pasanganGabungan($request->user());
        abort_unless($pasangan, 403, 'Anda tidak mengampu mapel IPA/IPS (Fisika, Kimia, Biologi, Sosiologi, Ekonomi, Sejarah, Geografi) di kelas X.');

        $request->validate(['kelas' => ['nullable', 'regex:/^(semua|\d+)$/'], 'semester' => ['nullable', 'in:ganjil,genap']]);

        $kelasList = collect($pasangan)->unique('kelas_id')->sortBy('kelas')->values()->map(fn ($p) => ['id' => $p['kelas_id'], 'nama' => $p['kelas']]);
        $semua = $request->query('kelas', 'semua') === 'semua';
        $kelasId = $semua ? null : (int) $request->query('kelas');
        abort_unless($semua || $kelasList->contains('id', $kelasId), 403);
        $semester = $request->query('semester', $ta?->semester_aktif ?? 'ganjil');

        return Inertia::render('Guru/Gabungan/Index', [
            'kelasList' => $kelasList,
            'kelas' => $semua ? 'semua' : $kelasId,
            'semester' => $semester,
            'data' => $this->svc->dataGabungan($request->user(), $kelasId, $semester),
            'tahunAjaran' => $ta,
        ]);
    }

    public function unduh(Request $request): StreamedResponse
    {
        $request->validate(['kelas' => ['required', 'regex:/^(semua|\d+)$/'], 'semester' => ['required', 'in:ganjil,genap']]);
        $k = $request->query('kelas');
        $d = $this->svc->dataGabungan($request->user(), $k === 'semua' ? null : (int) $k, $request->query('semester'));
        $ket = 'Tahun ajaran '.($this->svc->ta()?->nama ?? '-').' | Semester '.ucfirst($request->query('semester')).' | '.($k === 'semua' ? 'Semua kelas' : 'Kelas '.($d['rows'][0]['kelas'] ?? '-'));

        $kolom = [['h' => 'No', 'w' => 6, 'rata' => 'tengah'], ['h' => 'NIS', 'w' => 12, 'rata' => 'tengah'], ['h' => 'Nama', 'w' => 36], ['h' => 'Kelas', 'w' => 10, 'rata' => 'tengah']];
        foreach (['ipa' => 'IPA', 'ips' => 'IPS'] as $kunci => $lb) {
            if ($d[$kunci]) {
                array_push($kolom, ['h' => 'Nilai '.$lb, 'w' => 10, 'rata' => 'tengah'], ['h' => 'Deskripsi '.$lb, 'w' => 70, 'wrap' => true]);
            }
        }
        $baris = [];
        foreach ($d['rows'] as $i => $r) {
            $b = [$i + 1, $r['nis'], $r['nama'], $r['kelas']];
            foreach (['ipa', 'ips'] as $kunci) {
                if ($d[$kunci]) {
                    $b[] = ['v' => $r[$kunci]['n'] ?? '', 'g' => 'tebal'];
                    $b[] = $r[$kunci]['d'] ?? '';
                }
            }
            $baris[] = $b;
        }

        $kolom2 = [['h' => 'No', 'w' => 6, 'rata' => 'tengah'], ['h' => 'NIS', 'w' => 12, 'rata' => 'tengah'], ['h' => 'Nama', 'w' => 36], ['h' => 'Kelas', 'w' => 10, 'rata' => 'tengah']];
        $grup2 = [];
        $ipaN = count(array_intersect($d['mapel_mentah'], EligibleService::IPA));
        $ipsN = count($d['mapel_mentah']) - $ipaN;
        if ($ipaN) {
            $grup2[] = ['label' => 'IPA', 'span' => $ipaN];
        }
        if ($ipsN) {
            $grup2[] = ['label' => 'IPS', 'span' => $ipsN];
        }
        foreach ($d['mapel_mentah'] as $m) {
            $kolom2[] = ['h' => $m, 'w' => 12, 'rata' => 'tengah'];
        }
        $baris2 = [];
        foreach ($d['mentah'] as $i => $r) {
            $baris2[] = array_merge([$i + 1, $r['nis'], $r['nama'], $r['kelas']], array_map(fn ($m) => $r['v'][$m] ?? '', $d['mapel_mentah']));
        }

        return ExcelRapi::unduh('mapel-gabungan.xlsx', [
            ['nama' => 'Mapel Gabungan', 'judul' => 'Nilai dan Deskripsi Mapel Gabungan IPA/IPS Kelas X', 'sub' => [$ket, 'Dicetak '.now()->format('d/m/Y H:i')], 'kolom' => $kolom, 'baris' => $baris, 'beku' => 3],
            ['nama' => 'Nilai per Mapel', 'judul' => 'Nilai Akhir per Mapel (sebelum digabung)', 'sub' => [$ket, 'Dicetak '.now()->format('d/m/Y H:i')], 'kolom' => $kolom2, 'grup' => $grup2, 'grup_mulai' => 4, 'baris' => $baris2, 'beku' => 3],
        ]);
    }

}
