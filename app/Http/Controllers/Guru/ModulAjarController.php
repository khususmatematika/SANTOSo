<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\MateriPembelajaran;
use App\Models\ModulAjar;
use App\Models\Pembelajaran;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/** Guru mengunggah LKPD per materi; siswa pada kelas yang diampu dapat melihat dan mengunduhnya. */
class ModulAjarController extends Controller
{
    public function index(): Response
    {
        $guru = auth()->user()->guru;
        $ta = TahunAjaran::aktif();

        $materi = $this->materiGuru($guru?->id, $ta);
        $idMateri = $materi->pluck('id');

        $modul = ModulAjar::where('guru_id', $guru?->id)
            ->where('tahun_ajaran_id', $ta?->id)
            ->get()
            ->keyBy('materi_pembelajaran_id');

        $daftar = $materi->map(function (MateriPembelajaran $m) use ($modul) {
            $mo = $modul->get($m->id);

            return [
                'id' => $m->id,
                'mapel' => $m->mataPelajaran?->nama ?? '-',
                'tingkat' => $m->tingkat,
                'urutan' => $m->urutan,
                'judul' => $m->judul,
                'modul' => $mo ? [
                    'id' => $mo->id,
                    'file_nama' => $mo->file_nama,
                    'ukuran' => ModulAjar::ukuranTeks((int) $mo->file_ukuran),
                    'url' => $mo->fileUrl(),
                    'catatan' => $mo->catatan,
                    'diunggah' => $mo->updated_at?->locale('id')->translatedFormat('d M Y H:i'),
                ] : null,
            ];
        })->values();

        return Inertia::render('Guru/ModulAjar/Index', [
            'materi' => $daftar,
            'jumlahModul' => $daftar->whereNotNull('modul')->count(),
            'tahunAjaranAktif' => $ta,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $guru = auth()->user()->guru;
        $ta = TahunAjaran::aktif();
        abort_unless($guru && $ta, 403);

        $idBoleh = $this->materiGuru($guru->id, $ta)->pluck('id')->all();

        $v = $request->validate([
            'materi_pembelajaran_id' => ['required', 'integer', 'in:'.implode(',', $idBoleh ?: [0])],
            'catatan' => ['nullable', 'string', 'max:500'],
            'berkas' => ['required', 'file', 'max:15360', 'mimes:pdf,doc,docx,odt,ppt,pptx'],
        ], [
            'materi_pembelajaran_id.required' => 'Pilih materi.',
            'materi_pembelajaran_id.in' => 'Pilih materi dari mapel dan tingkat yang Anda ampu.',
            'berkas.required' => 'Pilih berkas LKPD.',
            'berkas.max' => 'Ukuran berkas maksimal 15 MB.',
            'berkas.mimes' => 'Format berkas harus PDF, DOC, DOCX, ODT, PPT, atau PPTX.',
        ]);

        $file = $request->file('berkas');
        $path = $file->store('modul-ajar/'.$ta->id, 'public');

        $lama = ModulAjar::where('guru_id', $guru->id)->where('materi_pembelajaran_id', $v['materi_pembelajaran_id'])->first();

        if ($lama) {
            Storage::disk('public')->delete($lama->file_path);
        }

        ModulAjar::updateOrCreate(
            ['guru_id' => $guru->id, 'materi_pembelajaran_id' => $v['materi_pembelajaran_id']],
            [
                'tahun_ajaran_id' => $ta->id,
                'catatan' => $v['catatan'] ?? null,
                'file_path' => $path,
                'file_nama' => $file->getClientOriginalName(),
                'file_ukuran' => $file->getSize(),
            ]
        );

        return back()->with('success', $lama ? 'Modul ajar diganti.' : 'Modul ajar diunggah. Siswa kelas terkait sudah dapat melihat dan mengunduhnya.');
    }

    public function destroy(ModulAjar $modul): RedirectResponse
    {
        abort_unless((int) $modul->guru_id === (int) auth()->user()->guru?->id, 403);

        Storage::disk('public')->delete($modul->file_path);
        $modul->delete();

        return back()->with('success', 'Modul ajar dihapus.');
    }

    /**
     * Materi untuk mapel + tingkat + jenis kelas yang diampu guru pada semester aktif.
     *
     * @return \Illuminate\Support\Collection<int, MateriPembelajaran>
     */
    private function materiGuru(?int $guruId, ?TahunAjaran $ta)
    {
        if (! $guruId || ! $ta) {
            return collect();
        }

        $kombinasi = Pembelajaran::with('kelas')
            ->where('guru_id', $guruId)
            ->where('tahun_ajaran_id', $ta->id)
            ->where('semester', $ta->semester_aktif)
            ->get()
            ->map(fn (Pembelajaran $p) => [
                'mapel' => $p->mata_pelajaran_id,
                'tingkat' => (string) $p->kelas?->tingkat,
                'tipe' => $p->kelas_type,
            ])
            ->unique(fn ($k) => implode('|', $k))
            ->values();

        if ($kombinasi->isEmpty()) {
            return collect();
        }

        return MateriPembelajaran::with('mataPelajaran')
            ->where('tahun_ajaran_id', $ta->id)
            ->where('semester', $ta->semester_aktif)
            ->where(function ($q) use ($kombinasi) {
                foreach ($kombinasi as $k) {
                    $q->orWhere(fn ($w) => $w->where('mata_pelajaran_id', $k['mapel'])->where('tingkat', $k['tingkat'])->where('kelas_type', $k['tipe']));
                }
            })
            ->orderBy('mata_pelajaran_id')
            ->orderBy('tingkat')
            ->orderBy('urutan')
            ->get()
            ->sort(fn ($a, $b) => strnatcasecmp($a->mataPelajaran?->nama ?? '', $b->mataPelajaran?->nama ?? '') ?: strcmp($a->tingkat, $b->tingkat) ?: $a->urutan <=> $b->urutan)
            ->values();
    }
}
