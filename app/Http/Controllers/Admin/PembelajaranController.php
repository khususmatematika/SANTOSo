<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportPembelajaranRequest;
use App\Http\Requests\Admin\StorePembelajaranRequest;
use App\Http\Requests\Admin\UpdatePembelajaranRequest;
use App\Models\Guru;
use App\Models\KelasPilihan;
use App\Models\KelasReguler;
use App\Models\MataPelajaran;
use App\Models\Pembelajaran;
use App\Models\TahunAjaran;
use App\Services\Referensi\ImportPembelajaranService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PembelajaranController extends Controller
{
    public function index(): Response
    {
        $tahunAjaranAktif = TahunAjaran::aktif();
        $semester = $tahunAjaranAktif?->semester_aktif;

        $pembelajarans = Pembelajaran::with(['mataPelajaran', 'guru.user', 'kelas'])
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->where('semester', $semester)
            ->get()
            ->map(fn (Pembelajaran $p) => [
                'id' => $p->id,
                'mata_pelajaran' => $p->mataPelajaran->nama,
                'kelas_nama' => $p->kelas?->nama_kelas ?? '(kelas dihapus)',
                'kelas_type' => $p->kelas_type,
                'guru_id' => $p->guru_id,
                'guru_nama' => $p->guru->user->nama,
            ]);

        $tahunAjaranAktifId = $tahunAjaranAktif?->id;

        $kelasReguler = KelasReguler::where('tahun_ajaran_id', $tahunAjaranAktifId)->get()->map(fn (KelasReguler $k) => [
            'type' => 'reguler',
            'id' => $k->id,
            'label' => "{$k->nama_kelas} (Reguler)",
        ]);

        $kelasPilihan = KelasPilihan::where('tahun_ajaran_id', $tahunAjaranAktifId)->get()->map(fn (KelasPilihan $k) => [
            'type' => 'pilihan',
            'id' => $k->id,
            'label' => "{$k->nama_kelas} (Pilihan)",
        ]);

        return Inertia::render('Admin/Pembelajaran/Index', [
            'pembelajarans' => $pembelajarans,
            'mataPelajarans' => MataPelajaran::orderBy('nama')->get(['id', 'nama']),
            'kelasList' => $kelasReguler->concat($kelasPilihan)->values(),
            'gurus' => Guru::with('user')->get()->map(fn (Guru $g) => [
                'id' => $g->id,
                'nama' => $g->user->nama,
            ]),
            'tahunAjaranAktif' => $tahunAjaranAktif,
        ]);
    }

    public function store(StorePembelajaranRequest $request): RedirectResponse
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        if (! $tahunAjaranAktif) {
            return back()->withErrors(['tahun_ajaran' => 'Belum ada tahun ajaran aktif.']);
        }

        $validated = $request->validated();

        $sudahAda = Pembelajaran::where('mata_pelajaran_id', $validated['mata_pelajaran_id'])
            ->where('kelas_type', $validated['kelas_type'])
            ->where('kelas_id', $validated['kelas_id'])
            ->where('guru_id', $validated['guru_id'])
            ->where('semester', $tahunAjaranAktif->semester_aktif)
            ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
            ->exists();

        if ($sudahAda) {
            return back()->withErrors([
                'kelas_id' => 'Guru ini sudah mengampu mata pelajaran tersebut di kelas ini. Satu mapel boleh punya beberapa guru, tetapi tidak boleh guru yang sama dua kali.',
            ]);
        }

        Pembelajaran::create([
            ...$validated,
            'tahun_ajaran_id' => $tahunAjaranAktif->id,
            'semester' => $tahunAjaranAktif->semester_aktif,
        ]);

        return back()->with('success', 'Data pembelajaran berhasil ditambahkan.');
    }

    public function update(UpdatePembelajaranRequest $request, Pembelajaran $pembelajaran): RedirectResponse
    {
        $pembelajaran->update($request->validated());

        return back()->with('success', 'Guru pengampu berhasil diperbarui.');
    }

    public function destroy(Pembelajaran $pembelajaran): RedirectResponse
    {
        $pembelajaran->delete();

        return back()->with('success', 'Data pembelajaran berhasil dihapus.');
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues(['nama_mapel', 'nama_kelas', 'tipe_kelas', 'username_guru']));
            $writer->addRow(Row::fromValues(['Matematika', 'X-1', 'reguler', 'budi123']));
            $writer->addRow(Row::fromValues(['Ekonomi', 'Lintas Minat Ekonomi', 'pilihan', 'budi123']));

            $writer->close();
        }, 'template_import_pembelajaran.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(ImportPembelajaranRequest $request, ImportPembelajaranService $service): RedirectResponse
    {
        $hasil = $service->import($request->file('file')->getRealPath());

        return back()->with('importResult', $hasil);
    }
}
