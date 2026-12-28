<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use App\Services\Piket\RekapKehadiranGuruService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapKehadiranGuruController extends Controller
{
    public function __construct(private readonly RekapKehadiranGuruService $rekap)
    {
    }

    public function index(Request $request): Response
    {
        $ta = TahunAjaran::aktif();
        [$mode, $dari, $sampai, $label, $mapelId] = $this->parameter($request, $ta);

        $data = $ta
            ? $this->rekap->hitung($ta, $dari, $sampai, $mapelId, $mode === 'harian')
            : ['guru' => [], 'total' => null, 'sesi' => []];

        $sesi = collect($data['sesi'])->groupBy('guru_id');

        $guru = collect($data['guru'])->map(function (array $g) use ($sesi) {
            $g['detail_sesi'] = $sesi->get($g['guru_id'], collect())->values()->all();

            return $g;
        })->all();

        return Inertia::render('Admin/RekapKehadiranGuru/Index', [
            'mode' => $mode,
            'tanggal' => $dari->toDateString(),
            'bulan' => $dari->format('Y-m'),
            'mapel' => $mapelId,
            'label' => $label,
            'mapelOptions' => MataPelajaran::orderBy('nama')->get(['id', 'nama']),
            'guru' => $guru,
            'total' => $data['total'],
            'semester' => $ta?->semester_aktif,
        ]);
    }

    public function unduh(Request $request): StreamedResponse
    {
        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        [$mode, $dari, $sampai, $label, $mapelId] = $this->parameter($request, $ta);
        $data = $this->rekap->hitung($ta, $dari, $sampai, $mapelId);

        return response()->streamDownload(function () use ($data, $label) {
            $writer = new Writer();
            $writer->openToFile('php://output');
            $writer->getCurrentSheet()->setName('Rekap Kehadiran Guru');
            $writer->addRow(Row::fromValues(['Rekap Kehadiran Guru - '.$label]));
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues(['No', 'Nama Guru', 'Jumlah Sesi', 'Hadir (Jurnal Terisi)', 'Sakit', 'Izin', 'Dinas Luar', 'Tanpa Keterangan', 'Belum Isi Jurnal', '% Hadir']));

            foreach ($data['guru'] as $i => $g) {
                $writer->addRow(Row::fromValues([$i + 1, $g['nama'], $g['sesi'], $g['hadir'], $g['sakit'], $g['izin'], $g['dinas_luar'], $g['tanpa_keterangan'], $g['belum_jurnal'], $g['persen'].'%']));
            }

            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues(['Rincian per Mata Pelajaran dan Kelas']));
            $writer->addRow(Row::fromValues(['Nama Guru', 'Mata Pelajaran', 'Kelas', 'Jumlah Sesi', 'Hadir', 'Sakit', 'Izin', 'Dinas Luar', 'Tanpa Keterangan', 'Belum Isi Jurnal', '% Hadir']));

            foreach ($data['guru'] as $g) {
                foreach ($g['rincian'] as $r) {
                    $writer->addRow(Row::fromValues([$g['nama'], $r['mata_pelajaran'], $r['kelas'], $r['sesi'], $r['hadir'], $r['sakit'], $r['izin'], $r['dinas_luar'], $r['tanpa_keterangan'], $r['belum_jurnal'], $r['persen'].'%']));
                }
            }

            $writer->close();
        }, 'rekap-kehadiran-guru-'.$mode.'-'.$dari->format('Ymd').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** @return array{0: string, 1: Carbon, 2: Carbon, 3: string, 4: ?int} */
    private function parameter(Request $request, ?TahunAjaran $ta): array
    {
        $request->validate([
            'mode' => ['nullable', 'in:harian,bulanan,semester'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'bulan' => ['nullable', 'date_format:Y-m'],
            'mapel' => ['nullable', 'integer'],
        ]);

        $mode = (string) $request->query('mode', 'harian');
        $mapelId = $request->filled('mapel') ? (int) $request->query('mapel') : null;
        $nm = $mapelId ? MataPelajaran::find($mapelId)?->nama : null;
        $sufiks = $nm ? ' - '.$nm : ' - Semua Mata Pelajaran';

        if ($mode === 'bulanan') {
            $dari = Carbon::createFromFormat('Y-m-d', ($request->query('bulan') ?: today()->format('Y-m')).'-01')->startOfMonth();
            $sampai = $dari->copy()->endOfMonth()->startOfDay();
            $label = $dari->copy()->locale('id')->translatedFormat('F Y').$sufiks;
        } elseif ($mode === 'semester' && $ta) {
            [$dari, $sampai] = $this->rekap->rentangSemester($ta);
            $label = 'Semester '.ucfirst($ta->semester_aktif).' '.$ta->nama.$sufiks;
        } else {
            $mode = 'harian';
            $dari = Carbon::parse($request->query('tanggal', today()->toDateString()))->startOfDay();
            $sampai = $dari->copy();
            $label = $dari->copy()->locale('id')->translatedFormat('l, d F Y').$sufiks;
        }

        return [$mode, $dari, $sampai, $label, $mapelId];
    }
}
