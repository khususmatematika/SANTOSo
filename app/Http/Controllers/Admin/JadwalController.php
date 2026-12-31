<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportJadwalRequest;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\KelasPilihan;
use App\Models\KelasReguler;
use App\Models\Pembelajaran;
use App\Models\TahunAjaran;
use App\Services\Jadwal\AgamaJadwalService;
use App\Services\Jadwal\JadwalService;
use App\Services\Referensi\ImportJadwalGridService;
use App\Services\Referensi\ImportJadwalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JadwalController extends Controller
{
    public function __construct(private readonly JadwalService $jadwalService)
    {
    }

    public function index(Request $request): Response
    {
        $ta = TahunAjaran::aktif();
        $semester = $ta?->semester_aktif;

        $filterKelas = (string) $request->query('kelas', '');
        $filterGuru = $request->query('guru');

        $jadwal = JadwalPelajaran::with(['pembelajaran.mataPelajaran', 'pembelajaran.guru.user', 'pembelajaran.kelas'])
            ->where('tahun_ajaran_id', $ta?->id)
            ->where('semester', $semester)
            ->when(str_contains($filterKelas, ':'), function ($q) use ($filterKelas) {
                [$type, $id] = explode(':', $filterKelas, 2);

                if (in_array($type, ['reguler', 'pilihan'], true)) {
                    $q->whereHas('pembelajaran', fn ($p) => $p->where('kelas_type', $type)->where('kelas_id', (int) $id));
                }
            })
            ->when($filterGuru, fn ($q) => $q->whereHas('pembelajaran', fn ($p) => $p->where('guru_id', (int) $filterGuru)))
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get()
            ->map(fn (JadwalPelajaran $j) => [
                'id' => $j->id,
                'pembelajaran_id' => $j->pembelajaran_id,
                'hari' => $j->hari,
                'jam_mulai' => substr($j->jam_mulai, 0, 5),
                'jam_selesai' => substr($j->jam_selesai, 0, 5),
                'ruang' => $j->ruang,
                'mata_pelajaran' => $j->pembelajaran?->mataPelajaran?->nama ?? '-',
                'kelas_nama' => $j->pembelajaran?->kelas?->nama_kelas ?? '(kelas dihapus)',
                'guru_nama' => $j->pembelajaran?->guru?->user?->nama ?? '-',
            ]);

        $pembelajaranOptions = Pembelajaran::with(['mataPelajaran', 'guru.user', 'kelas'])
            ->where('tahun_ajaran_id', $ta?->id)
            ->where('semester', $semester)
            ->get()
            ->map(fn (Pembelajaran $p) => [
                'id' => $p->id,
                'label' => ($p->kelas?->nama_kelas ?? '?').' - '.($p->mataPelajaran?->nama ?? '?').' ('.($p->guru?->user?->nama ?? '?').')',
            ])
            ->sortBy('label')
            ->values();

        $kelasList = KelasReguler::where('tahun_ajaran_id', $ta?->id)->orderBy('nama_kelas')->get()
            ->map(fn ($k) => ['value' => "reguler:{$k->id}", 'label' => "{$k->nama_kelas} (Reguler)"])
            ->concat(
                KelasPilihan::where('tahun_ajaran_id', $ta?->id)->orderBy('nama_kelas')->get()
                    ->map(fn ($k) => ['value' => "pilihan:{$k->id}", 'label' => "{$k->nama_kelas} (Pilihan)"])
            )
            ->values();

        return Inertia::render('Admin/Jadwal/Index', [
            'jadwal' => $jadwal,
            'pembelajaranOptions' => $pembelajaranOptions,
            'kelasList' => $kelasList,
            'gurus' => Guru::with('user')->get()->map(fn (Guru $g) => ['id' => $g->id, 'nama' => $g->user->nama])->sortBy('nama')->values(),
            'hariList' => config('santoso.hari'),
            'filters' => ['kelas' => $filterKelas, 'guru' => $filterGuru],
            'tahunAjaranAktif' => $ta,
            'totalJadwal' => $ta ? JadwalPelajaran::where('tahun_ajaran_id', $ta->id)->where('semester', $semester)->count() : 0,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->simpan($request, null);
    }

    public function update(Request $request, JadwalPelajaran $jadwal): RedirectResponse
    {
        return $this->simpan($request, $jadwal);
    }

    public function destroyAll(Request $request): RedirectResponse
    {
        $request->validate(['konfirmasi' => ['required', 'in:HAPUS,hapus,Hapus']], [
            'konfirmasi.in' => 'Ketik HAPUS untuk mengonfirmasi.',
            'konfirmasi.required' => 'Ketik HAPUS untuk mengonfirmasi.',
        ]);

        $ta = TahunAjaran::aktif();

        if (! $ta) {
            return back()->withErrors(['jadwal' => 'Belum ada tahun ajaran aktif.']);
        }

        $query = JadwalPelajaran::where('tahun_ajaran_id', $ta->id)
            ->where('semester', $ta->semester_aktif);

        $dihapus = (clone $query)->whereDoesntHave('jurnal')->delete();
        $dipertahankan = (clone $query)->count();

        $pesan = "{$dihapus} jadwal berhasil dihapus.";

        if ($dipertahankan > 0) {
            $pesan .= " {$dipertahankan} jadwal dipertahankan karena sudah memiliki jurnal mengajar.";
        }

        return back()->with('success', $pesan);
    }

    public function destroy(JadwalPelajaran $jadwal): RedirectResponse
    {
        if ($jadwal->jurnal()->exists()) {
            return back()->withErrors([
                'jadwal' => 'Jadwal ini sudah memiliki jurnal mengajar, sehingga tidak dapat dihapus. Ubah jam/harinya jika perlu.',
            ]);
        }

        $jadwal->delete();

        return back()->with('success', 'Jadwal berhasil dihapus.');
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $writer = new Writer();
            $writer->openToFile('php://output');

            // Susunan sama dengan berkas jadwal sekolah: sheet "Murid" (grid) + sheet "Ia" (daftar guru ber-kode).
            $sheets = ImportJadwalGridService::templateSheets();
            $pertama = true;

            foreach ($sheets as $nama => $baris) {
                $sheet = $pertama ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
                $sheet->setName($nama);
                $pertama = false;

                foreach ($baris as $r) {
                    $writer->addRow(Row::fromValues($r));
                }
            }

            $writer->close();
        }, 'template_jadwal.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(ImportJadwalRequest $request, ImportJadwalService $service): RedirectResponse
    {
        $hasil = $service->import($request->file('file')->getRealPath());

        // Jadwal agama siswa non-Islam dibuat otomatis berbarengan dengan jam agama kelasnya.
        $agama = app(AgamaJadwalService::class)->sinkron();
        $hasil['info'] = array_merge($hasil['info'] ?? [], $agama['dibuat'] ? [$agama['dibuat'].' jadwal agama (Kristen/Katolik/Hindu/Buddha/Konghucu) dibuat otomatis berbarengan dengan jam agama kelas.'] : [], $agama['info']);
        $hasil['gagal'] = array_merge($hasil['gagal'] ?? [], array_map(fn ($m) => 'Agama: '.$m, $agama['peringatan']));

        return back()->with('importResult', $hasil);
    }

    public function sinkronAgama(AgamaJadwalService $agama): RedirectResponse
    {
        $h = $agama->sinkron();

        return back()->with('importResult', [
            'sukses' => $h['dibuat'],
            'satuan' => 'jadwal agama dibuat otomatis.',
            'info' => $h['info'],
            'gagal' => $h['peringatan'],
        ]);
    }

    private function simpan(Request $request, ?JadwalPelajaran $jadwal): RedirectResponse
    {
        $validated = $request->validate([
            'pembelajaran_id' => ['required', 'exists:pembelajaran,id'],
            'hari' => ['required', 'integer', 'between:1,5'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'ruang' => ['nullable', 'string', 'max:50'],
        ]);

        $ta = TahunAjaran::aktif();
        $pembelajaran = Pembelajaran::findOrFail($validated['pembelajaran_id']);

        if (! $ta || (int) $pembelajaran->tahun_ajaran_id !== (int) $ta->id || $pembelajaran->semester !== $ta->semester_aktif) {
            return back()->withErrors(['bentrok' => 'Pembelajaran bukan milik tahun ajaran/semester aktif.']);
        }

        $bentrok = $this->jadwalService->cekBentrok(
            $pembelajaran,
            (int) $validated['hari'],
            $validated['jam_mulai'],
            $validated['jam_selesai'],
            $jadwal?->id,
        );

        if ($bentrok) {
            return back()->withErrors(['bentrok' => $bentrok]);
        }

        $data = [
            'tahun_ajaran_id' => $pembelajaran->tahun_ajaran_id,
            'semester' => $pembelajaran->semester,
            'pembelajaran_id' => $pembelajaran->id,
            'hari' => (int) $validated['hari'],
            'jam_mulai' => $validated['jam_mulai'].':00',
            'jam_selesai' => $validated['jam_selesai'].':00',
            'ruang' => $validated['ruang'] ?? null,
        ];

        if ($jadwal) {
            $jadwal->update($data);

            return back()->with('success', 'Jadwal berhasil diperbarui.');
        }

        JadwalPelajaran::create($data);

        return back()->with('success', 'Jadwal berhasil ditambahkan.');
    }
}
