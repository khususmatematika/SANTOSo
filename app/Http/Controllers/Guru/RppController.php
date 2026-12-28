<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\MataPelajaran;
use App\Models\Pembelajaran;
use App\Models\Rpp;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RppController extends Controller
{
    public function index(): Response
    {
        $guru = auth()->user()->guru;
        $ta = TahunAjaran::aktif();

        $mapel = MataPelajaran::whereIn('id', Pembelajaran::where('guru_id', $guru?->id)->where('tahun_ajaran_id', $ta?->id)->pluck('mata_pelajaran_id')->unique())
            ->orderBy('nama')
            ->get(['id', 'nama']);

        $rpp = Rpp::with('mataPelajaran')
            ->where('guru_id', $guru?->id)
            ->where('tahun_ajaran_id', $ta?->id)
            ->latest()
            ->get()
            ->map(fn (Rpp $r) => [
                'id' => $r->id,
                'judul' => $r->judul,
                'keterangan' => $r->keterangan,
                'mata_pelajaran' => $r->mataPelajaran?->nama,
                'tingkat' => $r->tingkat,
                'semester' => $r->semester,
                'file_nama' => $r->file_nama,
                'ukuran' => $this->ukuran($r->file_ukuran),
                'url' => $r->fileUrl(),
                'diunggah' => $r->created_at?->locale('id')->translatedFormat('d M Y H:i'),
            ]);

        return Inertia::render('Guru/Rpp/Index', [
            'mapel' => $mapel,
            'rpp' => $rpp,
            'semesterAktif' => $ta?->semester_aktif ?? 'ganjil',
            'tahunAjaranAktif' => $ta,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $guru = auth()->user()->guru;
        $ta = TahunAjaran::aktif();
        abort_unless($guru && $ta, 403);

        $mapelIds = Pembelajaran::where('guru_id', $guru->id)->where('tahun_ajaran_id', $ta->id)->pluck('mata_pelajaran_id')->unique()->all();

        $v = $request->validate([
            'mata_pelajaran_id' => ['required', Rule::in($mapelIds)],
            'tingkat' => ['nullable', Rule::in(['10', '11', '12'])],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'judul' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'berkas' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,odt,ppt,pptx'],
        ], [
            'mata_pelajaran_id.in' => 'Pilih mata pelajaran yang Anda ampu.',
            'berkas.required' => 'Pilih berkas rencana pembelajaran.',
            'berkas.max' => 'Ukuran berkas maksimal 10 MB.',
            'berkas.mimes' => 'Format berkas harus PDF, DOC, DOCX, ODT, PPT, atau PPTX.',
        ]);

        $file = $request->file('berkas');
        $path = $file->store('rpp/'.$ta->id, 'public');

        Rpp::create([
            'tahun_ajaran_id' => $ta->id,
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $v['mata_pelajaran_id'],
            'tingkat' => $v['tingkat'] ?? null,
            'semester' => $v['semester'],
            'judul' => $v['judul'],
            'keterangan' => $v['keterangan'] ?? null,
            'file_path' => $path,
            'file_nama' => $file->getClientOriginalName(),
            'file_ukuran' => $file->getSize(),
        ]);

        return back()->with('success', 'Rencana pembelajaran berhasil diunggah.');
    }

    public function destroy(Rpp $rpp): RedirectResponse
    {
        abort_unless($rpp->guru_id === auth()->user()->guru?->id, 403);

        Storage::disk('public')->delete($rpp->file_path);
        $rpp->delete();

        return back()->with('success', 'Rencana pembelajaran dihapus.');
    }

    private function ukuran(int $b): string
    {
        return $b >= 1048576 ? round($b / 1048576, 1).' MB' : max(1, round($b / 1024)).' KB';
    }
}
